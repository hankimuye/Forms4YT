<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

// WordPress checks installed language packs before the plugin's own directory.
// Fall back only when a regional translation is missing from this bundle.
function regional_catalog(string $file, string $domain): string {
    if ($domain!=='yt-forms' || !preg_match('/\Ayt-forms-([a-zA-Z_-]+)\.mo\z/',basename($file),$match)
        || is_file($file) || is_file(substr($file,0,-3).'.l10n.php')) return $file;
    $dir=realpath(__DIR__.'/../languages');
    if ($dir===false || realpath(dirname($file))!==$dir) return $file;
    $parts=explode('_',strtolower(str_replace('-','_',$match[1])));
    $locales=['de'=>'de_DE','es'=>'es_ES','fr'=>'fr_FR','nl'=>'nl_NL','pt'=>'pt_PT'];
    $locale=$locales[$parts[0]]??'';
    if ($parts[0]==='pt' && ($parts[1]??'')==='br') $locale='pt_BR';
    if ($locale==='') return $file;
    $fallback=dirname($file).'/yt-forms-'.$locale.'.mo';
    return is_file($fallback)?$fallback:$file;
}

// WordPress gettext for visitor-facing plugin UI. Saved form content is untouched.
function visitor_text(string $source): string {
    return function_exists('__') ? __( $source, 'yt-forms' ) : $source;
}
function visitor_messages(): array {
    $messages=[
        'Your contact message was sent.' => visitor_text('Your contact message was sent.'),
        'Your contact message was received, but a follow-up action failed. Please do not resend it.' => visitor_text('Your contact message was received, but a follow-up action failed. Please do not resend it.'),
        'Your contact message could not be sent.' => visitor_text('Your contact message could not be sent.'),
        'If your newsletter request is eligible, you will need to confirm it by email.' => visitor_text('If your newsletter request is eligible, you will need to confirm it by email.'),
        'Newsletter signup is unavailable. Please reload the page or contact the site owner.' => visitor_text('Newsletter signup is unavailable. Please reload the page or contact the site owner.'),
        'We could not verify your newsletter request. Please contact the site owner before trying again.' => visitor_text('We could not verify your newsletter request. Please contact the site owner before trying again.'),
        'This form has changed or expired. Please reload the page.' => visitor_text('This form has changed or expired. Please reload the page.'),
        'We could not verify the submission. Please contact the site owner before trying again.' => visitor_text('We could not verify the submission. Please contact the site owner before trying again.'),
        'Verification complete.' => visitor_text('Verification complete.'),
        'Refreshing spam protection…' => visitor_text('Refreshing spam protection…'),
        'Verification timed out. Please try again.' => visitor_text('Verification timed out. Please try again.'),
        'Verification unavailable. Please try again.' => visitor_text('Verification unavailable. Please try again.'),
        'Could not load Cloudflare Turnstile. Please try again.' => visitor_text('Could not load Cloudflare Turnstile. Please try again.'),
        'Security question — focus the form to load' => visitor_text('Security question — focus the form to load'),
        'Loading security question…' => visitor_text('Loading security question…'),
        'Security question unavailable — focus the form to retry' => visitor_text('Security question unavailable — focus the form to retry'),
        'Select at least one option: ' => visitor_text('Select at least one option: '),
        'required field' => visitor_text('required field'),
        'File is empty or too large. Check the per-file limit and 5 MB total limit.' => visitor_text('File is empty or too large. Check the per-file limit and 5 MB total limit.'),
        'Sending…' => visitor_text('Sending…'),
        'Could not load spam protection. Please try again.' => visitor_text('Could not load spam protection. Please try again.'),
        'Please answer the new security question and submit again.' => visitor_text('Please answer the new security question and submit again.'),
        'Verifying…' => visitor_text('Verifying…'),
        'Please complete the spam verification, then try again.' => visitor_text('Please complete the spam verification, then try again.'),
        'Complete the verification before sending.' => visitor_text('Complete the verification before sending.'),
        'Your submission was received, but a follow-up action could not be completed. Please do not submit it again.' => visitor_text('Your submission was received, but a follow-up action could not be completed. Please do not submit it again.'),
        'Spam verification failed or expired. Please complete a new verification.' => visitor_text('Spam verification failed or expired. Please complete a new verification.'),
        'Spam verification is temporarily unavailable. Please try again later.' => visitor_text('Spam verification is temporarily unavailable. Please try again later.'),
        'Incorrect security answer. Please answer the new question and try again.' => visitor_text('Incorrect security answer. Please answer the new question and try again.'),
        'Verification expired or was too fast. Please try again.' => visitor_text('Verification expired or was too fast. Please try again.'),
        'Verification is temporarily unavailable. Please try again later.' => visitor_text('Verification is temporarily unavailable. Please try again later.'),
        'An attachment could not be accepted. Check its type, size and the server upload limit.' => visitor_text('An attachment could not be accepted. Check its type, size and the server upload limit.'),
        'Please check the required fields and try again.' => visitor_text('Please check the required fields and try again.'),
        'Too many messages. Please wait before trying again.' => visitor_text('Too many messages. Please wait before trying again.'),
        'What is {a} + {b}?' => visitor_text('What is {a} + {b}?'),
    ];
    // Keep default English form HTML compact.
    return array_filter($messages,static function($translated,$source){return $translated!==$source;},ARRAY_FILTER_USE_BOTH);
}
function visitor_messages_attribute(): string {
    return esc_attr((string)wp_json_encode((object)visitor_messages(),JSON_UNESCAPED_UNICODE));
}

