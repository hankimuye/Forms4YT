<?php
define('ABSPATH',__DIR__);
$themeName='YOOtheme';$themeVersion='5.0.58';$themeExists=true;
function get_template(){return 'yootheme';}
function wp_get_theme($name){return new class {
    function exists(){return $GLOBALS['themeExists'];}
    function get($key){return $key==='Name'?$GLOBALS['themeName']:$GLOBALS['themeVersion'];}
};}
function add_action(...$args){}
function plugin_basename($file){return 'yt-forms/yt-forms.php';}
function add_filter($hook,$callback){$GLOBALS['filters'][$hook]=$callback;}
function current_user_can($permission){return $permission==='manage_options' && $GLOBALS['can_manage'];}
function admin_url($path){return 'https://example.test/wp-admin/'.$path;}
function esc_url($value){return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
function esc_html($value){return htmlspecialchars($value,ENT_QUOTES,'UTF-8');}
function __($value,$domain){return $GLOBALS['translations'][$value]??$value;}
require __DIR__.'/../yt-forms/yt-forms.php';
foreach (['5.0.58'=>true,'5.0.59'=>true,'5.0.57'=>false,'5.0.60'=>true,'5.1.0'=>true,'6.0.0'=>true,'5.0.58-beta.1'=>false] as $version=>$expected) {
    $themeVersion=$version;
    if (YTForms\supports_theme()!==$expected) throw new Exception('Compatibility mismatch '.$version);
    echo "PASS compatibility gate $version\n";
}
$themeVersion='5.0.59';$themeName='Other';
if (YTForms\supports_theme()) throw new Exception('Other theme accepted');
$themeName='YOOtheme';$themeExists=false;
if (YTForms\supports_theme()) throw new Exception('Missing theme accepted');
echo "PASS unrelated and missing themes rejected\n";

$callback=$GLOBALS['filters']['plugin_action_links_yt-forms/yt-forms.php']??null;
if ($callback!=='YTForms\\plugin_action_links') throw new Exception('Plugin links not registered');
$original=['deactivate'=>'Deactivate'];
$GLOBALS['can_manage']=true;
$links=$callback($original);
if (array_keys($links)!==['ytf_settings','ytf_submissions','deactivate']
    || $links['ytf_settings']!=='<a href="https://example.test/wp-admin/tools.php?page=yt-forms">Settings</a>'
    || $links['ytf_submissions']!=='<a href="https://example.test/wp-admin/tools.php?page=ytf-submissions">Submissions</a>'
    || $links['deactivate']!==$original['deactivate']) throw new Exception('Plugin links incorrect');
echo "PASS native plugin action links, destinations, order and preservation\n";
$GLOBALS['translations']=['Settings'=>'Instellingen','Submissions'=>'Inzendingen'];
$links=$callback($original);
if (strpos($links['ytf_settings'],'Instellingen')===false || strpos($links['ytf_submissions'],'Inzendingen')===false) throw new Exception('Plugin links not localized');
echo "PASS native plugin action link localization\n";
$GLOBALS['can_manage']=false;
if ($callback($original)!==$original) throw new Exception('Links shown without manage_options');
echo "PASS plugin action links respect capability\n";
