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
require __DIR__.'/../yt-forms/includes/forms.php';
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

// Reset previous test counters to isolate new form submissions.
$GLOBALS['transients']=[]; $GLOBALS['mail_ok']=true;
$makeField=static function($type,$label,$required=false,$options='') {return (object)['type'=>'ytf_field','props'=>['field_type'=>$type,'label'=>$label,'required'=>$required,'options'=>$options]];};
$children=[
 $makeField('text','Name',true),$makeField('email','Email',true),$makeField('tel','Telephone'),
 $makeField('number','Quantity',true),$makeField('textarea','Message'),$makeField('select','Country',true,"Netherlands\nBelgium"),
 $makeField('radio','Choice',true,"A\nB"),$makeField('checkbox','Consent',true),$makeField('date','Date',true),
];
$schema=YTForms\field_schema($children);
check(count($schema)===9 && $schema[8]['id']==='f9','all field types normalized');
check(YTForms\field_schema([])===[],'blank form supported');
check(YTForms\field_schema([$makeField('invalid','Invalid')])===null,'unsupported field rejected');
check(YTForms\field_schema([$makeField('radio','No options')])===null,'empty choices rejected');
check(YTForms\field_schema([$makeField('radio','Duplicate',false,"A\nA")])===null,'duplicate choices rejected');
check(YTForms\field_schema(array_fill(0,21,$children[0]))===null,'field count limited');
check(YTForms\field_schema([$makeField('select','Over limit',false,implode("\n",range(1,13)))])===null,'choice count limited');
$cfg=YTForms\form_config(['recipient'=>'contact@example.com','mail_subject'=>'Test'],$schema);
$token2=YTForms\make_token($cfg);
check(YTForms\read_token($token2)['kind']==='form','form token round trip');
check(strpos(base64_decode($token2),'contact@example.com')===false,'recipient encrypted');
check(!isset($cfg['fields'][0]['placeholder']),'only submission fields signed');
$input=['f1'=>'Klaas','f2'=>'visitor@example.com','f3'=>'+31 123','f4'=>'2.5','f5'=>"Hello\nthere",'f6'=>'Netherlands','f7'=>'B','f8'=>'1','f9'=>'2026-12-17'];
$submission=YTForms\validate_form($cfg,$input);
check($submission['reply']==='visitor@example.com','first email is Reply-To');
check(strpos($submission['body'],"Quantity:\n2.5")!==false,'number included');
check(strpos($submission['body'],"Message:\nHello\nthere")!==false,'multiline preserved');
check(strpos($submission['body'],"Consent:\nYes")!==false,'checkbox included');
foreach (['f1'=>'','f2'=>"x@example.com\r\nBcc: other@example.com",'f4'=>'not numeric','f6'=>'Other','f7'=>'C','f8'=>'','f9'=>'2026-02-31','f3'=>['invalid'],'extra'=>'unexpected'] as $key=>$value) {
 check(YTForms\validate_form($cfg,array_replace($input,[$key=>$value]))===null,'invalid field rejected '.$key);
}
$optional=$schema; $optional[7]['required']=false; $noConsent=YTForms\form_config([],$optional);
check(strpos(YTForms\validate_form($noConsent,array_replace($input,['f8'=>'']))['body'],"Consent:\nNo")!==false,'optional unchecked recorded as no');
$single=YTForms\form_config([],YTForms\field_schema([$makeField('text','Comment',true)]));
check(YTForms\validate_form($single,['f1'=>'Hi'])['reply']==='','forms without email supported');
function invoke_form($data,$token,$website='') {
 $_POST=['token'=>$token,'website'=>$website,'ytf_fields'=>$data]; $_SERVER['REQUEST_METHOD']='POST';
 try {YTForms\submit_form();} catch(JsonResponse $e) {return $e;}
 throw new Exception('no response');
}
check(invoke_form($input,$token2)->status===200,'custom form endpoint success');
check($GLOBALS['mail'][0]==='contact@example.com' && $GLOBALS['mail'][3][1]==='Reply-To: visitor@example.com','custom recipient and reply-to');
check(invoke_form($input,$token2,'bot')->status===400,'custom honeypot');
check(invoke_form($input,$token)->status===403,'legacy token cannot submit to custom endpoint');
check(invoke_endpoint($data,$token2)->status===403,'custom token cannot submit to legacy endpoint');
check(invoke_form(array_replace($input,['f6'=>'bad']),$token2)->status===400,'choice enforced at endpoint');
$GLOBALS['mail_ok']=false; $error=invoke_form($input,$token2);
check($error->status===500 && $error->data['code']==='delivery','specific mail transport failure');
$_SERVER['HTTP_ORIGIN']='https://evil.example';$error=invoke_form($input,$token2);
check($error->status===403 && $error->data['code']==='origin','specific origin error');
