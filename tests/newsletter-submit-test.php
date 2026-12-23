<?php
namespace YTForms;
/** Exercise the newsletter AJAX handlers with local configuration, request and mail recorders. */
if (PHP_SAPI!=='cli' || defined('ABSPATH')) exit(1);
define('ABSPATH',__DIR__);
define('MINUTE_IN_SECONDS',60);
define('DAY_IN_SECONDS',86400);
require __DIR__.'/../yt-forms/includes/contact.php';
require __DIR__.'/../yt-forms/includes/forms.php';
require __DIR__.'/../yt-forms/includes/newsletter-submit.php';

function check($ok,string $label): void {
    if (!$ok) throw new \RuntimeException('FAIL '.$label);
    echo 'PASS '.$label."\n";
}
function supports_theme(): bool { return true; }
function home_url(): string { return 'https://example.invalid'; }
function site_url(): string { return home_url(); }
function wp_parse_url($url,$part=-1) { return parse_url($url,$part); }
function wp_salt($name) { return 'test-'.$name; }
function wp_unslash($value) { return stripslashes($value); }
function get_option($key,$fallback=false) { return $fallback; }
function sanitize_text_field($value) { return trim(preg_replace('/\s+/',' ',strip_tags($value))); }
function sanitize_textarea_field($value) { return trim(strip_tags($value)); }
function is_email($value) { return filter_var($value,FILTER_VALIDATE_EMAIL); }
function set_transient($key,$value,$ttl) { $GLOBALS['cache'][$key]=$value; return true; }
function get_transient($key) { return $GLOBALS['cache'][$key]??false; }
function delete_transient($key) { unset($GLOBALS['cache'][$key]); return true; }
function wp_mail(...$args) {
    $GLOBALS['messages'][]=$args;
    return array_shift($GLOBALS['replies'])??true;
}
function store_submission(...$args) { $GLOBALS['stored'][]=$args; return $GLOBALS['storageId']; }
function update_submission_status(...$args) { return true; }

final class Reply extends \Exception {
    public $status;
    public $body;
    public function __construct($status,$body) { $this->status=$status; $this->body=$body; }
}
function wp_send_json_error($body,$status) { throw new Reply($status,$body); }
function wp_send_json_success($body) { throw new Reply(200,$body); }
function newsletter_resolve(string $token): ?array {
    if ($token!=='local-binding') return null;
    $plan=$GLOBALS['binding'];
    if (!empty($GLOBALS['change']) && ++$GLOBALS['reads']===2) $plan=($GLOBALS['change'])($plan);
    return $plan;
}
final class NewsletterRequest {
    public static function deliver(array $plan,string $email): string {
        $GLOBALS['requests'][]=func_get_args();
        if ($GLOBALS['outcome']==='exception') throw new \RuntimeException('Private diagnostic');
        return $GLOBALS['outcome'];
    }
}

