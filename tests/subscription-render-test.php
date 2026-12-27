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
        return [
            'config'=>['actions'=>['spam_mode'=>'standard']],
            'mode'=>$props['newsletter_mode'],'email'=>$props['newsletter_email'],'consent'=>$props['newsletter_consent'],
            'token'=>$preview?'':'opaque-ticket',
            'notice'=>$GLOBALS['testCase']==='absent'?null:[
                'title'=>'Dutch updates','list'=>17,'version'=>3,'notice_id'=>'internal-digest',
                'notice'=>"Dutch news <example>\nSecond line",'locale'=>$GLOBALS['testCase']==='brazil'?'pt_BR':'nl','controller'=>'A & B',
            ],
        ];
    }
}
namespace {
    define('ABSPATH',__DIR__);
    function sanitize_text_field($text){return trim(strip_tags($text));}
    function wp_unique_id($prefix){static $id=0;return $prefix.(++$id);}
    function wp_json_encode($data,$flags=0){return json_encode($data,$flags);}
    function esc_html($value){return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    function esc_attr($value){return esc_html($value);}
    function esc_url($value){return esc_html($value);}
    function admin_url($path,$scheme='admin'){return '/wp-admin/'.$path;}
    function get_privacy_policy_url(){return 'https://example.invalid/privacy/';}
    function check($ok,$description){if(!$ok)throw new Exception('FAIL '.$description);echo "PASS ".$description."\n";}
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
    $view=new View();
    $path=$type['templates']['render'];
    $fields=[$child('heading','News'),$child('email','Email',true),$child('checkbox','I agree',true)];
    $preview=true;
    $testCase='live';
    $html=$view->render($path,$props,$fields);
    check(array_column($mapped,'id')===['f1','f2'] && strpos($html,'Consent notice version 3')!==false &&
        strpos($html,'Choose a mailing list and save')!==false && strpos($html,'Settings → Newsletter forms')===false && strpos($html,'data-ytf-contact="disabled"')!==false &&
        strpos($html,'opaque-ticket')===false,'Preview shows the notice version and in-editor instructions without an active token');
    $preview=false;
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'data-ytf-subscription="subscribe"')!==false && strpos($html,'name="action" value="ytf_subscription"')!==false
        && strpos($html,'name="token" value="opaque-ticket"')!==false && strpos($html,'data-ytf-contact="live"')!==false
        && strpos($html,'value="ytf_form"')===false && strpos($html,'internal-digest')===false && strpos($html,'17:')===false,
        'Live form posts only to the newsletter action with the opaque ticket');
    check(strpos($html,'lang="nl"')!==false && strpos($html,'Dutch updates')!==false
        && strpos($html,'Dutch news &lt;example&gt;')!==false && strpos($html,'A &amp; B')!==false
        && strpos($html,'https://example.invalid/privacy/')!==false && strpos($html,'confirm by email')!==false
        && preg_match('/<input[^>]*type="checkbox"[^>]*name="ytf_fields\[f2\]"[^>]*required[^>]*aria-describedby="([^"]+)"/',$html,$match)
        && strpos($html,'id="'.$match[1].'"')!==false && strpos($html,' checked')===false,
        'The unchecked consent box references the escaped list, controller, notice and confirmation requirement');
    $testCase='brazil';
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'lang="pt-BR"')!==false && strpos($html,'lang="pt_BR"')===false,
        'The Brazilian notice receives an HTML language tag without changing the source locale');
    $testCase='absent';
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'<form')===false && strpos($html,'opaque-ticket')===false,
        'A missing notice disables the subscription-only form');
    $props['newsletter_mode']='mixed';
    $fields[2]=$child('checkbox','Optional signup');
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'data-ytf-subscription="mixed"')!==false && strpos($html,'Newsletter signup is unavailable.')!==false
        && strpos($html,'data-success="Thank you. Your message has been sent."')!==false
        && strpos($html,'type="checkbox"')===false && strpos($html,'name="ytf_fields[f1]"')!==false,
        'Mixed form hides unavailable signup and keeps ordinary contact available');
    $testCase='retired';
    $html=$view->render($path,$props,$fields);
    check(strpos($html,'<form')===false && strpos($html,'Internal binding')===false
        && strpos($html,'temporarily unavailable')!==false,'A retired binding never falls back to ordinary contact or exposes diagnostics');
}
