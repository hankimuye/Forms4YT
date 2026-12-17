<?php
require __DIR__.'/contact-test.php';
function wp_remote_post($url,$args) {$GLOBALS['ts_calls'][]=[$url,$args];return $GLOBALS['ts_result'];}
function is_wp_error($result){return $result===false;}
function wp_remote_retrieve_response_code($result){return $result['status'];}
function wp_remote_retrieve_body($result){return $result['body'];}
function ts_response($changes=[],$status=200) {
    $data=array_replace(['success'=>true,'hostname'=>'example.com','action'=>'ytf_submit','cdata'=>$GLOBALS['binding']],$changes);
    $GLOBALS['ts_result']=['status'=>$status,'body'=>json_encode($data)];
}
function ts_submit($token,$response) {
    $_POST=['token'=>$token,'website'=>'','ytf_fields'=>$GLOBALS['input'],'ytf_turnstile'=>$response];
    $_FILES=[];$_SERVER['REQUEST_METHOD']='POST';
    try{YTForms\submit_form();}catch(JsonResponse $e){return $e;}
    throw new Exception('no response');
}
$cfg=YTForms\form_config(['spam_mode'=>'turnstile'],$schema);
$token=YTForms\make_token($cfg);
$GLOBALS['binding']=YTForms\turnstile_binding($token);
check(YTForms\spam_mode(YTForms\read_token($token))==='turnstile','signed mode');
$GLOBALS['ts_calls']=[];$GLOBALS['mail_history']=[];$GLOBALS['transients']=[];$GLOBALS['mail_ok']=true;
check(ts_submit($token,'valid_token')->data['code']==='turnstile_unavailable','no credentials fails closed');
$GLOBALS['test_turnstile_keys']=['site'=>'1x00000000000000000000AA','secret'=>'1x0000000000000000000000000000000AA'];
check(YTForms\turnstile_keys()===null,'dummy credentials rejected');
$GLOBALS['test_turnstile_keys']=['site'=>'real_site_12345','secret'=>'real_secret_12345'];
check(ts_submit($token,'')->data['code']==='turnstile_invalid','missing response rejected');
check(ts_submit($token,str_repeat('x',2049))->data['code']==='turnstile_invalid','oversized response rejected');
check(ts_submit($token,['x'])->data['code']==='turnstile_invalid','array response rejected');
check(count($GLOBALS['ts_calls'])===0,'malformed tokens never sent upstream');
foreach ([['success'=>false],['hostname'=>'evil.example'],['action'=>'other'],['cdata'=>str_repeat('a',64)]] as $change) {
    ts_response($change);
    check(ts_submit($token,'valid_token')->data['code']==='turnstile_invalid','reject '.array_key_first($change));
}
$GLOBALS['ts_result']=false;
check(ts_submit($token,'valid_token')->data['code']==='turnstile_unavailable','network failure closed');
ts_response([],503);
check(ts_submit($token,'valid_token')->data['code']==='turnstile_unavailable','upstream HTTP failure closed');
check(count($GLOBALS['mail_history'])===0,'no failed verification reaches mail');
ts_response();
$verified=ts_submit($token,'valid_token'); check($verified->status===200,'verified form sends '.json_encode($verified->data));
[$url,$args]=end($GLOBALS['ts_calls']);
check($url===YTForms\TURNSTILE_URL && $args['sslverify'] && $args['redirection']===0,'fixed HTTPS validation endpoint');
check($args['body']===['secret'=>'real_secret_12345','response'=>'valid_token'],'only verification credentials sent to Cloudflare');
check(strpos($GLOBALS['mail'][2],'valid_token')===false,'verification token excluded from email');
ts_response(['success'=>false,'error-codes'=>['timeout-or-duplicate']]);
check(ts_submit($token,'valid_token')->data['code']==='turnstile_invalid','provider replay rejection');
$GLOBALS['transients']=[];
$contact=YTForms\mail_config(['spam_mode'=>'turnstile','name_required'=>true,'show_subject'=>true,'show_consent'=>true]);
$ct=YTForms\make_token($contact);
$GLOBALS['binding']=YTForms\turnstile_binding($ct);ts_response();
check(invoke_endpoint($data+['ytf_turnstile'=>'valid_contact_token'],$ct)->status===200,'legacy contact supported');
$GLOBALS['transients']=[];ts_response(['success'=>false]);
for($i=0;$i<20;$i++) check(ts_submit($token,'bad_token')->data['code']==='turnstile_invalid','failed check limited '.$i);
check(ts_submit($token,'bad_token')->status===429,'provider call rate capped');
