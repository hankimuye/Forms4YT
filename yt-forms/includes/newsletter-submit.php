<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

/** This route accepts only a current newsletter binding. Legacy form tokens stay on their own route. */
function newsletter_submission_plan(string $token): ?array {
    if ($token==='') return null;
    try {
        $plan=newsletter_resolve($token);
        if (!$plan || ($plan['token']??null)!==$token || !in_array($plan['mode']??null,['subscribe','mixed'],true)
            || !is_array($plan['config']??null) || !valid_form_token($plan['config'])
            || !is_string($plan['email']??null) || !is_string($plan['consent']??null)) return null;
        $fields=array_column($plan['config']['fields'],null,'id');
        $email=$fields[$plan['email']]??[];
        $consent=$fields[$plan['consent']]??[];
        $only=$plan['mode']==='subscribe';
        if (($email['type']??null)!=='email' || !$email['required'] || isset($email['condition'])
            || ($consent['type']??null)!=='checkbox' || $consent['required']!==$only || isset($consent['condition'])
            || ($only && count($fields)!==2)) return null;
        return $plan;
    } catch (\Throwable $e) { return null; }
}

/** Issue the existing local challenge against the distinct newsletter token. */
function newsletter_challenge(): void {
    verify_submission_request();
    if (post_string('action')!=='ytf_subscription_challenge' || !empty($_FILES)
        || array_diff(array_keys($_POST),['action','token'])) wp_send_json_error(['code'=>'invalid'],400);
    $token=post_string('token')??'';
    $plan=newsletter_submission_plan($token);
    if (!$plan || !in_array(spam_mode($plan['config']),['enhanced','question'],true)) wp_send_json_error(['code'=>'token'],403);
    $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
    if (limited('challenge-ip:'.$ip,20) || limited('challenge-site',300)) wp_send_json_error(['code'=>'rate'],429);
    $result=null;
    try { $result=issue_challenge($plan['config'],$token); } catch (\Throwable $e) {}
    if (!$result) wp_send_json_error(['code'=>'spam_unavailable'],503);
    wp_send_json_success($result);
}

/** Unslash only known inputs with bounded shape. validate_form enforces visibility, type and value constraints. */
function newsletter_posted_values(array $types): ?array {
    $posted=$_POST['ytf_fields']??null;
    if (!is_array($posted) || count($posted)>MAX_FIELDS) return null;
    $values=[];
    foreach ($posted as $id=>$value) {
        if (!is_string($id) || !isset($types[$id]) || $types[$id]==='file') return null;
        if ($types[$id]==='checkbox_group') {
            if (!is_array($value) || count($value)>MAX_CHOICES || !list_values($value)) return null;
            $values[$id]=[];
            foreach ($value as $item) {
                if (!is_string($item) || strlen($item)>240) return null;
                $values[$id][]=wp_unslash($item);
            }
        } else {
            if (!is_string($value) || ($types[$id]==='checkbox' && !in_array($value,['','1'],true))) return null;
            $values[$id]=wp_unslash($value);
        }
    }
    return $values;
}

/** Use ordinary configured actions only in explicit mixed mode. */
function newsletter_contact_result(array $config,array $data,array $paths): array {
    $subject=$config['prefix'];
    $mailBody=null;
    if (!empty($config['notification_templates'])) {
        $subject=notification_subject(expand_notification($subject,$config['fields'],$data['values'],$data['body']));
        if ($subject==='') $subject=site_locale_messages(['Website form submission'])['Website form submission'];
        if (!empty($config['notification_body'])) {
            $mailBody=expand_notification($config['notification_body'],$config['fields'],$data['values'],$data['body']);
            if (strpos($config['notification_body'],'{{all_fields}}')===false) {
                $heading=site_locale_messages(['Original submission'])['Original submission'];
                $mailBody.="\n\n--- ".$heading." ---\n".$data['body'];
            }
        }
    }
    return run_submission_actions($config,$subject,$data['body'],$data['reply'],$mailBody,$paths);
}

function submit_newsletter(): void {
    verify_submission_request();
    $allowed=['action','token','website','ytf_fields','ytf_answer','ytf_challenge','ytf_turnstile'];
    if (post_string('action')!=='ytf_subscription' || post_string('website')!==''
        || array_diff(array_keys($_POST),$allowed)) wp_send_json_error(['code'=>'invalid'],400);
    $token=post_string('token')??'';
    $plan=newsletter_submission_plan($token);
    if (!$plan) wp_send_json_error(['code'=>'token'],403);
    $config=$plan['config'];
    $types=array_column($config['fields'],'type','id');
    $values=newsletter_posted_values($types);
    if ($values===null) wp_send_json_error(['code'=>'invalid'],400);
    enforce_spam_challenge($config,$token);
    $fileForm=in_array('file',$types,true);
    if ($fileForm) enforce_rate_limit();
    $uploads=parse_uploads($config,$_FILES??[]);
    if ($uploads===null) wp_send_json_error(['code'=>'upload'],400);
    $data=validate_form($config,$values,$uploads);
    if (!$data) wp_send_json_error(['code'=>'invalid'],400);
    if (!$fileForm) enforce_rate_limit();
    $checked=($values[$plan['consent']]??'')==='1';
    $mixed=$plan['mode']==='mixed';
    if (!$mixed && !$checked) wp_send_json_error(['code'=>'invalid'],400);

    // Both actions must wait until any attachments have passed validation and private staging.
    $staged=null;
    try { $staged=stage_uploads($uploads); } catch (\Throwable $e) {}
    if (!$staged) wp_send_json_error(['code'=>'upload'],500);
    if ($staged['paths']) register_shutdown_function(static function() use ($staged) {
        cleanup_uploads($staged['directory'],$staged['paths']);
    });
    try {
        $fresh=newsletter_submission_plan($token);
        if (!$fresh) wp_send_json_error(['code'=>'token'],403);
        foreach (['binding','revision','mode','config','email','consent'] as $key) {
            if (!isset($fresh[$key]) || $fresh[$key]!==$plan[$key]) wp_send_json_error(['code'=>'token'],403);
        }
        $subscription='unavailable';
        if ($checked && !empty($plan['notice']) && $fresh['notice']===$plan['notice']) {
            // Never forward contact contents, the first reply-to, file paths, or a translated yes/no answer.
            try { $outcome=NewsletterRequest::deliver($fresh,$data['values'][$plan['email']]); }
            catch (\Throwable $e) { $outcome='uncertain'; }
            if (in_array($outcome,['received','uncertain'],true)) $subscription=$outcome;
        }
        $contact='none';
        if ($mixed) {
            try { $result=newsletter_contact_result($config,$data,$staged['paths']); }
            catch (\Throwable $e) { $result=['code'=>'partial']; }
            $contact=in_array($result['code'],['sent','partial'],true)?$result['code']:'failed';
        }
    } finally {
        cleanup_uploads($staged['directory'],$staged['paths']);
    }
    // Ordinary contact behavior (including redirect) applies only if the optional action was skipped.
    if (!$checked) { send_action_result($result); return; }
    wp_send_json_success(['code'=>'newsletter','subscription'=>$subscription,'contact'=>$contact]);
}