function scenario(bool $mixed=false,array $options=[]): void {
    $GLOBALS['cache']=$GLOBALS['requests']=$GLOBALS['messages']=$GLOBALS['stored']=$GLOBALS['replies']=[];
    $GLOBALS['storageId']=1;
    $GLOBALS['outcome']='received';
    $GLOBALS['change']=null;
    $GLOBALS['reads']=0;
    $_SERVER=['REQUEST_METHOD'=>'POST','HTTP_ORIGIN'=>home_url(),'REMOTE_ADDR'=>'192.0.2.20'];
    $_FILES=[];
    $input=[
        ['field_type'=>'email','label'=>'Newsletter address','required'=>true],
        ['field_type'=>'checkbox','label'=>'Yes, subscribe','required'=>!$mixed],
    ];
    if ($mixed) {
        array_unshift($input,['field_type'=>'email','label'=>'Reply address','required'=>true]);
        $input[]=['field_type'=>'textarea','label'=>'Message','required'=>true];
    }
    $schema=field_schema(array_map(static function($props) {
        return (object)['type'=>'ytf_field','props'=>$props];
    },$input));
    $settings=$options+['recipient'=>'owner@example.org','mail_subject'=>'Question from {{Reply address}}',
        'notification_body'=>'Please respond','redirect_enabled'=>true,'redirect_url'=>'/thanks'];
    $config=$mixed?form_config($settings,$schema):['kind'=>'form','fields'=>$schema,
        'actions'=>submission_actions_config($options)];
    if (!$config) throw new \RuntimeException('Fixture configuration failed');
    $GLOBALS['binding']=['mode'=>$mixed?'mixed':'subscribe','email'=>$mixed?'f2':'f1','consent'=>$mixed?'f3':'f2',
        'binding'=>hash('sha256','binding'),'revision'=>hash('sha256','revision'),'config'=>$config,
        'notice'=>['list'=>4,'version'=>2,'notice_id'=>hash('sha256','notice'),'locale'=>'nl'],
        'token'=>'local-binding'];
    $fields=$mixed?['f1'=>'reply@example.org','f2'=>'reader@example.org','f3'=>'1','f4'=>'Private contact body']
        :['f1'=>'reader@example.org','f2'=>'1'];
    $_POST=['action'=>'ytf_subscription','token'=>'local-binding','website'=>'','ytf_fields'=>$fields];
}
function submit(bool $challenge=false): Reply {
    try {
        if ($challenge) newsletter_challenge();
        else submit_newsletter();
    } catch (Reply $r) { return $r; }
    throw new \RuntimeException('Missing response');
}
function blocked(string $code,string $label): void {
    $r=submit();
    check($r->status>=400 && $r->body===['code'=>$code] && !$GLOBALS['requests']
        && !$GLOBALS['messages'] && !$GLOBALS['stored'],$label);
}
function independent(Reply $r,string $subscription,string $contact): bool {
    return $r->status===200 && $r->body===['code'=>'newsletter','subscription'=>$subscription,'contact'=>$contact];
}

scenario();
check(independent(submit(),'received','none') && $requests===[[$binding,'reader@example.org']]
    && !$messages && !$stored,'A standalone request carries one validated address and runs no contact actions');
scenario();
unset($_POST['ytf_fields']['f2']);
blocked('invalid','Standalone signup requires an explicit check');
foreach (['Yes',true,1,['1']] as $value) {
    scenario();
    $_POST['ytf_fields']['f2']=$value;
    blocked('invalid','Reject non-authoritative checkbox value '.json_encode($value));
}
scenario(true);
unset($_POST['ytf_fields']['f3']);
$r=submit();
check($r->body===['code'=>'sent','redirect'=>'/thanks'] && count($messages)===1 && !$requests,
    'An unchecked mixed form keeps its ordinary contact behavior and redirect');
scenario(true);
check(independent(submit(),'received','sent') && $requests===[[$binding,'reader@example.org']]
    && count($messages)===1 && $messages[0][0]==='owner@example.org'
    && $messages[0][1]==='Question from reply@example.org' && strpos($messages[0][2],'Private contact body')!==false,
    'Checked mixed signup uses the mapped second address, preserves the owner message and suppresses redirect');
scenario(true);
$replies=[false];
check(independent(submit(),'received','failed') && count($requests)===1 && count($messages)===1,
    'Owner mail failure neither hides nor retries an accepted subscription request');
scenario(true,['confirmation_enabled'=>true,'confirmation_subject'=>'Receipt','confirmation_body'=>'Thanks']);
$replies=[true,false];
check(independent(submit(),'received','partial') && count($requests)===1 && count($messages)===2,
    'Ordinary contact confirmation failure is distinct from the newsletter request');
scenario(true,['storage_enabled'=>true]);
$storageId=0;
check(independent(submit(),'received','failed') && count($requests)===1 && count($stored)===1 && !$messages,
    'Storage failure does not undo a submitted newsletter request');
