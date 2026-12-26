<?php
// The newsletter variant has a distinct type and endpoint. A plain contact form cannot opt anyone in.
$element = require __DIR__ . '/../form/element.php';
$element['name']='ytf_subscription';
$element['title']='Newsletter Subscription';
$element['templates']['render']=__DIR__.'/templates/template.php';
$element['defaults']=['newsletter_key'=>'','newsletter_choice'=>'','newsletter_mode'=>'subscribe','newsletter_target'=>'',
    'newsletter_email'=>'f1','newsletter_consent'=>'f2','button_label'=>'Subscribe']+$element['defaults'];
$options=function_exists('YTForms\\newsletter_options') ? \YTForms\newsletter_options() : [];
$positions=[];
for ($position=1;$position<=20;++$position) {
    $positions['#'.$position.' (f'.$position.')']='f'.$position;
}
$element['fields']=[
    'newsletter_key'=>['type'=>'text','show'=>'false'],
    'newsletter_choice'=>['type'=>'text','show'=>'false'],
    'newsletter_mode'=>['label'=>'Form purpose','type'=>'select',
        'options'=>['Newsletter subscription only'=>'subscribe','Contact with optional subscription'=>'mixed'],
        'description'=>'Subscription only creates a request in YT News. Contact mode also sends the message and makes newsletter signup optional.'],
    'newsletter_target'=>['label'=>'YT News mailing list','type'=>'select',
        'options'=>['Choose a mailing list'=>'']+$options,
        'description'=>$options
            ? 'Choose a mailing list and save this published page to connect the form.'
            : 'Ask an administrator to activate YT News and publish a consent notice for an active list.'],
    'newsletter_email'=>['label'=>'Email address field','type'=>'select','options'=>$positions,
        'description'=>'Choose a required email field without conditions. Count input fields from the top, skipping headings and descriptions.'],
    'newsletter_consent'=>['label'=>'Newsletter consent checkbox','type'=>'select','options'=>$positions,
        'description'=>'Use a separate checkbox without conditions. Make it required for subscriptions and optional for contact forms.'],
]+$element['fields'];
$tabs=&$element['fieldset']['default']['fields'];
$tabs[0]['fields']=[
    ['label'=>'Subscribe','type'=>'group','fields'=>['newsletter_mode','newsletter_target']],
    'fields',
    ['label'=>'Field mapping','type'=>'group','fields'=>['newsletter_email','newsletter_consent']],
    'button_label',
    ['label'=>'Email delivery','type'=>'group','divider'=>true,'show'=>"newsletter_mode=='mixed'",
        'fields'=>['recipient','mail_subject','notification_body','success_message']],
];
foreach ($tabs[2]['fields'] as &$action) {
    if (!in_array('spam_mode',$action['fields'],true)) {
        $action['show']="newsletter_mode=='mixed'";
    }
}
unset($action,$tabs);
$element['fields']['confirmation_enabled']['text']='Send a contact receipt to the visitor. YT News handles newsletter confirmation separately.';
return $element;
