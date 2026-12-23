<?php
$theme = getenv('YOOTHEME_PATH');
if (!$theme || !is_file($theme.'/packages/builder/src/Builder.php')) { fwrite(STDERR, "Set YOOTHEME_PATH to the extracted YOOtheme Pro 5.0.58 or 5.0.59 installation.\n"); exit(2); }
require $theme.'/packages/builder/src/Builder.php';
require $theme.'/packages/builder/src/Builder/ElementType.php';
$builder=new \YOOtheme\Builder(static function($file){return ['file'=>$file]+require $file;}, static function(){});
$module=require __DIR__.'/../yt-forms/module.php';
$module['extend'][\YOOtheme\Builder::class]($builder);
$type=$builder->getType('ytf_contact');
if (!$type || $type->name!=='ytf_contact' || !$type->element || $type->defaults['name_label']!=='Name' || !is_file($type->templates['render'])) throw new Exception('Builder registration failure');
foreach ($type->fieldset['default']['fields'] as $tab) {
 foreach ($tab['fields'] as $item) {
   foreach (is_array($item)?$item['fields']:[$item] as $field) if (!array_key_exists($field,$type->fields)) throw new Exception('Missing field '.$field);
 }
}
echo "PASS actual YOOtheme Builder registration, type, defaults, templates, fieldset references\n";
$form=$builder->getType('ytf_form'); $field=$builder->getType('ytf_field');
if (!$form->element || !$form->container || $form->fields['fields']['item']!=='ytf_field' || $field->element || !is_file($form->templates['render'])) throw new Exception('Form/field configuration failed');
foreach ($form->fieldset['default']['fields'] as $tab) {
 foreach ($tab['fields'] as $item) {
   foreach (is_array($item)?$item['fields']:[$item] as $name) if (!array_key_exists($name,$form->fields)) throw new Exception('Missing form field '.$name);
 }
}
foreach ($field->fieldset['default']['fields'] as $item) foreach (is_array($item)?$item['fields']:[$item] as $name) if (!array_key_exists($name,$field->fields)) throw new Exception('Missing field property '.$name);
echo "PASS native container and field definition, content-items references\n";

foreach ([$type,$form] as $entry) {
 if (($entry->fields['button_icon']['type']??'')!=='icon' || ($entry->defaults['button_icon']??null)!=='' || ($entry->fields['button_icon_align']['enable']??'')!=='button_icon' || !in_array('button_icon',$entry->fieldset['default']['fields'][1]['fields'],true)) throw new Exception('Submit icon builder contract missing');
}
echo "PASS native icon fields for both form types with empty defaults\n";

foreach (['contact'=>$type,'form'=>$form] as $element=>$entry) {
 foreach (['icon'=>'form-logo.svg','iconSmall'=>'form-logo-small.svg'] as $name=>$file) {
  if ($entry->$name!=='${url:images/'.$file.'}' || !is_file(__DIR__.'/../yt-forms/elements/'.$element.'/images/'.$file)) throw new Exception('Missing builder logo '.$element.' '.$name);
 }
}
echo "PASS both form builder icon references resolve to bundled branding assets\n";

$newsletter=$builder->getType('ytf_subscription');
if (!$newsletter || !$newsletter->element || !$newsletter->container || $newsletter->fields['fields']['item']!=='ytf_field'
    || $newsletter->defaults['newsletter_target']!=='' || $newsletter->defaults['newsletter_mode']!=='subscribe'
    || !is_file($newsletter->templates['render']) || $newsletter->templates['render']===$form->templates['render']) {
    throw new Exception('Newsletter variant missing or indistinguishable from contact delivery');
}
foreach ($newsletter->fieldset['default']['fields'] as $tab) {
    foreach ($tab['fields'] as $item) {
        foreach (is_array($item)?$item['fields']:[$item] as $name) {
            if (!array_key_exists($name,$newsletter->fields)) throw new Exception('Missing newsletter field '.$name);
        }
    }
}
echo "PASS actual YOOtheme subscription element, child controls and isolated template\n";
require_once $theme.'/packages/builder-wordpress/src/PostHelper.php';
$layout=json_encode(['type'=>'layout','children'=>[['type'=>'ytf_subscription','props'=>['newsletter_key'=>str_repeat('a',32)]]]]);
$stored="<p>Preview</p>\n<!--more-->\n<!-- ".$layout." -->";
if (\YOOtheme\Builder\Wordpress\PostHelper::matchContent($stored)!==$layout) throw new Exception('Saved layout mismatch');
echo "PASS YOOtheme WordPress recognizes the newsletter layout in the stored page\n";
