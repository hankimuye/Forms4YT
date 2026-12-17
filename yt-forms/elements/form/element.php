<?php
// Share the contact form's existing visual and delivery settings.
$base = require __DIR__ . '/../contact/element.php';
$base['name'] = 'ytf_form';
$base['title'] = 'Form Builder';
$base['container'] = true;
$base['templates'] = ['render' => __DIR__.'/templates/template.php', 'content' => __DIR__.'/templates/content.php'];
foreach (['name_label','name_required','email_label','show_subject','subject_label','message_label','show_consent','consent_text','layout','message_rows'] as $name) {
    unset($base['defaults'][$name],$base['fields'][$name]);
}
$base['defaults']['mail_subject'] = 'Website form submission';
$base['defaults']['grid_gap'] = 'small';
$base['fields']['grid_gap'] = ['label'=>'Field spacing','type'=>'select','options'=>['Small'=>'small','Medium'=>'medium','Default'=>'default','Large'=>'large']];
$base['fields']['fields'] = [
    'label' => 'Fields', 'type' => 'content-items', 'button' => 'Add Field', 'title' => 'label', 'item' => 'ytf_field',
];
$base['fields']['mail_subject']['label'] = 'Email subject';
$base['fields']['mail_subject']['description'] = 'Include field values using exact labels, e.g. {{First name}}.';
$base['defaults']['notification_body'] = '';
$base['fields']['notification_body'] = ['label'=>'Notification message','type'=>'textarea','description'=>'Optional introduction or custom message. Use {{Field label}} (exact, unique label) or {{all_fields}} to position the full submission. Otherwise the full submission is appended automatically. Plain text, sent only to the configured recipient.'];
$base['fieldset']['default']['fields'][0]['fields'] = [
    'fields',
    ['label'=>'Email delivery','type'=>'group','divider'=>true,'fields'=>['recipient','mail_subject','notification_body']],
    ['label'=>'Messages','type'=>'group','fields'=>['button_label','success_message','error_message']],
];
$base['fieldset']['default']['fields'][1]['fields'] = array_values(array_diff($base['fieldset']['default']['fields'][1]['fields'], ['layout','message_rows']));
array_unshift($base['fieldset']['default']['fields'][1]['fields'], 'grid_gap');
return $base;
