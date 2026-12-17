<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/appearance.php';
require_once __DIR__ . '/spam.php';
require_once __DIR__ . '/actions.php';

function crypto_available(): bool {
    return function_exists('openssl_encrypt') && function_exists('openssl_decrypt')
        && in_array('aes-256-gcm', openssl_get_cipher_methods(), true);
}
function key(): string {
    return hash_hmac('sha256', 'ytf-contact-token-v1:' . get_current_blog_id(), wp_salt('auth'), true);
}
function text($value, string $fallback = ''): string {
    $clean = is_string($value) ? sanitize_text_field($value) : '';
    return $clean !== '' ? $clean : $fallback;
}
function mail_config(array $props, ?string &$error = null): ?array {
    $recipient = text($props['recipient'] ?? '');
    if ($recipient === '') $recipient = (string) get_option('admin_email');
    if (!is_email($recipient)) { $error=visitor_text('Content → Email delivery: enter one valid recipient email address.'); return null; }
    $prefix = text($props['mail_subject'] ?? '');
    if ($prefix==='') $prefix=site_locale_messages(['Website contact form'])['Website contact form'];
    if (strlen($prefix) > 400) { $error=visitor_text('Content → Email delivery: shorten the email subject to 400 bytes or fewer.'); return null; }
    $actions = submission_actions_config($props,$error);
    if ($actions===null) return null;
    return [
        'recipient' => $recipient,
        'actions' => $actions,
        'prefix' => $prefix,
        'name_required' => !empty($props['name_required']),
        'show_subject' => !empty($props['show_subject']),
        'show_consent' => !empty($props['show_consent']),
    ];
}
function make_token(array $config): string {
    if (!crypto_available()) return '';
    $iv = random_bytes(12);
    $config['expires'] = time() + 7 * DAY_IN_SECONDS;
    $encoded = wp_json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($encoded)) return '';
    $cipher = openssl_encrypt($encoded, 'aes-256-gcm', key(), OPENSSL_RAW_DATA, $iv, $tag, 'ytf:v1', 16);
    if ($cipher === false) return '';
    $token = base64_encode($iv . $tag . $cipher);
    return strlen($token) <= 65536 ? $token : '';
}
function read_token(string $token): ?array {
    if (!crypto_available() || strlen($token) > 65536) return null;
    $raw = base64_decode($token, true);
    if ($raw === false || strlen($raw) < 29) return null;
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), 'ytf:v1');
    if ($plain === false) return null;
    $config = json_decode($plain, true);
    if (!is_array($config) || !is_string($config['recipient'] ?? null) || !is_email($config['recipient'])
        || !is_string($config['prefix'] ?? null) || strlen($config['prefix']) > 400
        || !isset($config['expires']) || !is_int($config['expires']) || $config['expires'] < time()) return null;
    if (array_key_exists('actions',$config) && !valid_actions($config['actions'])) return null;
    if (($config['kind'] ?? '') === 'form') {
        if (!valid_form_token($config)) return null;
    } elseif (isset($config['kind']) || !is_bool($config['name_required'] ?? null)
        || !is_bool($config['show_subject'] ?? null) || !is_bool($config['show_consent'] ?? null)) return null;
    return $config;
}
function post_string(string $key): ?string {
    if (!isset($_POST[$key])) return '';
    return is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : null;
}
function validate_submission(array $config, array $fields): ?array {
    foreach (['name','email','subject','message','consent','website'] as $k) {
        if (!isset($fields[$k]) || !is_string($fields[$k])) return null;
    }
    if (trim($fields['website']) !== '' || strlen($fields['name']) > 400 || strlen($fields['email']) > 254
        || strlen($fields['subject']) > 400 || strlen($fields['message']) > 20000 || strlen($fields['consent']) > 3) return null;
    $name = sanitize_text_field($fields['name']);
    $email = trim($fields['email']);
    $subject = $config['show_subject'] ? sanitize_text_field($fields['subject']) : '';
    $message = sanitize_textarea_field($fields['message']);
    if (($config['name_required'] && $name === '') || $message === '' || !is_email($email)
        || preg_match('/[\r\n]/', $fields['email']) || ($config['show_consent'] && $fields['consent'] !== '1')) return null;
    return ['name' => $name, 'email' => $email, 'subject' => $subject, 'message' => $message];
}
function origin_key(string $url): string {
    $parts = wp_parse_url($url);
    if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) return '';
    $scheme = strtolower($parts['scheme']);
    $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);
    return $scheme . '://' . strtolower($parts['host']) . ':' . $port;
}
function origin_allowed(): bool {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin === '') return true; // Non-browser clients remain subject to token and rate limits.
    if (!is_string($origin)) return false;
    $key = origin_key($origin);
    return $key !== '' && in_array($key, [origin_key(home_url()), origin_key(site_url())], true);
}
function limited(string $scope, int $max): bool {
    // Best-effort transient counters, not a substitute for perimeter rate limiting.
    $key = 'ytf_rl_' . hash_hmac('sha256', $scope, wp_salt('nonce'));
    $count = (int) get_transient($key);
    if ($count >= $max) return true;
    set_transient($key, $count + 1, 10 * MINUTE_IN_SECONDS);
    return false;
}
function verify_submission_request(): void {
    if (!supports_theme() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') wp_send_json_error(['code'=>'unavailable'],403);
    if (!origin_allowed()) wp_send_json_error(['code'=>'origin'],403);
}
function enforce_rate_limit(): void {
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (limited('ip:' . $ip, 4) || limited('site', 60)) wp_send_json_error(['code'=>'rate'],429);
}
function send_mail(string $recipient,string $subject,string $body,string $reply='',array $attachments=[]): bool {
    if (!is_email($recipient)) return false;
    $headers=['Content-Type: text/plain; charset=UTF-8'];
    if ($reply !== '') {
        if (!is_email($reply) || preg_match('/[\r\n]/',$reply)) return false;
        $headers[]='Reply-To: '.$reply;
    }
    try {
        return (bool) wp_mail($recipient,sanitize_text_field($subject),$body,$headers,$attachments);
    } catch (\Throwable $e) {
        return false;
    }
}
function deliver_mail(string $recipient,string $subject,string $body,string $reply=''): void {
    if (!send_mail($recipient,$subject,$body,$reply)) wp_send_json_error(['code'=>'delivery'],500);
    wp_send_json_success(['code'=>'sent']);
}
function submit_contact(): void {
    verify_submission_request();
    $token = post_string('token');
    $config = is_string($token) ? read_token($token) : null;
    if (!$config || isset($config['kind'])) wp_send_json_error(['code'=>'token'],403);
    if (!empty($_FILES)) wp_send_json_error(['code'=>'upload'],400);
    $fields = [];
    foreach (['name','email','subject','message','consent','website'] as $field) $fields[$field] = post_string($field);
    $data = validate_submission($config, $fields);
    if (!$data) wp_send_json_error(['code' => 'invalid'], 400);
    enforce_spam_challenge($config,$token);
    enforce_rate_limit();
    $subject = sanitize_text_field($config['prefix']);
    if ($data['subject'] !== '') $subject .= ': ' . $data['subject'];
    $labels=site_locale_messages(['Name','Email','Message','Privacy acknowledgement: yes']);
    $body = $labels['Name'].": {$data['name']}\n".$labels['Email'].": {$data['email']}\n";
    if ($config['show_consent']) $body .= $labels['Privacy acknowledgement: yes']."\n";
    $body .= "\n".$labels['Message'].":\n{$data['message']}";
    finish_submission($config,$subject,$body,$data['email']);
}
