<?php
/** Exercise the real YOOtheme templates using an isolated settings and token provider. */
namespace YOOtheme {
    class Config {}
    function app($id) {return new class {public function get($key,$default){return $GLOBALS['preview'];}};}
    class Builder {
        public $types=[];
        public function addType($name,$path){$this->types[$name]=(static function($file){return require $file;})($path);}
    }
}
namespace YTForms {
    function newsletter_options(): array {
        return ['Dutch updates'=>'17:'.str_repeat('b',64)];
    }
    function newsletter_render(array $props,array $fields,bool $preview,?string &$error): ?array {
        $GLOBALS['mapped']=input_fields($fields);
        if ($GLOBALS['testCase']==='retired') {
            $error='Internal binding unavailable';
            return null;
        }
        if ($GLOBALS['testCase']==='invalid') {
            $error='Choose a current list and map a required email and a separate newsletter checkbox.';
            return null;
        }
        return [
            'config'=>['actions'=>['spam_mode'=>$props['spam_mode']??'standard']],
            'mode'=>$props['newsletter_mode'],'email'=>$props['newsletter_email'],'consent'=>$props['newsletter_consent'],
            'token'=>$preview?'':'opaque-ticket',
            'notice'=>$GLOBALS['testCase']==='absent'?null:[
                'title'=>'Dutch updates <weekly>','list'=>17,'version'=>3,'notice_id'=>'internal-digest',
                'notice'=>"Dutch news <example>\nSecond line",'locale'=>$GLOBALS['testCase']==='brazil'?'pt_BR':'nl','controller'=>'A & B',
            ],
        ];
    }
}
namespace {
    define('ABSPATH',__DIR__);
    function sanitize_text_field($text){return trim(strip_tags($text));}
    function sanitize_textarea_field($text){return trim(strip_tags($text));}
    function wp_unique_id($prefix){static $id=0;return $prefix.(++$id);}
    function wp_json_encode($data,$flags=0){return json_encode($data,$flags);}
    function esc_html($value){return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    function esc_attr($value){return esc_html($value);}
    function esc_url($value){return esc_html($value);}
    function admin_url($path,$scheme='admin'){return '/wp-admin/'.$path;}
    function get_privacy_policy_url(){return $GLOBALS['privacy']??'https://example.invalid/privacy/';}
    function check($ok,$description){if(!$ok)throw new Exception('FAIL '.$description);echo "PASS ".$description."\n";}
    function input_tag(string $html,string $type): string {
        if (preg_match_all('/<input\b[^>]*\btype="'.$type.'"[^>]*>/',$html,$matches)!==1) {
            throw new Exception('Expected one '.$type.' input');
        }
        return $matches[0][0];
    }
    function attr_value(string $tag,string $name): string {
        return preg_match('/\s'.$name.'="([^"]*)"/',$tag,$m)?$m[1]:'';
    }
    function has_description(string $html,string $tag,string $expected): bool {
        foreach (explode(' ',attr_value($tag,'aria-describedby')) as $id) {
            if ($id!=='' && preg_match('/<([a-z0-9]+)\b[^>]*\sid="'.preg_quote($id,'/').'"[^>]*>(.*?)<\/\1>/s',$html,$match)
                && strpos($match[2],$expected)!==false) return true;
        }
        return false;
    }
    require __DIR__.'/../yt-forms/includes/contact.php';
    require __DIR__.'/../yt-forms/includes/forms.php';
    class View {
        public function el($tag,$classes){return new class {
            public function __invoke($props,$attrs){return '<div>';}
            public function end(){return '</div>';}
        };}
        public function render($path,$props,$children){
            $attrs=[];
            ob_start();
            require $path;
            return ob_get_clean();
        }
    }
    $builder=new \YOOtheme\Builder();
    $module=require __DIR__.'/../yt-forms/module.php';
    $module['extend'][\YOOtheme\Builder::class]($builder);
    $type=$builder->types['ytf_subscription'];
    check($type['name']==='ytf_subscription' && $type['container'] && $type['fields']['fields']['item']==='ytf_field'
        && $type['defaults']['newsletter_target']==='' && $type['defaults']['newsletter_mode']==='subscribe'
        && $type['fields']['newsletter_target']['options']['Dutch updates']==='17:'.str_repeat('b',64),
        'Dedicated type reuses field children and offers the authorized list catalog');
    foreach ($type['fieldset']['default']['fields'] as $tab) {
        foreach ($tab['fields'] as $item) {
            foreach (is_array($item)?$item['fields']:[$item] as $name) {
                if (!isset($type['fields'][$name])) throw new Exception('Unknown field '.$name);
            }
        }
    }
    $form=$builder->types['ytf_form'];
    check(!isset($form['fields']['newsletter_target']) && $form['templates']['render']!==$type['templates']['render']
        && $form['defaults']['button_label']==='Send message','Subscription settings and render route remain separate');
    $child=static function($field,$label,$required=false){
        return (object)['type'=>'ytf_field','props'=>['field_type'=>$field,'label'=>$label,'required'=>$required]];
    };
    $props=$type['defaults'];
    $props['newsletter_target']='17:'.str_repeat('b',64);
    $view=new View();
    $path=$type['templates']['render'];
    $fields=[$child('email','Email',true),$child('checkbox','I agree',true)];
    $preview=true;
    $testCase='live';
    $html=$view->render($path,$props,$fields);
    check(array_column($mapped,'id')===['f1','f2'] && preg_match('/<form\b[^>]*class="[^"]*\bytf-signup\b/',$html)
        && strpos($html,'data-ytf-contact="disabled"')!==false && strpos($html,'opaque-ticket')===false,
        'Preview renders the compact signup without an active ticket');
    check(strpos($html,'Consent notice version')===false && strpos($html,'Choose a mailing list and save')===false
        && strpos($html,'Settings → Newsletter forms')===false && strpos($html,'Tick this box')===false
        && strpos($html,'Fields marked')===false && strpos(strip_tags($html),'*')===false,
        'A configured preview omits setup instructions, repeated consent prompts and required markers');
    check(strpos($html,'type="submit"')===false && strpos($html,'type="button" aria-disabled="true"')!==false
        && strpos($html,' inert>')!==false,'Preview uses an inert theme button with no submit action');
    $testCase='invalid';
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'Choose a current list')!==false && strpos($html,'opaque-ticket')===false,
        'Preview keeps actionable configuration errors without enabling submissions');
    check(strpos($html,'ytf-signup-grid')!==false && strpos($html,'<details')===false
        && strpos(input_tag($html,'checkbox'),' required')!==false,
        'The unconnected preset previews both controls without inventing a consent notice');
    $preview=false;
    $testCase='live';
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'data-ytf-subscription="subscribe"')!==false && strpos($html,'name="action" value="ytf_subscription"')!==false
        && strpos($html,'name="token" value="opaque-ticket"')!==false && strpos($html,'data-ytf-contact="live"')!==false
        && strpos($html,'value="ytf_form"')===false && strpos($html,'internal-digest')===false && strpos($html,'17:')===false,
        'Live form posts only to the newsletter action with the opaque ticket');
    check(preg_match('/<form\b[^>]*class="[^"]*\bytf-signup\b/',$html)
        && substr_count($html,'type="submit"')===1 && substr_count($html,'name="ytf_fields[')===2
        && strpos($html,'Fields marked')===false && strpos($html,'Tick this box')===false
        && strpos(strip_tags($html),'*')===false,'Live signup has just two fields and one submit control');
    $email=input_tag($html,'email');
    $box=input_tag($html,'checkbox');
    $large=$view->render($path,array_replace($props,['form_size'=>'large','button_icon'=>'mail','button_style'=>'secondary']),$fields);
    check(strpos($large,'uk-button-large')!==false && strpos($large,'uk-form-large')!==false
        && strpos($large,'uk-button-secondary')!==false && strpos($large,'uk-icon="icon: mail"')!==false,
        'An inline button matches the chosen field size and keeps the selected theme style and icon');
    $full=$view->render($path,array_replace($props,['button_fullwidth'=>true]),$fields);
    check(strpos($full,'ytf-signup-grid')===false && preg_match('/<button [^>]*uk-width-1-1/',$full)
        && strpos($full,'<details>')!==false,'Full width setting keeps a separate button below compact consent');
    $question=$view->render($path,array_replace($props,['spam_mode'=>'question']),$fields);
    check(strpos($question,'ytf-signup-grid')===false && strpos($question,'name="ytf_answer"')!==false
        && strpos($question,'name="ytf_answer"')<strpos($question,'type="submit"'),
        'A configured security question still appears before the submit button');
    $emailId=attr_value($email,'id');
    $boxId=attr_value($box,'id');
    check($emailId!=='' && attr_value($email,'name')==='ytf_fields[f1]' && strpos($email,' required')!==false
        && attr_value($email,'autocomplete')==='email' && attr_value($email,'placeholder')==='Email'
        && preg_match('/<label\b[^>]*for="'.preg_quote($emailId,'/').'"[^>]*>\s*Email\s*<\/label>/',$html),
        'Email is required, supports autofill and has an associated label and fallback placeholder');
    check($boxId!=='' && $boxId!==$emailId && attr_value($box,'name')==='ytf_fields[f2]' && attr_value($box,'value')==='1'
        && strpos($box,' required')!==false && strpos($box,' checked')===false
        && preg_match('/<label\b[^>]*for="'.preg_quote($boxId,'/').'"[^>]*>(.*?)<\/label>/s',$html,$label)
        && trim(strip_tags($label[1]))==='I agree' && substr_count($html,'I agree')===1,
        'Consent uses its saved label once and requires an explicit tick');
    check(preg_match('/<details\b([^>]*)>(.*?)<\/details>/s',$html,$details)
        && strpos($details[1],' open')===false && preg_match('/<summary\b[^>]*>.*?Details &amp; privacy.*?<\/summary>/s',$details[2])
        && strpos($details[2],'lang="nl"')!==false && strpos($details[2],'Dutch updates &lt;weekly&gt;')!==false
        && strpos($details[2],'Dutch news &lt;example&gt;')!==false && strpos($details[2],'A &amp; B')!==false
        && strpos($details[2],'https://example.invalid/privacy/')!==false
        && strpos($details[2],'You must confirm your subscription by email.')!==false
        && substr_count($html,'Dutch news')===1 && has_description($html,$box,'Dutch news &lt;example&gt;'),
        'Closed subscription details contain the approved notice, publisher, confirmation and privacy information referenced by the checkbox');

    $custom=[$child('heading','News'),$child('description','Intro'),$child('email','Work & home',true),$child('checkbox','Agree & subscribe',true)];
    $custom[1]->props['static_text']='Every Sunday';
    $custom[2]->props+=['placeholder'=>'Address "here"','help'=>'Use your own address.'];
    $custom[3]->props['help']='Read the terms first.';
    $privacy='';
    $other=$view->render($path,$props,$custom);
    $otherEmail=input_tag($other,'email');
    $otherBox=input_tag($other,'checkbox');
    check(strpos($other,'ytf-signup')!==false && strpos($other,'News</h3>')!==false && strpos($other,'Every Sunday')!==false
        && attr_value($otherEmail,'name')==='ytf_fields[f1]' && attr_value($otherBox,'name')==='ytf_fields[f2]'
        && substr_count($other,'type="submit"')===1,'Optional display items retain their positions without changing the mapping or duplicating the button');
    check(strpos($other,'Work &amp; home')!==false && strpos($other,'Agree &amp; subscribe')!==false
        && attr_value($otherEmail,'placeholder')==='Address &quot;here&quot;'
        && has_description($other,$otherEmail,'Use your own address.') && has_description($other,$otherBox,'Read the terms first.')
        && has_description($other,$otherBox,'Dutch news') && strpos($other,'href=""')===false && strpos($other,'Privacy policy')===false,
        'Saved labels, placeholder and help survive escaping and a missing privacy URL does not leave an empty link');
    preg_match_all('/\sid="([^"]+)"/',$html.$other,$ids);
    check(count($ids[1])===count(array_unique($ids[1])),'Control and description IDs stay unique across signup forms');
    unset($privacy);
    $swapped=array_replace($props,['newsletter_email'=>'f2','newsletter_consent'=>'f1','button_label'=>'Join & read']);
    $other=$view->render($path,$swapped,array_reverse($fields));
    check(attr_value(input_tag($other,'email'),'name')==='ytf_fields[f2]'
        && attr_value(input_tag($other,'checkbox'),'name')==='ytf_fields[f1]'
        && has_description($other,input_tag($other,'checkbox'),'Dutch news')
        && substr_count($other,'Join &amp; read')===1 && substr_count($other,'type="submit"')===1,
        'Remapped fields keep their input names, consent description and custom button');
    $testCase='brazil';
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'lang="pt-BR"')!==false && strpos($html,'lang="pt_BR"')===false,
        'The Brazilian notice receives an HTML language tag without changing the source locale');
    $testCase='absent';
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'<form')===false && strpos($html,'opaque-ticket')===false,
        'A missing notice disables the subscription-only form');
    $props['newsletter_mode']='mixed';
    $fields[1]=$child('checkbox','Optional signup');
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'data-ytf-subscription="mixed"')!==false && strpos($html,'Newsletter signup is unavailable.')!==false
        && strpos($html,'data-success="Thank you. Your message has been sent."')!==false
        && strpos($html,'type="checkbox"')===false && strpos($html,'name="ytf_fields[f1]"')!==false,
        'Mixed form hides unavailable signup and keeps ordinary contact available');
    $testCase='live';
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'ytf-signup')===false && strpos($html,'Tick this box')!==false && strpos($html,'Fields marked')!==false
        && strpos($html,'Optional signup')!==false && strpos(input_tag($html,'checkbox'),' required')===false
        && substr_count($html,'type="submit"')===1,'Mixed forms retain the optional checkbox and ordinary contact layout');
    $testCase='retired';
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'<form')===false && strpos($html,'Internal binding')===false
        && strpos($html,'temporarily unavailable')!==false,'A retired binding never falls back to ordinary contact or exposes diagnostics');
}
