<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

require_once __DIR__.'/notification.php';
require_once __DIR__.'/conditions.php';
require_once __DIR__.'/uploads.php';

const FIELD_TYPES = ['text','email','tel','number','textarea','select','radio','checkbox','checkbox_group','date','time','url','file'];
const DISPLAY_TYPES = ['heading','description'];
const CHOICE_TYPES = ['select','radio','checkbox_group'];
const MAX_FIELDS = 20;
const MAX_DISPLAY_ITEMS = 10;
const MAX_CHOICES = 12;

/** Build a bounded schema from the actual YOOtheme field children. */
function field_schema(array $children,?string &$error=null): ?array {
    $fields = []; $rules=[]; $input_count=0; $display_count=0; $upload_count=0;
    foreach ($children as $child) {
        if (!is_object($child) || ($child->type ?? '') !== 'ytf_field') return null;
        $props = (array) ($child->props ?? []);
        if (($props['status'] ?? '') === 'disabled') continue;
        $type = $props['field_type'] ?? 'text';
        $display = in_array($type,DISPLAY_TYPES,true);
        if (!$display && !in_array($type,FIELD_TYPES,true)) return null;
        if ($display ? ++$display_count > MAX_DISPLAY_ITEMS : ++$input_count > MAX_FIELDS) return null;
        $label = text($props['label'] ?? '');
        if ($label==='') $label=site_locale_messages(['Field'])['Field'];
        $placeholder = text($props['placeholder'] ?? '');
        $help = text($props['help'] ?? '');
        $content = $type==='description' && is_string($props['static_text']??null) ? sanitize_textarea_field($props['static_text']) : '';
        if (strlen($label)>160 || strlen($placeholder)>160 || strlen($help)>320 || strlen($content)>4000) return null;
        $options = [];
        if (in_array($type,CHOICE_TYPES,true)) {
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
        $level = $props['heading_level'] ?? 'h3';
        $fields[] = [
            'id'=>$display?'s'.$display_count:'f'.$input_count, 'type'=>$type, 'label'=>$label,
            'required'=>!$display && !empty($props['required']), 'options'=>$options,
            'placeholder'=>$placeholder,'help'=>$help,'content'=>$content,
            'heading_level'=>in_array($level,['h2','h3','h4'],true)?$level:'h3',
            'choice_layout'=>($props['choice_layout']??'')==='inline'?'inline':'stacked',
            'width'=>in_array($width,['1-1','1-2','1-3','2-3','1-4','3-4'],true)?$width:'1-1',
            'rows'=>in_array($rows,['4','6','8','10'],true)?(int)$rows:6,
        ];
        if ($type==='file') {
            $upload=['upload_profile'=>$props['upload_profile']??'documents_images','upload_mb'=>(int)($props['upload_mb']??2)];
            if (++$upload_count>UPLOAD_MAX_FILES || !valid_upload_settings($upload) || !upload_available()) {
                $error=visitor_text('File upload: use at most three file fields, valid type and size limits, and a server with Fileinfo and a private writable temporary directory.');
                return null;
            }
            $fields[count($fields)-1]+=$upload;
        }
        if (!empty($props['condition_enabled'])) {
            $rules[count($fields)-1]=[
                'label'=>text($props['condition_field']??''),
                'operator'=>$props['condition_operator']??'matches',
                'value'=>text($props['condition_value']??''),
            ];
        }
    }
    // Resolve human-readable labels to field IDs; labels must be unique, and
    // sources must be earlier input fields, so cyclic dependencies are impossible.
    $labels = array_count_values(array_column(input_fields($fields),'label'));
    $sources=[]; $ids=[];
    foreach ($fields as $index=>&$field) {
        if (isset($rules[$index])) {
            $raw=$rules[$index];
            $rule=['source'=>$ids[$raw['label']]??'','operator'=>$raw['operator'],'value'=>$raw['value']];
            if (($labels[$raw['label']]??0)!==1 || !condition_valid($rule,$sources)) {
                $error=sprintf(visitor_text('Conditional visibility for “%s”: use an earlier dropdown, radio, checkbox or checkbox group with a unique label and a valid choice (Yes/No for checkbox).'),$field['label']);
                return null;
            }
            $field['condition']=$rule;
        }
        if (in_array($field['type'],FIELD_TYPES,true)) {
            $sources[$field['id']]=$field;
            $ids[$field['label']]=$field['id'];
        }
    }
    unset($field);
    return $fields;
}
function input_fields(array $fields): array {
    return array_values(array_filter($fields,static function($field){return in_array($field['type'],FIELD_TYPES,true);}));
}
function form_config(array $props,array $fields,?string &$error=null): ?array {
    $base = mail_config($props,$error);
    $fields=input_fields($fields);
    if (!$base || !$fields || count($fields)>MAX_FIELDS) return null;
    // Keep only submission-related configuration in the encrypted token.
    $signed = [];
    foreach ($fields as $field) $signed[] = array_intersect_key($field,array_flip(['id','type','label','required','options','condition','upload_profile','upload_mb']));
    $config = ['recipient'=>$base['recipient'],'prefix'=>$base['prefix'],'kind'=>'form','fields'=>$signed,'actions'=>$base['actions'],'notification_templates'=>true];
    if (!empty($config['actions']['confirmation']) && !has_required_email($signed)) {
        $error=visitor_text('Actions → Confirmation: add an unconditional Email field and mark it Required.');
        return null;
    }
    $raw = $props['notification_body']??'';
    $body = is_string($raw) && $raw!==''?sanitize_textarea_field($raw):'';
    if (strlen($body)>10000) { $error=visitor_text('Content → Email delivery: shorten the notification message (maximum 10,000 bytes).'); return null; }
    if ($body!=='') $config['notification_body']=$body;
    if (!valid_notification_template($config['prefix'],$signed,false,$error) ||
        !valid_notification_template($body,$signed,true,$error)) return null;
    return valid_form_token($config)?$config:null;
}
function valid_form_token(array $config): bool {
    if (($config['kind'] ?? '') !== 'form' || !isset($config['fields']) || !is_array($config['fields']) || !$config['fields'] || count($config['fields'])>MAX_FIELDS) return false;
    $sources=[]; $upload_count=0;
    foreach (array_values($config['fields']) as $index=>$field) {
        if (!is_array($field) || ($field['id']??'')!=='f'.($index+1) || !in_array($field['type']??'',FIELD_TYPES,true)
            || !is_string($field['label']??null) || strlen($field['label'])>160 || !is_bool($field['required']??null)
            || !is_array($field['options']??null) || count($field['options'])>MAX_CHOICES) return false;
        foreach ($field['options'] as $option) if (!is_string($option) || $option==='' || strlen($option)>120) return false;
        if (in_array($field['type'],CHOICE_TYPES,true) && (!$field['options'] || count(array_unique($field['options']))!==count($field['options']))) return false;
        if ($field['type']==='file' && (++$upload_count>UPLOAD_MAX_FILES || !valid_upload_settings($field))) return false;
        if (array_key_exists('condition',$field) && !condition_valid($field['condition'],$sources)) return false;
        $sources[$field['id']]=$field;
    }
    if (!empty($config['actions']['confirmation']) && !has_required_email($config['fields'])) return false;
    $template=$config['notification_body']??'';
    // Legacy tokens without the new body setting also used literal subjects.
    if (isset($config['notification_templates']) && $config['notification_templates']!==true) return false;
    if (!empty($config['notification_templates'])) {
        if (!is_string($template) || strlen($template)>10000 ||
            !valid_notification_template($config['prefix'],$config['fields'],false) ||
            !valid_notification_template($template,$config['fields'],true)) return false;
    } elseif (isset($config['notification_body'])) return false;
    return true;
}
function list_values(array $values): bool {
    return array_keys($values)===array_keys(array_values($values));
}
function validate_form(array $config,array $posted,array $uploads=[]): ?array {
    if (!valid_form_token($config)) return null;
    $allowed = array_column($config['fields'],'id');
    if (array_diff(array_keys($posted),$allowed) || array_diff(array_keys($uploads),$allowed)) return null;
    $body = []; $reply = ''; $values=[]; $answers=[];
    foreach ($config['fields'] as $f) {
        $type=$f['type'];
        $present=array_key_exists($f['id'],$posted);
        $has_upload=array_key_exists($f['id'],$uploads);
        if (isset($f['condition']) && !condition_matches($f['condition'],$answers)) {
            if ($present || $has_upload) return null; // Reject forged or stale hidden-field submissions.
            continue;
        }
        if ($type==='file') {
            if ($present || ($f['required'] && !$has_upload)) return null;
            $value=$has_upload?$uploads[$f['id']]['description']:'';
            $values[$f['id']]=$value;
            $body[]=$f['label'].":\n".$value;
            continue;
        }
        if ($has_upload) return null;
        if ($type==='checkbox_group') {
            $selected=$present?$posted[$f['id']]:[];
            if (!is_array($selected) || count($selected)>MAX_CHOICES || !list_values($selected) || ($f['required'] && !$selected)) return null;
            $seen=[];
            foreach ($selected as $choice) {
                if (!is_string($choice) || strlen($choice)>120 || !in_array($choice,$f['options'],true) || in_array($choice,$seen,true)) return null;
                $seen[]=$choice;
            }
            // Use the configured option order, not caller-supplied ordering.
            $answers[$f['id']]=array_values(array_intersect($f['options'],$seen));
            $value=implode("\n",$answers[$f['id']]);
            $values[$f['id']]=$value;
            $body[]=$f['label'].":\n".$value;
            continue;
        }
        $raw = $present?$posted[$f['id']]:'';
        if (!is_string($raw)) return null;
        $max = $type==='textarea'?20000:($type==='email'?254:($type==='url'?2048:400));
        if (strlen($raw)>$max) return null;
        $value = $type==='textarea'?sanitize_textarea_field($raw):($type==='url'?trim($raw):sanitize_text_field($raw));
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
                case 'time':
                    if ($raw!==$value || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$value)) return null;
                    break;
                case 'url':
                    if (preg_match('/[\x00-\x20\x7f]/',$value) || !filter_var($value,FILTER_VALIDATE_URL)) return null;
                    $scheme=strtolower((string)parse_url($value,PHP_URL_SCHEME));
                    if (!in_array($scheme,['http','https'],true)) return null;
                    break;
                case 'select':
                case 'radio':
                    if ($raw!==$value || !in_array($value,$f['options'],true)) return null;
                    break;
            }
        }
        if (in_array($type,CONDITION_TYPES,true)) $answers[$f['id']]=$value===''?[]:[$value];
        $values[$f['id']]=$value;
        $body[]=$f['label'].":\n".$value;
    }
    return ['body'=>implode("\n\n",$body),'reply'=>$reply,'values'=>$values];
}
function submit_form(): void {
    verify_submission_request();
    $token=post_string('token');
    $config=is_string($token)?read_token($token):null;
    if (!$config || !valid_form_token($config)) wp_send_json_error(['code'=>'token'],403);
    $website=post_string('website');
    $posted=$_POST['ytf_fields']??[];
    if ($website!=='' || !is_array($posted) || count($posted)>MAX_FIELDS) wp_send_json_error(['code'=>'invalid'],400);
    $types=array_column($config['fields'],'type','id');
    $values=[];
    foreach ($posted as $key=>$value) {
        if (!is_string($key) || !isset($types[$key]) || $types[$key]==='file') wp_send_json_error(['code'=>'invalid'],400);
        if ($types[$key]==='checkbox_group') {
            if (!is_array($value) || count($value)>MAX_CHOICES || !list_values($value)) wp_send_json_error(['code'=>'invalid'],400);
            $values[$key]=[];
            foreach ($value as $choice) {
                if (!is_string($choice) || strlen($choice)>240) wp_send_json_error(['code'=>'invalid'],400);
                $values[$key][]=wp_unslash($choice);
            }
        } else {
            if (!is_string($value)) wp_send_json_error(['code'=>'invalid'],400);
            $values[$key]=wp_unslash($value);
        }
    }
    enforce_spam_challenge($config,$token);
    $file_form=in_array('file',$types,true);
    if ($file_form) enforce_rate_limit(); // Rate-limit before expensive content inspection.
    $uploads=parse_uploads($config,$_FILES??[]);
    if ($uploads===null) wp_send_json_error(['code'=>'upload'],400);
    $data=validate_form($config,$values,$uploads);
    if (!$data) wp_send_json_error(['code'=>'invalid'],400);
    if (!$file_form) enforce_rate_limit();
    $subject=$config['prefix']; $mail_body=null;
    if (!empty($config['notification_templates'])) {
        $subject=notification_subject(expand_notification($subject,$config['fields'],$data['values'],$data['body']));
        if ($subject==='') $subject=site_locale_messages(['Website form submission'])['Website form submission'];
        if (!empty($config['notification_body'])) {
            $mail_body=expand_notification($config['notification_body'],$config['fields'],$data['values'],$data['body']);
            // Custom text must not accidentally omit any of the original submission.
            // If the administrator already inserted all_fields, do not add it again.
            if (strpos($config['notification_body'],'{{all_fields}}')===false) {
                $heading=site_locale_messages(['Original submission'])['Original submission'];
                $mail_body .= "\n\n--- ".$heading." ---\n".$data['body'];
            }
        }
    }
    if (!$uploads) finish_submission($config,$subject,$data['body'],$data['reply'],$mail_body);
    $staged=null;
    try { $staged=stage_uploads($uploads); } catch (\Throwable $e) {}
    if (!$staged) wp_send_json_error(['code'=>'upload'],500);
    register_shutdown_function(static function() use ($staged) { cleanup_uploads($staged['directory'],$staged['paths']); });
    try {
        $result=run_submission_actions($config,$subject,$data['body'],$data['reply'],$mail_body,$staged['paths']);
    } finally { cleanup_uploads($staged['directory'],$staged['paths']); }
    send_action_result($result);
}
