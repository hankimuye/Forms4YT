<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

const RETENTION_DAYS = [7,30,90,365];

function safe_redirect_path($value): ?string {
    if (!is_string($value)) return null;
    $value = trim($value);
    if ($value === '') return '';
    if (strlen($value)>2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $value)) return null;
    $parts = wp_parse_url($value);
    if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) return null;
    if (isset($parts['scheme']) || isset($parts['host'])) {
        if (!in_array(strtolower($parts['scheme']??''),['http','https'],true)
            || origin_key($value)!==origin_key(home_url())) return null;
    } elseif ($value[0]!=='/' || substr($value,0,2)==='//') return null;
    $path = $parts['path'] ?? '/';
    if ($path==='' || $path[0]!=='/' || substr($path,0,2)==='//') return null;
    return $path.(isset($parts['query'])?'?'.$parts['query']:'').(isset($parts['fragment'])?'#'.$parts['fragment']:'');
}

function submission_actions_config(array $props, ?string &$error = null): ?array {
    $confirmation = !empty($props['confirmation_enabled']);
    $storage = !empty($props['storage_enabled']);
    $redirect = !empty($props['redirect_enabled']) ? safe_redirect_path($props['redirect_url']??'') : '';
    if ($redirect===null || (!empty($props['redirect_enabled']) && $redirect==='')) { $error=visitor_text('Actions → Redirect: enter a valid path starting with / or a full URL on this website (same origin).'); return null; }
    $subject = $confirmation ? text($props['confirmation_subject']??'') : '';
    $body = $confirmation && is_string($props['confirmation_body']??null) ? sanitize_textarea_field($props['confirmation_body']) : '';
    $days = $storage ? (int)($props['retention_days']??30) : 30;
    $spam_mode=$props['spam_mode']??'standard';
    if (!in_array($spam_mode,SPAM_MODES,true)) { $error=visitor_text('Actions → Spam protection: choose a valid protection level.'); return null; }
    $actions = ['spam_mode'=>$spam_mode,'confirmation'=>$confirmation,'confirmation_copy'=>$confirmation && !empty($props['confirmation_copy']),'subject'=>$subject,'body'=>$body,'redirect'=>$redirect,
        'storage'=>$storage,'days'=>$days,'label'=>text($props['name']??'',text($props['mail_subject']??''))];
    if ($actions['label']==='') $actions['label']=site_locale_messages(['Website form'])['Website form'];
    if ($confirmation && ($subject==='' || strlen($subject)>400)) { $error=visitor_text('Actions → Confirmation: enter a subject (maximum 400 bytes).'); return null; }
    if ($confirmation && ($body==='' || strlen($body)>10000)) { $error=visitor_text('Actions → Confirmation: enter a message (maximum 10,000 bytes).'); return null; }
    if (!in_array($days,RETENTION_DAYS,true)) { $error=visitor_text('Actions → Storage: select a valid retention period.'); return null; }
    if (strlen($actions['label'])>400) { $error=visitor_text('Shorten the form name to 400 bytes or fewer.'); return null; }
    return valid_actions($actions) ? $actions : null;
}

function valid_actions($actions): bool {
    return is_array($actions) && (!array_key_exists('spam_mode',$actions) || in_array($actions['spam_mode'],SPAM_MODES,true)) && is_bool($actions['confirmation']??null) && is_bool($actions['storage']??null)
        && (!array_key_exists('confirmation_copy',$actions) || (is_bool($actions['confirmation_copy']) && ($actions['confirmation'] || !$actions['confirmation_copy'])))
        && is_string($actions['subject']??null) && strlen($actions['subject'])<=400
        && is_string($actions['body']??null) && strlen($actions['body'])<=10000
        && (!$actions['confirmation'] || ($actions['subject']!=='' && $actions['body']!==''))
        && is_string($actions['redirect']??null) && safe_redirect_path($actions['redirect'])===$actions['redirect']
        && in_array($actions['days']??null,RETENTION_DAYS,true)
        && is_string($actions['label']??null) && strlen($actions['label'])<=400;
}

function run_submission_actions(array $config,string $subject,string $body,string $reply='',?string $mail_body=null,array $attachments=[]): array {
    $actions = $config['actions'] ?? [];
    $id = 0;
    $confirmation = !empty($actions['confirmation']);
    if (!empty($actions['storage'])) {
        $id = store_submission($actions['label'],$body,$actions['days'],$confirmation);
        if (!$id) return ['code'=>'storage'];
    }
    $sent = send_mail($config['recipient'],$subject,$mail_body??$body,$reply,$attachments);
    $confirmation_status = $confirmation ? 'skipped' : 'disabled';
    if ($sent && $confirmation) {
        $confirmation_status = 'failed';
        if (is_email($reply)) {
            if (limited('confirmation:'.strtolower($reply),2)) $confirmation_status = 'rate';
            else {
                $confirmation_body = $actions['body'];
                if (!empty($actions['confirmation_copy'])) {
                    $labels=site_locale_messages(['Copy of your submission','If you did not submit this form, please disregard this email.']);
                    $confirmation_body .= "\n\n--- ".$labels['Copy of your submission']." ---\n".$body."\n\n".$labels['If you did not submit this form, please disregard this email.'];
                }
                if (send_mail($reply,$actions['subject'],$confirmation_body,$config['recipient'])) $confirmation_status = 'sent';
            }
        }
    }
    $updated = !$id || update_submission_status($id,$sent?'sent':'failed',$confirmation_status);
    if (!$sent && !$id) return ['code'=>'delivery'];
    if (!$sent || !$updated || ($confirmation && $confirmation_status!=='sent')) return ['code'=>'partial'];
    $result = ['code'=>'sent'];
    if (!empty($actions['redirect'])) $result['redirect']=$actions['redirect'];
    return $result;
}

function finish_submission(array $config,string $subject,string $body,string $reply='',?string $mail_body=null): void {
    $result = run_submission_actions($config,$subject,$body,$reply,$mail_body);
    send_action_result($result);
}
function send_action_result(array $result): void {
    if (in_array($result['code'],['storage','delivery'],true)) wp_send_json_error($result,500);
    wp_send_json_success($result);
}
