<?php
define('ABSPATH',__DIR__);
$GLOBALS['locale']='nl_NL';
$GLOBALS['translations']=['Forms'=>'Formulieren','Form Builder'=>'Formulierbouwer','Content'=>'Inhoud','Protection level'=>'Beveiligingsniveau','Standard — honeypot and rate limits'=>'Standaard','Add Field'=>'Veld toevoegen','Name'=>'Naam','Website contact form'=>'Contactformulier website','Send message'=>'Bericht verzenden','YT Forms – Mail test'=>'YT Forms – E-mailtest','Site key'=>'Sitesleutel','Secret key'=>'Geheime sleutel','YT Forms Submissions'=>'YT Forms-inzendingen','Sent'=>'Verzonden','Saved messages are accessible under Tools → YT Forms Submissions.'=>'Opgeslagen berichten zijn toegankelijk via Gereedschap → YT Forms-inzendingen.'];
function __($s,$domain){return $domain==='yt-forms' && $GLOBALS['locale']==='nl_NL'?($GLOBALS['translations'][$s]??$s):$s;}
function get_locale(){return 'nl_NL';}
function switch_to_locale($locale){if($GLOBALS['locale']===$locale)return false;$GLOBALS['previous']=$GLOBALS['locale'];$GLOBALS['locale']=$locale;return true;}
function restore_previous_locale(){$GLOBALS['locale']=$GLOBALS['previous'];}
function current_user_can($permission){return $permission==='manage_options';}
function get_option($key,$default=false){return $key==='ytf_turnstile_keys'?['site'=>'public_site_key_123','secret'=>'secret_must_not_appear_123']:'test@example.com';}
function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function esc_attr($s){return esc_html($s);}
function esc_url($s){return esc_html($s);}
function wp_nonce_field($s){}
function admin_url($s){return '/wp-admin/'.$s;}
function plugins_url($s,$file){return '/wp-content/plugins/yt-forms/'.$s;}
function submit_button($s){echo esc_html($s);}
function add_action(...$args){}
function sanitize_key($s){return $s;}
function check($ok,$label){if(!$ok)throw new Exception('FAIL '.$label);echo "PASS $label\n";}
require __DIR__.'/../yt-forms/includes/i18n.php';
require __DIR__.'/../yt-forms/includes/spam.php';
require __DIR__.'/../yt-forms/includes/diagnostics.php';
require __DIR__.'/../yt-forms/includes/storage.php';
$theme=getenv('YOOTHEME_PATH');
if($theme){
 require $theme.'/packages/utils/src/Event.php';require $theme.'/packages/utils/src/EventDispatcher.php';
 \YOOtheme\Event::on('builder.type','YTForms\\builder_locale_type');
}
$type=require __DIR__.'/../yt-forms/elements/form/element.php';
$translated=$theme?\YOOtheme\Event::emit('builder.type|filter',$type):YTForms\builder_locale_type($type);
check($translated['title']==='Formulierbouwer' && $translated['group']==='Formulieren','Dutch serialized builder type');
check($translated['fields']['spam_mode']['label']==='Beveiligingsniveau' && $translated['fields']['spam_mode']['options']['Standaard']==='standard','visible option localized, value unchanged');
check($translated['fieldset']['default']['fields'][0]['title']==='Inhoud','nested tab translated');
check($translated['fields']['fields']['button']==='Veld toevoegen' && $translated['fields']['fields']['title']==='label','content-items title binding unchanged');
check($translated['defaults']===$type['defaults'] && $translated['templates']===$type['templates'],'canonical defaults and templates unchanged');
$foreign=['name'=>'headline','title'=>'Forms'];check(YTForms\builder_locale_type($foreign)===$foreign,'unrelated theme type untouched');
$GLOBALS['locale']='en_US';
check(YTForms\builder_locale_type($type)===$type,'English fallback exact');
$GLOBALS['translations']+=['New field'=>'Nieuw veld','Option 1'=>'Optie 1','Option 2'=>'Optie 2'];
$field=require __DIR__.'/../yt-forms/elements/field/element.php';
$defaults=YTForms\builder_locale_type($field)['defaults'];
check($defaults['label']==='Nieuw veld' && $defaults['options']==="Optie 1\nOptie 2"
    && $field['defaults']['label']==='New field' && $GLOBALS['locale']==='en_US',
    'Add Field suggests the site language and preserves the server defaults and user locale');
$field['defaults']['label']='My label';
$field['defaults']['options']="A\nB";
check(YTForms\builder_locale_type($field)['defaults']===$field['defaults'],'Custom field defaults survive');
$dir=dirname(__DIR__).'/yt-forms/languages';
foreach (['fr_CA'=>'fr_FR','de_AT'=>'de_DE','es_MX'=>'es_ES','pt'=>'pt_PT','pt_BR'=>'pt_BR',
    'pt-BR'=>'pt_BR','nl_BE'=>'nl_NL','it_IT'=>'it_IT'] as $testLocale=>$expected) {
    check(YTForms\regional_catalog("$dir/yt-forms-$testLocale.mo",'yt-forms')==="$dir/yt-forms-$expected.mo",
        "Regional translation for $testLocale");
}
$file="$dir/yt-forms-fr_CA.mo";
$external=__DIR__.'/yt-forms-fr_CA.mo';
check(YTForms\regional_catalog($file,'other')===$file && YTForms\regional_catalog($external,'yt-forms')===$external,
    'Leave third-party domains and externally installed language packs alone');
$dict=YTForms\editor_locale_messages();
check($dict['ui']['Forms']==='Forms' && $dict['content']['Name']==='Naam' && $GLOBALS['locale']==='en_US','user interface and site-language preset dictionary separated; previous locale restored');
$GLOBALS['locale']='nl_NL';
ob_start();YTForms\diagnostics_page();$html=ob_get_clean();
check(strpos($html,'YT Forms – E-mailtest')!==false && strpos($html,'Sitesleutel')!==false,'admin pages localized');
check(strpos($html,'src="/wp-content/plugins/yt-forms/assets/brand.svg" alt="" aria-hidden="true"')!==false && is_file(__DIR__.'/../yt-forms/assets/brand.svg'),'settings page logo markup and bundled file');
check(strpos($html,'secret_must_not_appear_123')===false,'stored secret never rendered');
check(YTForms\storage_status_label('sent')==='Verzonden' && YTForms\storage_status_label('unknown')==='unknown','status display localized, raw unknown preserved');

check($translated['fields']['storage_enabled']['description']==='Opgeslagen berichten zijn toegankelijk via Gereedschap → YT Forms-inzendingen.','storage reminder visible and localized before enabling storage');
