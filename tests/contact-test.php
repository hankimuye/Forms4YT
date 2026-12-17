<?php
define('ABSPATH', __DIR__);
define('DAY_IN_SECONDS', 86400);
define('MINUTE_IN_SECONDS', 60);
function wp_salt($scheme) { return 'test-only-salt-'.$scheme; }
function get_current_blog_id() { return 1; }
function sanitize_text_field($s) { return trim(preg_replace('/\s+/', ' ', strip_tags($s))); }
function sanitize_textarea_field($s) { return trim(strip_tags($s)); }
function is_email($s) { return filter_var($s,FILTER_VALIDATE_EMAIL) ?: false; }
function get_option($s) { return 'admin@example.com'; }
function wp_json_encode($v) { return json_encode($v); }
function wp_parse_url($u) { return parse_url($u); }
function home_url() { return 'https://example.com'; }
function site_url() { return 'https://example.com/wp'; }
function wp_unslash($s) { return stripslashes($s); }
function get_transient($k) { return $GLOBALS['transients'][$k] ?? false; }
function set_transient($k,$v,$t) { $GLOBALS['transients'][$k] = $v; return true; }
class JsonResponse extends Exception { public $data; public $status; public function __construct($data,$status) {$this->data=$data;$this->status=$status;} }
function wp_send_json_error($d,$s=400) {throw new JsonResponse($d,$s);}
function wp_send_json_success($d) {throw new JsonResponse($d,200);}
function wp_mail($to,$subject,$body,$headers) { $GLOBALS['mail'] = [$to,$subject,$body,$headers]; return $GLOBALS['mail_ok']??true; }
require __DIR__.'/../yt-forms/includes/contact.php';
function check($value,$label) { if (!$value) throw new Exception('FAIL '.$label); echo "PASS $label\n"; }
$config=YTForms\mail_config(['show_subject'=>true,'name_required'=>true,'show_consent'=>true]);
check($config['recipient']==='admin@example.com','default recipient');
check(YTForms\mail_config(['recipient'=>'bad'])===null,'invalid recipient');
$token=YTForms\make_token($config);
check(strlen($token)>32 && strpos(base64_decode($token),'admin@example.com')===false,'encrypted recipient');
check(YTForms\read_token($token)['recipient']==='admin@example.com','token round trip');
$raw=base64_decode($token);$raw[30]=chr(ord($raw[30])^1);
check(YTForms\read_token(base64_encode($raw))===null,'tampered token rejected');
check(YTForms\read_token('bad')===null,'malformed token rejected');
$data=['name'=>'Jane','email'=>'jane@example.com','subject'=>'Question','message'=>"Hello\nThere",'consent'=>'1','website'=>''];
check(YTForms\validate_submission($config,$data)['message']==="Hello\nThere",'valid fields');
foreach (['email'=>"x@example.com\r\nBcc: spam@example.com",'name'=>'','message'=>'','consent'=>'','website'=>'spam','subject'=>[], 'message'=>str_repeat('x',20001)] as $key=>$value) {
    check(YTForms\validate_submission($config,array_replace($data,[$key=>$value]))===null,'rejected '.$key);
}
check(YTForms\validate_submission(array_replace($config,['show_subject'=>false]),$data)['subject']==='','disabled subject ignored');
$_SERVER['HTTP_ORIGIN']='https://evil.example';check(!YTForms\origin_allowed(),'cross-origin blocked');
$_SERVER['HTTP_ORIGIN']='https://example.com';check(YTForms\origin_allowed(),'same origin accepted');
for ($i=0;$i<4;$i++) check(!YTForms\limited('sample',4),'rate attempt '.($i+1));
check(YTForms\limited('sample',4),'rate cap');
function invoke_endpoint($data,$token) {
    $_POST=$data+['token'=>$token]; $_SERVER['REQUEST_METHOD']='POST'; $_SERVER['REMOTE_ADDR']='192.0.2.1';
    try { YTForms\submit_contact(); } catch(JsonResponse $e) {return $e;}
    throw new Exception('no response');
}
require __DIR__.'/theme-stub.php';
check(invoke_endpoint($data,'invalid')->status===403,'endpoint rejects invalid token');
check(invoke_endpoint($data,$token)->status===200,'endpoint accepts valid message');
check($GLOBALS['mail'][0]==='admin@example.com' && $GLOBALS['mail'][3][1]==='Reply-To: jane@example.com','recipient and reply-to trusted');
$GLOBALS['mail_ok']=false;check(invoke_endpoint($data,$token)->status===500,'delivery failure returned');
check(invoke_endpoint(array_replace($data,['email'=>[]]),$token)->status===400,'array injection prevented');