foreach (['invalid'=>'unavailable','unavailable'=>'unavailable','uncertain'=>'uncertain','exception'=>'uncertain'] as $result=>$safe) {
    scenario(true);
    $outcome=$result;
    check(independent(submit(),$safe,'sent') && count($requests)===1 && count($messages)===1,
        'No redirect, retry or private details on bridge result '.$result);
}
scenario(true);
$binding['notice']=null;
check(independent(submit(),'unavailable','sent') && !$requests && count($messages)===1,
    'Unavailable News cannot prevent a valid optional contact message');
scenario();
$binding['notice']=null;
check(independent(submit(),'unavailable','none') && !$requests && !$messages,
    'Missing list cannot turn standalone signup into contact mail');
scenario(true);
$change=static function($plan) { $plan['notice']=null; return $plan; };
check(independent(submit(),'unavailable','sent') && !$requests && count($messages)===1,
    'Losing News during processing preserves contact only');
scenario(true);
$change=static function($plan) { $plan['revision']=hash('sha256','replacement'); return $plan; };
blocked('token','A replaced binding between initial and final resolution stops both actions');
scenario(true);
$change=static function($plan) { $plan['config']['recipient']='other@example.org'; return $plan; };
blocked('token','A changed contact recipient cannot reuse the previous authorization');
scenario(true);
$_POST['token']='legacy';
blocked('token','An unknown or legacy token cannot enter either action');
scenario(true);
$_SERVER['HTTP_ORIGIN']='https://other.invalid';
blocked('origin','Cross-origin requests do not reach the bridge');
scenario(true);
$_POST['website']='filled';
blocked('invalid','Honeypot blocks both actions');
scenario(true);
$_POST['list']='6';
blocked('invalid','The visitor cannot set the list');
scenario(true);
$_POST['ytf_fields']['f2']='bad';
blocked('invalid','A valid reply-to cannot replace an invalid newsletter mailbox');
scenario(true);
$_POST['ytf_fields']['f5']='forged input';
blocked('invalid','Only configured field identifiers are accepted');
scenario(true);
unset($_POST['ytf_fields']['f4']);
blocked('invalid','An invalid contact message cannot trigger subscription');
scenario(true);
$_FILES=['other'=>['name'=>'file.txt']];
blocked('upload','Unexpected attachments stop both actions');
scenario(true);
$binding['config']['fields'][]=['id'=>'f5','type'=>'file','label'=>'Invoice','required'=>true,
    'options'=>[],'upload_profile'=>'pdf','upload_mb'=>1];
blocked('invalid','Missing required attachment prevents subscription');
scenario(true);
$binding['config']['fields'][2]['required']=true;
blocked('token','Newsletter consent cannot be required for contact');
scenario(true);
for ($i=0;$i<4;$i++) limited('ip:'.$_SERVER['REMOTE_ADDR'],4);
blocked('rate','Existing form rate limit applies before either action');
scenario(true,['spam_mode'=>'turnstile']);
blocked('turnstile_invalid','Missing Turnstile response fails before any mail or subscription');
scenario(false,['spam_mode'=>'question']);
$original=$_POST;
$_POST=['action'=>'ytf_subscription_challenge','token'=>'legacy'];
check(submit(true)->status===403,'The new challenge handler refuses legacy tokens');
$_POST['token']='local-binding';
$challenge=submit(true);
check($challenge->status===200 && count($challenge->body['operands'])===2 && !$requests && !$messages,
    'The dedicated challenge endpoint performs no subscription or mail actions');
$_POST=$original+['ytf_challenge'=>$challenge->body['ticket'],'ytf_answer'=>(string)array_sum($challenge->body['operands'])];
$cache[challenge_key($challenge->body['ticket'])]['issued']=time()-3;
check(independent(submit(),'received','none') && count($requests)===1,
    'A valid question permits exactly one subscription call');
$r=submit();
check($r->body===['code'=>'spam_expired'] && count($requests)===1,
    'Replaying the same challenge creates no new bridge call');
