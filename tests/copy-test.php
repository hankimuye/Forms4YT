<?php
require __DIR__.'/contact-test.php';
$GLOBALS['transients']=[]; $GLOBALS['mail_ok']=true; $GLOBALS['mail_history']=[];
$props=['mail_subject'=>'Enquiry from {{Name}}','notification_body'=>'A new message.',
    'confirmation_enabled'=>true,'confirmation_subject'=>'Thank you','confirmation_body'=>'We received your message.','confirmation_copy'=>true];
$cfg=YTForms\form_config($props,$schema);
check($cfg!==null && $cfg['actions']['confirmation_copy']===true,'confirmation copy enabled in signed configuration');
check(YTForms\read_token(YTForms\make_token($cfg))!==null,'confirmation copy token validates');
$input['f5']="Original message\nSecond line";
$original=YTForms\validate_form($cfg,$input)['body'];
check(invoke_form($input,YTForms\make_token($cfg))->status===200,'both emails sent');
[$owner,$visitor]=$GLOBALS['mail_history'];
check($owner[0]==='admin@example.com' && $owner[2]==="A new message.\n\n--- Original submission ---\n".$original,'custom owner message includes complete submission');
check($visitor[0]==='visitor@example.com' && strpos($visitor[2],"We received your message.\n\n--- Copy of your submission ---\n".$original)===0,'visitor confirmation includes complete submission');
$GLOBALS['transients']=[]; $GLOBALS['mail_history']=[];
$cfg=YTForms\form_config(array_replace($props,['notification_body'=>'Received: {{all_fields}}','confirmation_copy'=>false]),$schema);
check(invoke_form($input,YTForms\make_token($cfg))->status===200,'copy disabled submission succeeds');
[$owner,$visitor]=$GLOBALS['mail_history'];
check($owner[2]==='Received: '.$original && substr_count($owner[2],$original)===1,'all_fields does not duplicate original');
check($visitor[2]==='We received your message.','confirmation remains fixed when copy disabled');
$GLOBALS['transients']=[]; $GLOBALS['mail_history']=[];
$cfg=YTForms\form_config(array_replace($props,['notification_body'=>'','confirmation_enabled'=>false]),$schema);
check(invoke_form($input,YTForms\make_token($cfg))->status===200 && count($GLOBALS['mail_history'])===1 && $GLOBALS['mail'][2]===$original,'default notification stays complete; no confirmation when disabled');
$old=YTForms\form_config($props,$schema); unset($old['actions']['confirmation_copy']);
check(YTForms\read_token(YTForms\make_token($old))!==null,'legacy tokens without copy flag still supported');
$old['actions']['confirmation_copy']='yes';
check(YTForms\read_token(YTForms\make_token($old))===null,'nonboolean copy flag rejected');
$GLOBALS['transients']=[]; $GLOBALS['mail_history']=[];
$legacy=YTForms\mail_config(array_replace($props,['show_subject'=>true,'name_required'=>true,'show_consent'=>true]));
check(invoke_endpoint($data,YTForms\make_token($legacy))->status===200,'legacy contact accepts copy');
check(count($GLOBALS['mail_history'])===2 && strpos($GLOBALS['mail_history'][1][2],$data['message'])!==false,'legacy contact confirmation includes original message');

function __($s,$domain) { return $domain==='yt-forms' && ($GLOBALS['test_locale']??'en_US')==='nl_NL' ? (['Original submission'=>'Oorspronkelijke inzending','Website contact form'=>'Contactformulier website','Website form submission'=>'Websiteformulierinzending','Website form'=>'Websiteformulier','Field'=>'Veld'][$s]??$s) : $s; }
function get_locale(){return $GLOBALS['test_site_locale']??'en_US';}
function switch_to_locale($locale){if (($GLOBALS['test_locale']??'en_US')===$locale) return false;$GLOBALS['test_previous']=$GLOBALS['test_locale']??'en_US';$GLOBALS['test_locale']=$locale;return true;}
function restore_previous_locale(){$GLOBALS['test_locale']=$GLOBALS['test_previous'];}
$GLOBALS['transients']=[]; $GLOBALS['mail_history']=[]; $GLOBALS['test_locale']='en_US'; $GLOBALS['test_site_locale']='nl_NL';
$cfg=YTForms\form_config($props,$schema);
check(invoke_form($input,YTForms\make_token($cfg))->status===200,'site locale submission succeeds');
check(strpos($GLOBALS['mail_history'][0][2],"--- Oorspronkelijke inzending ---\n".$original)!==false && $GLOBALS['test_locale']==='en_US','generated heading follows site locale, original data and active locale preserved');
check(YTForms\mail_config([])['prefix']==='Contactformulier website','generated contact subject follows site locale');
check(YTForms\mail_config(['mail_subject'=>'My subject'])['prefix']==='My subject','saved custom subject unchanged');
