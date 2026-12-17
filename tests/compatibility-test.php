<?php
define('ABSPATH',__DIR__);
$themeName='YOOtheme';$themeVersion='5.0.58';$themeExists=true;
function get_template(){return 'yootheme';}
function wp_get_theme($name){return new class {
    function exists(){return $GLOBALS['themeExists'];}
    function get($key){return $key==='Name'?$GLOBALS['themeName']:$GLOBALS['themeVersion'];}
};}
function add_action(...$args){}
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
