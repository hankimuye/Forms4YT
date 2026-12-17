<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

const FIELD_TYPES = ['text','email','tel','number','textarea','select','radio','checkbox','date'];
const MAX_FIELDS = 20;
const MAX_CHOICES = 12;

/** Build a bounded schema from the actual YOOtheme field children. */
function field_schema(array $children): ?array {
    $fields = [];
    foreach ($children as $child) {
        if (!is_object($child) || ($child->type ?? '') !== 'ytf_field') return null;
        $props = (array) ($child->props ?? []);
        if (($props['status'] ?? '') === 'disabled') continue;
        $type = $props['field_type'] ?? 'text';
        $label = text($props['label'] ?? '', 'Field');
        $placeholder = text($props['placeholder'] ?? '');
        $help = text($props['help'] ?? '');
        if (!in_array($type, FIELD_TYPES, true) || strlen($label)>160 || strlen($placeholder)>160 || strlen($help)>320 || count($fields)>=MAX_FIELDS) return null;
        $options = [];
        if (in_array($type,['select','radio'],true)) {
            if (!is_string($props['options'] ?? null)) return null;
            foreach (preg_split('/\r\n|\n|\r/', $props['options']) as $line) {
                $choice = text($line);
                if ($choice === '') continue;
                if (strlen($choice)>120 || count($options)>=MAX_CHOICES || in_array($choice,$options,true)) return null;
                $options[] = $choice;
            }
            if (!$options) return null;
        }
        $width = $props['field_width'] ?? '1-1';
        $rows = (string) ($props['rows'] ?? '6');
        $fields[] = [
            'id'=>'f'.(count($fields)+1), 'type'=>$type, 'label'=>$label,
            'required'=>!empty($props['required']), 'options'=>$options,
            'placeholder'=>$placeholder,'help'=>$help,
            'width'=>in_array($width,['1-1','1-2','1-3'],true)?$width:'1-1',
            'rows'=>in_array($rows,['4','6','8','10'],true)?(int)$rows:6,
        ];
    }
    return $fields;
}
function form_config(array $props,array $fields): ?array {
    $base = mail_config($props);
    if (!$base || !$fields || count($fields)>MAX_FIELDS) return null;
    // Keep only submission-related configuration in the encrypted token.
    $signed = [];
    foreach ($fields as $field) $signed[] = array_intersect_key($field,array_flip(['id','type','label','required','options']));
    return ['recipient'=>$base['recipient'],'prefix'=>$base['prefix'],'kind'=>'form','fields'=>$signed];
}
function valid_form_token(array $config): bool {
    if (($config['kind'] ?? '') !== 'form' || !isset($config['fields']) || !is_array($config['fields']) || !$config['fields'] || count($config['fields'])>MAX_FIELDS) return false;
    foreach (array_values($config['fields']) as $index=>$field) {
        if (!is_array($field) || ($field['id']??'')!=='f'.($index+1) || !in_array($field['type']??'',FIELD_TYPES,true)
            || !is_string($field['label']??null) || strlen($field['label'])>160 || !is_bool($field['required']??null)
            || !is_array($field['options']??null) || count($field['options'])>MAX_CHOICES) return false;
        foreach ($field['options'] as $option) if (!is_string($option) || $option==='' || strlen($option)>120) return false;
        if (in_array($field['type'],['select','radio'],true) && !$field['options']) return false;
    }
    return true;
}
function validate_form(array $config,array $posted): ?array {
    if (!valid_form_token($config)) return null;
    $allowed = array_column($config['fields'],'id');
    if (array_diff(array_keys($posted),$allowed)) return null;
    $body = []; $reply = '';
    foreach ($config['fields'] as $f) {
        $raw = $posted[$f['id']] ?? '';
        if (!is_string($raw)) return null;
        $max = $f['type']==='textarea'?20000:($f['type']==='email'?254:400);
        if (strlen($raw)>$max) return null;
        $type = $f['type'];
        $value = $type==='textarea'?sanitize_textarea_field($raw):sanitize_text_field($raw);
        if ($type==='checkbox') {
            if (!in_array($raw,['','1'],true) || ($f['required'] && $raw!=='1')) return null;
            $value = $raw==='1'?'Yes':'No';
        } elseif ($value==='') {
            if ($f['required']) return null;
        } else {
            switch ($type) {
                case 'email':
                    if (preg_match('/[\r\n]/',$raw) || !is_email(trim($raw))) return null;
                    $value=trim($raw);
                    if ($reply==='') $reply=$value;
                    break;
                case 'number':
                    if (!is_numeric($value) || !is_finite((float)$value)) return null;
                    break;
                case 'date':
                    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$value,$m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1])) return null;
                    break;
                case 'select':
                case 'radio':
                    if ($raw!==$value || !in_array($value,$f['options'],true)) return null;
                    break;
            }
        }
        $body[]=$f['label'].":\n".$value;
    }
    return ['body'=>implode("\n\n",$body),'reply'=>$reply];
}
function submit_form(): void {
    verify_submission_request();
    $token=post_string('token');
    $config=is_string($token)?read_token($token):null;
    if (!$config || !valid_form_token($config)) wp_send_json_error(['code'=>'token'],403);
    $website=post_string('website');
    $posted=$_POST['ytf_fields']??[];
    if ($website!=='' || !is_array($posted) || count($posted)>MAX_FIELDS) wp_send_json_error(['code'=>'invalid'],400);
    $values=[];
    foreach ($posted as $key=>$value) {
        if (!is_string($key) || !is_string($value)) wp_send_json_error(['code'=>'invalid'],400);
        $values[$key]=wp_unslash($value);
    }
    $data=validate_form($config,$values);
    if (!$data) wp_send_json_error(['code'=>'invalid'],400);
    enforce_rate_limit();
    deliver_mail($config['recipient'],$config['prefix'],$data['body'],$data['reply']);
}
