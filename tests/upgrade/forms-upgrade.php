<?php
declare(strict_types=1);
namespace YTForms;
// Run the two versions separately. The only data piped between processes is synthetic.
if (PHP_SAPI!=='cli' || defined('ABSPATH') || !extension_loaded('openssl') || !isset($argv[2])) {
    fwrite(STDERR, "Requires PHP CLI with OpenSSL, a mode and the plugin folder.\n");
    exit(2);
}
define('ABSPATH',__DIR__.'/');
define('DAY_IN_SECONDS',86400);
define('MINUTE_IN_SECONDS',60);
$clock=1800000000;
$site=1;
function time(): int { return $GLOBALS['clock']; }
function wp_salt($name): string { return 'isolated-rc-'.$name; }
function get_current_blog_id(): int { return $GLOBALS['site']; }
function home_url($path): string { return 'https://site.invalid'.$path; }
function site_url($path): string { return home_url($path); }
function wp_json_encode($value,$flags=0): string { return json_encode($value,$flags|JSON_THROW_ON_ERROR); }
function sanitize_text_field($value): string { return trim(strip_tags($value)); }
function sanitize_textarea_field($value): string { return trim(strip_tags($value)); }
function is_email($email) { return filter_var($email,FILTER_VALIDATE_EMAIL); }
function get_option($option,$fallback=false) { return $fallback; }
function verify(bool $ok,string $label): void {
    if (!$ok) throw new \RuntimeException($label);
    echo "PASS $label\n";
}
$emit=$argv[1]==='issue';
$expected=$emit?['1.0.0','1.1.0-rc.2','1.1.0-rc.3','1.1.0','1.1.1-rc.1']:['1.1.1'];
$dir=$argv[2];
if ((!$emit && $argv[1]!=='read') || !preg_match('/^ \* Version: (\S+)\s*$/m',
    file_get_contents($dir.'/yt-forms.php'),$match) || !in_array($match[1],$expected,true)) {
    throw new \RuntimeException('Expected YT Forms '.implode(' or ',$expected));
}
require $dir.'/includes/contact.php';
require $dir.'/includes/forms.php';
if (!crypto_available()) throw new \RuntimeException('Requires OpenSSL AES-256-GCM');
$opts=['recipient'=>'desk@example.org','mail_subject'=>'RC fixture','show_consent'=>true];
$fields=field_schema([(object)['type'=>'ytf_field','props'=>['field_type'=>'email','label'=>'Reply','required'=>true]]]);
$configs=['contact'=>mail_config($opts),'custom'=>form_config($opts,$fields)];
if ($emit) {
    echo wp_json_encode(array_map(__NAMESPACE__.'\\make_token',$configs));
    exit;
}
require $dir.'/includes/newsletter.php';
$tokens=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
foreach ($configs as $name=>$config) {
    $token=$tokens[$name];
    $site=1;
    $clock=1800000000;
    verify(read_token($token)===$config+['expires'=>$clock+7*DAY_IN_SECONDS],
        "YT Forms accepts the original $name configuration and expiry");
    verify(newsletter_resolve($token)===null,"A cached $name form cannot become a newsletter signup");
    $site=2;
    verify(read_token($token)===null,"The original $name form stays on its issuing site");
    $site=1;
    $clock+=7*DAY_IN_SECONDS+1;
    verify(read_token($token)===null,"The original $name form expires after seven days");
}
$ticket=newsletter_token(['page'=>42,'key'=>str_repeat('c',32),'revision'=>str_repeat('a',64),'notice'=>true]);
verify(strpos($ticket,'ytfn1.')===0 && read_token($ticket)===null,
    'A newsletter ticket cannot submit through a legacy contact route');
require __DIR__.'/forms-endpoints.php';
