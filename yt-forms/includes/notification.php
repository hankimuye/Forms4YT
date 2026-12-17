<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

function has_required_email(array $fields): bool {
    foreach ($fields as $field) if ($field['type']==='email' && $field['required'] && !isset($field['condition'])) return true;
    return false;
}
function valid_notification_template(string $template,array $fields,bool $body,?string &$error=null): bool {
    $labels = array_count_values(array_column($fields,'label'));
    preg_match_all('/\{\{([^{}\r\n]+)\}\}/u',$template,$matches);
    $left = preg_replace('/\{\{([^{}\r\n]+)\}\}/u','',$template);
    if ($left===null || strpos($left,'{{')!==false || strpos($left,'}}')!==false || count($matches[1])>20) {
        $error=visitor_text('Content → Email delivery: use complete {{Field label}} placeholders, at most 20 per template.');
        return false;
    }
    $all=0;
    foreach ($matches[1] as $label) {
        if ($label==='all_fields') {
            if ($body && ++$all===1) continue;
            $error=visitor_text('Content → Email delivery: {{all_fields}} is allowed once in the notification message only.');
            return false;
        }
        if (($labels[$label]??0)!==1) {
            $error=sprintf(visitor_text('Content → Email delivery: placeholder {{%s}} must match exactly one input field label.'),$label);
            return false;
        }
    }
    return true;
}
function expand_notification(string $template,array $fields,array $values,string $all): string {
    $labels=[];
    foreach ($fields as $field) $labels[$field['label']]=$values[$field['id']]??'';
    // A single replacement pass prevents submitted text from being interpreted as a template.
    return preg_replace_callback('/\{\{([^{}\r\n]+)\}\}/u',static function($match) use ($labels,$all) {
        return $match[1]==='all_fields'?$all:($labels[$match[1]]??'');
    },$template) ?? '';
}
function notification_subject(string $value): string {
    $value=sanitize_text_field(str_replace(["\r","\n"],' ',$value));
    if (strlen($value)<=400) return $value;
    $value=substr($value,0,400);
    // Avoid cutting a multibyte character.
    for ($i=0;$i<4 && !preg_match('//u',$value);$i++) $value=substr($value,0,-1);
    return preg_match('//u',$value)?trim($value):'';
}
