<?php
require __DIR__.'/contact-test.php';
function delete_transient($key) {
    if (!isset($GLOBALS['transients'][$key])) return false;
    unset($GLOBALS['transients'][$key]); return true;
}
$cfg=YTForms\form_config(['spam_mode'=>'enhanced'],$schema);
$token=YTForms\make_token($cfg);
check(YTForms\spam_mode(YTForms\read_token($token))==='enhanced','spam mode authenticated in form token');
check(YTForms\mail_config(['spam_mode'=>'unknown'])===null,'unknown mode fails configuration');
$legacy=$cfg;unset($legacy['actions']['spam_mode']);
check(YTForms\spam_mode(YTForms\read_token(YTForms\make_token($legacy)))==='standard','old token stays standard');
$GLOBALS['transients']=[];
$now=100000;
$ticket=YTForms\issue_challenge($cfg,$token,$now);
check(is_array($ticket) && strlen($ticket['ticket'])===48 && !isset($ticket['question']),'invisible ticket issued');
$id=$ticket['ticket'];
check(YTForms\consume_challenge($cfg,$token,$id,'',$now+1)==='spam_wait','too-fast submission blocked');
check(YTForms\consume_challenge($cfg,'different token',$id,'',$now+10)==='spam_expired','ticket bound to form token');
check(YTForms\consume_challenge($cfg,$token,$id,'',$now+10)==='ok','valid ticket accepted');
check(YTForms\consume_challenge($cfg,$token,$id,'',$now+11)==='spam_expired','replay rejected');
$expired=YTForms\issue_challenge($cfg,$token,$now);
check(YTForms\consume_challenge($cfg,$token,$expired['ticket'],'',$now+1200)==='spam_expired','ticket expires');
check(YTForms\consume_challenge($cfg,$token,'tampered','',$now+20)==='spam_expired','malformed ticket rejected');
$qcfg=YTForms\form_config(['spam_mode'=>'question'],$schema);
$qtoken=YTForms\make_token($qcfg);
$q=YTForms\issue_challenge($qcfg,$qtoken,$now);
check(preg_match('/^What is (\d) \+ (\d)\?$/',$q['question'],$m)===1,'local arithmetic question issued');
check(YTForms\consume_challenge($qcfg,$qtoken,$q['ticket'],'99',$now+3)==='spam_answer','wrong answer rejected');
check(YTForms\consume_challenge($qcfg,$qtoken,$q['ticket'],(string)($m[1]+$m[2]),$now+4)==='spam_expired','wrong answer consumes ticket');
$q=YTForms\issue_challenge($qcfg,$qtoken,$now);
preg_match('/(\d) \+ (\d)/',$q['question'],$m);
check(YTForms\consume_challenge($qcfg,$qtoken,$q['ticket'],(string)($m[1]+$m[2]),$now+3)==='ok','correct answer accepted');
function request_challenge($token) {
    $_POST=['token'=>$token];$_FILES=[];$_SERVER['REQUEST_METHOD']='POST';
    try{YTForms\challenge_endpoint();}catch(JsonResponse $e){return $e;}
    throw new Exception('no response');
}
function protected_submit($data,$token,$ticket='',$answer='') {
    $_POST=['token'=>$token,'website'=>'','ytf_fields'=>$data,'ytf_challenge'=>$ticket,'ytf_answer'=>$answer];
    $_FILES=[];$_SERVER['REQUEST_METHOD']='POST';
    try{YTForms\submit_form();}catch(JsonResponse $e){return $e;}
    throw new Exception('no response');
}
$GLOBALS['transients']=[]; $GLOBALS['mail_history']=[]; $GLOBALS['mail_ok']=true;
$resp=request_challenge($token);
check($resp->status===200 && isset($resp->data['ticket']),'challenge AJAX endpoint');
$ticket=$resp->data['ticket'];
check(protected_submit($input,$token)->data['code']==='spam_expired' && !$GLOBALS['mail_history'],'missing ticket blocks mail');
check(protected_submit($input,$token,$ticket)->data['code']==='spam_wait','new ticket blocked until minimum age');
$GLOBALS['transients'][YTForms\challenge_key($ticket)]['issued']=time()-3;
check(protected_submit($input,$token,$ticket)->status===200 && count($GLOBALS['mail_history'])===1,'valid protected submission delivers');
check(protected_submit($input,$token,$ticket)->data['code']==='spam_expired' && count($GLOBALS['mail_history'])===1,'replay never reaches mail');
$GLOBALS['transients']=[];$GLOBALS['mail_history']=[];
$contact=YTForms\mail_config(['spam_mode'=>'enhanced','name_required'=>true,'show_subject'=>true,'show_consent'=>true]);
$ct=YTForms\make_token($contact);
$ticket=YTForms\issue_challenge($contact,$ct,time()-3)['ticket'];
check(invoke_endpoint($data+['ytf_challenge'=>$ticket],$ct)->status===200,'legacy contact protected too');
$_SERVER['HTTP_ORIGIN']='https://evil.example';
check(request_challenge($token)->status===403,'cross-origin challenge rejected');
$_SERVER['HTTP_ORIGIN']='https://example.com';
check(request_challenge('invalid')->status===403,'invalid form token rejected at issuance');
$GLOBALS['transients']=[];
for($i=0;$i<20;$i++) { $r=request_challenge($token); if($r->status!==200) throw new Exception('issuance prematurely limited'); }
check(request_challenge($token)->status===429,'challenge issuance throttled');
