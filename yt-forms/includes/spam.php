<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

require_once __DIR__.'/turnstile.php';
const SPAM_MODES=['standard','enhanced','question','turnstile'];
const CHALLENGE_TTL=20*60;
const CHALLENGE_MIN_AGE=2;

function spam_mode(array $config): string {
    return $config['actions']['spam_mode']??'standard';
}
function challenge_key(string $ticket): string {
    return 'ytf_ch_'.hash_hmac('sha256',$ticket,wp_salt('nonce'));
}
function issue_challenge(array $config,string $form_token,?int $now=null): ?array {
    $mode=spam_mode($config);
    if (!in_array($mode,['enhanced','question'],true)) return null;
    $now=$now??time();
    $ticket=bin2hex(random_bytes(24));
    $a=$mode==='question'?random_int(1,9):0;
    $b=$mode==='question'?random_int(1,9):0;
    $record=['form'=>hash('sha256',$form_token),'mode'=>$mode,'issued'=>$now,'answer'=>$a+$b];
    if (!set_transient(challenge_key($ticket),$record,CHALLENGE_TTL)) return null;
    $result=['ticket'=>$ticket,'expires_in'=>CHALLENGE_TTL,'wait_ms'=>(CHALLENGE_MIN_AGE*1000)+200];
    if ($mode==='question') { $result['question']='What is '.$a.' + '.$b.'?'; $result['operands']=[$a,$b]; }
    return $result;
}
function consume_challenge(array $config,string $form_token,$ticket,$answer,?int $now=null): string {
    $mode=spam_mode($config);
    if ($mode==='standard') return 'ok';
    if (!is_string($ticket) || !preg_match('/^[a-f0-9]{48}$/D',$ticket)) return 'spam_expired';
    $key=challenge_key($ticket);
    $record=get_transient($key);
    $now=$now??time();
    if (!is_array($record) || ($record['mode']??null)!==$mode ||
        !is_string($record['form']??null) || !hash_equals($record['form'],hash('sha256',$form_token)) ||
        !is_int($record['issued']??null) || $record['issued']>$now || $now-$record['issued']>=CHALLENGE_TTL) return 'spam_expired';
    if ($now-$record['issued']<CHALLENGE_MIN_AGE) return 'spam_wait';
    // Consume on either a correct or incorrect answer, refusing a second use.
    // The atomicity of deletion depends on the WordPress transient backend.
    if (!delete_transient($key)) return 'spam_expired';
    if ($mode==='question' && (!is_string($answer) || strlen($answer)>8 || !preg_match('/^[0-9]{1,2}$/D',trim($answer)) ||
        (int)trim($answer)!==($record['answer']??null))) return 'spam_answer';
    return 'ok';
}
function challenge_endpoint(): void {
    verify_submission_request();
    if (!empty($_FILES)) wp_send_json_error(['code'=>'invalid'],400);
    $token=post_string('token');
    $config=is_string($token)?read_token($token):null;
    if (!$config || !in_array(spam_mode($config),['enhanced','question'],true)) wp_send_json_error(['code'=>'token'],403);
    $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
    if (limited('challenge-ip:'.$ip,20) || limited('challenge-site',300)) wp_send_json_error(['code'=>'rate'],429);
    $result=null;
    try { $result=issue_challenge($config,$token); } catch (\Throwable $e) {}
    if (!$result) wp_send_json_error(['code'=>'spam_unavailable'],503);
    wp_send_json_success($result);
}
function enforce_spam_challenge(array $config,string $token): void {
    if (spam_mode($config)==='standard') return;
    if (spam_mode($config)==='turnstile') { enforce_turnstile($token); return; }
    $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
    if (limited('challenge-attempt:'.$ip,20) || limited('challenge-attempt-site',300)) wp_send_json_error(['code'=>'rate'],429);
    $result=consume_challenge($config,$token,post_string('ytf_challenge'),post_string('ytf_answer'));
    if ($result!=='ok') wp_send_json_error(['code'=>$result],$result==='spam_wait'?429:400);
}