// Translate the serialized builder copy only, never the server defaults,
// persisted field labels, condition operands, placeholder identifiers or values.
function builder_locale_fields(array $fields): array {
    foreach ($fields as $key=>$field) {
        if (!is_array($field)) continue;
        foreach (['label','description','text','button'] as $name) {
            if (isset($field[$name]) && is_string($field[$name])) $field[$name]=visitor_text($field[$name]);
        }
        // content-items.title is a property name (label), not display text.
        if (isset($field['title']) && is_string($field['title']) && ($field['type']??'')!=='content-items') $field['title']=visitor_text($field['title']);
        if (isset($field['options']) && is_array($field['options'])) {
            $options=[];
            foreach ($field['options'] as $label=>$value) $options[is_string($label)?visitor_text($label):$label]=$value;
            // Do not lose options if a translator accidentally supplies duplicate labels.
            if (count($options)===count($field['options'])) $field['options']=$options;
        }
        if (isset($field['fields']) && is_array($field['fields'])) $field['fields']=builder_locale_fields($field['fields']);
        $fields[$key]=$field;
    }
    return $fields;
}
function builder_locale_type(array $type): array {
    if (!in_array($type['name']??'', ['ytf_contact','ytf_form','ytf_field','ytf_subscription'],true)) return $type;
    if (isset($type['title'])) $type['title']=visitor_text($type['title']);
    if (isset($type['group'])) $type['group']=visitor_text($type['group']);
    if (isset($type['fields'])) $type['fields']=builder_locale_fields($type['fields']);
    if (isset($type['fieldset'])) $type['fieldset']=builder_locale_fields($type['fieldset']);
    // Add Field uses the serialized type directly. Existing child nodes keep their saved props.
    if ($type['name']==='ytf_field' && isset($type['defaults'])) {
        $text=site_locale_messages(['New field','Option 1','Option 2']);
        if (($type['defaults']['label']??null)==='New field') $type['defaults']['label']=$text['New field'];
        if (($type['defaults']['options']??null)==="Option 1\nOption 2") {
            $type['defaults']['options']=$text['Option 1']."\n".$text['Option 2'];
        }
    }
    return $type;
}
function site_locale_messages(array $keys): array {
    $switched=function_exists('switch_to_locale') && function_exists('get_locale') && switch_to_locale(get_locale());
    try { $result=[]; foreach ($keys as $key) $result[$key]=visitor_text($key); return $result; }
    finally { if ($switched) restore_previous_locale(); }
}
function editor_locale_messages(): array {
    $ui=['Forms','Blank Form','Contact Form','Start with an empty form and add your own fields.',
        'Start with name, email, subject and message. Edit or reorder any field.',
        'Newsletter Subscription','Collect newsletter requests for one YT News list. Each visitor must confirm by email.',
        'Contact + Newsletter','Send a contact message and offer a separate, optional newsletter signup.',
        'For contact forms, review the recipient and consent settings under Settings → Newsletter forms after publishing.',
        'Newsletter form connected.',
        'The page was saved, but the newsletter form could not be connected. Check the list and review the form in Settings → Newsletter forms.',
        'This newsletter form is duplicated. Add a new form and choose its list.',
        'Save the published page to connect this newsletter form.',
        'To reconnect, choose the empty option, then select the mailing list again and save the page.',
        'Form Builder is unavailable. Check the YT Forms plugin and reload the builder.'];
    $content=['Name','Email address','Subject','Message','Website contact form','Website form submission',
        'Subscribe','I would like to receive this newsletter.',
        'I agree to the processing of my information to respond to my message.',
        'Send message','Thank you. Your message has been sent.','Your message could not be sent. Please try again later.',
        'Thank you for your message','We have received your message and will respond as soon as possible.'];
    $map=static function(array $keys): array { $result=[]; foreach ($keys as $key) $result[$key]=visitor_text($key); return $result; };
    $ui_map=$map($ui);
    $content_map=site_locale_messages($content);
    return ['ui'=>$ui_map,'content'=>$content_map];
}
