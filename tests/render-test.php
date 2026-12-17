<?php
namespace YOOtheme {
    class Config {}
    function app($id) {return new class {public function get($key,$default){return $GLOBALS['preview'];}};}
}
namespace {
    define('ABSPATH',__DIR__);
    define('DAY_IN_SECONDS',86400);
    function wp_salt($scheme){return 'test-render-only';}
    function get_current_blog_id(){return 1;}
    function get_option($s,$default=false){return $s==='ytf_turnstile_keys'?($GLOBALS['test_turnstile_keys']??$default):'admin@example.com';}
    function is_email($s){return filter_var($s,FILTER_VALIDATE_EMAIL);}
    function sanitize_text_field($v){return trim(strip_tags($v));}
    function wp_json_encode($v,$flags=0){return json_encode($v,$flags);}
    function wp_unique_id($p){static $id=0;return $p.(++$id);}
    function esc_html($v){return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    function esc_attr($v){return esc_html($v);}
    function esc_url($v){return esc_html($v);}
    function admin_url($p,$scheme='admin'){return '/wp-admin/'.$p;}
    require __DIR__.'/../yt-forms/includes/contact.php';
    require __DIR__.'/../yt-forms/includes/forms.php';
    class ViewStub {
        function el($tag,$attrs){return new class {
            function __invoke($props,$attrs){return '<div>';}
            function end(){return '</div>';}
        };}
        function render($props,$children){$attrs=[];ob_start();require __DIR__.'/../yt-forms/elements/form/templates/template.php';return ob_get_clean();}
        function renderContact($props){$attrs=[];ob_start();require __DIR__.'/../yt-forms/elements/contact/templates/template.php';return ob_get_clean();}
    }
    function check($value,$label){if(!$value)throw new \Exception('FAIL '.$label);echo "PASS $label\n";}
    $type=require __DIR__.'/../yt-forms/elements/form/element.php';
    $props=$type['defaults'];
    $child=static function($type,$label,$extra=[]){return (object)['type'=>'ytf_field','props'=>['field_type'=>$type,'label'=>$label]+$extra];};
    $children=[
        $child('text','Name',['required'=>true,'field_width'=>'1-2']),
        $child('email','Email',['field_width'=>'1-2']),
        $child('textarea','Message',['placeholder'=>'"<hello>','rows'=>'8']),
        $child('select','Country',['options'=>"N & L\nBelgium"]),
        $child('radio','Choice',['options'=>"One\nTwo",'required'=>true]),
        $child('checkbox','Consent',['required'=>true]),
        $child('number','Number'),$child('date','Date'),$child('tel','Telephone'),
    ];
    $view=new ViewStub;$GLOBALS['preview']=false;
    $html=$view->render($props,$children);
    check(strpos($html,'data-ytf-contact="live"')!==false,'live form');
    check(strpos($html,'action="/wp-admin/admin-ajax.php"')!==false,'relative AJAX endpoint');
    check(substr_count($html,'uk-width-1-2@s')===2,'responsive half widths');
    check(strpos($html,'<textarea')!==false && strpos($html,'rows="8"')!==false,'textarea rows');
    check(strpos($html,'N &amp; L')!==false,'escaped choice');
    check(strpos($html,'type="radio"')!==false && strpos($html,'type="checkbox"')!==false,'choice controls');
    check(strpos($html,'type="number"')!==false && strpos($html,'type="date"')!==false && strpos($html,'type="tel"')!==false,'typed controls');
    check(preg_match('/name="token" value="([^"]+)"/',$html,$m)===1,'live token emitted');
    $cfg=YTForms\read_token(html_entity_decode($m[1],ENT_QUOTES));
    check(count($cfg['fields'])===9 && $cfg['fields'][3]['options'][0]==='N & L','token matches rendered schema');
    $second=$view->render($props,$children);
    preg_match('/id="(ytf-\d+-f1)"/',$html,$ids);preg_match('/id="(ytf-\d+-f1)"/',$second,$ids2);
    check($ids[1]!==$ids2[1],'multiple forms have unique field IDs');
    $GLOBALS['preview']=true;
    $preview=$view->render($props,$children);
    check(strpos($preview,'data-ytf-contact="disabled"')!==false && strpos($preview,'name="token" value=""')!==false,'preview cannot submit');
    check(strpos($view->render($props,[]),'Add fields')!==false,'blank editor instruction');
    $GLOBALS['preview']=false;
    check(strpos($view->render($props,[]),'<form')===false,'blank published form unavailable');

    function sanitize_textarea_field($v){return trim(strip_tags($v));}
    $extra=[
        $child('heading','Section',['heading_level'=>'h2']),
        $child('checkbox_group','Pick choices',['options'=>"A & B\nC",'required'=>true,'choice_layout'=>'inline','field_width'=>'2-3']),
        $child('description','Instruction',['static_text'=>"Plain text\n<script>alert(1)</script>"]),
        $child('time','Time',['field_width'=>'1-3']),
        $child('url','Website',['field_width'=>'3-4'])
    ];
    $full=$view->render(array_replace($props,['grid_gap'=>'medium']),$extra);
    check(strpos($full,'<h2 class="uk-margin-remove">Section</h2>')!==false,'heading rendered at chosen semantic level');
    check(strpos($full,'Plain text<br')!==false && strpos($full,'<script>')===false,'description plain text and line breaks');
    check(strpos($full,'name="ytf_fields[f1][]"')!==false && substr_count($full,'name="ytf_fields[f1][]"')===2,'checkbox group array input names');
    check(strpos($full,'data-ytf-required-group="1"')!==false && !preg_match('/name="ytf_fields\[f1\]\[\]"[^>]* required/',$full),'required as a group rather than all choices');
    check(strpos($full,'uk-flex uk-flex-wrap')!==false,'inline choice layout');
    check(strpos($full,'uk-grid-medium')!==false && strpos($full,'uk-width-2-3@s')!==false && strpos($full,'uk-width-3-4@s')!==false,'grid spacing and new responsive widths');
    check(strpos($full,'type="time"')!==false && strpos($full,'type="url"')!==false,'time and URL controls');
    check(strpos($full,'name="ytf_fields[s')===false,'no input names for layout items');
    preg_match('/name="token" value="([^"]+)"/',$full,$m);
    $tokenConfig=YTForms\read_token(html_entity_decode($m[1],ENT_QUOTES));
    check(count($tokenConfig['fields'])===3 && $tokenConfig['fields'][0]['type']==='checkbox_group','signed schema excludes display elements');
    check(strpos($view->render($props,[$extra[0]]),'<form')===false,'display-only published form blocked');
    $GLOBALS['preview']=true;
    $layoutPreview=$view->render($props,[$extra[0]]);
    check(strpos($layoutPreview,'Section</h2>')!==false && strpos($layoutPreview,'data-ytf-contact="disabled"')!==false,'display-only preview visible but cannot send');
    $conditional=[
      $child('select','Customer',['options'=>"Private\nBusiness",'required'=>true]),
      $child('text','Company',['required'=>true,'condition_enabled'=>true,'condition_field'=>'Customer','condition_value'=>'Business']),
      $child('checkbox','Opt in'),
      $child('description','Instructions',['static_text'=>'Extra information','condition_enabled'=>true,'condition_field'=>'Opt in','condition_value'=>'No']),
    ];
    $GLOBALS['preview']=false;
    $rendered=$view->render($props,$conditional);
    check(preg_match('/data-ytf-field="f2"[^>]* hidden[^>]*data-ytf-source="f1"[^>]*data-ytf-choice="Business"/s',$rendered)===1,'conditional initial hidden markup');
    check(preg_match('/data-ytf-field="s1"[^>]*data-ytf-source="f3"/s',$rendered)===1 && !preg_match('/data-ytf-field="s1"[^>]* hidden/s',$rendered),'unchecked source initial visible description');
    $GLOBALS['preview']=true;
    $rendered=$view->render($props,$conditional);
    check(!preg_match('/data-ytf-field="f2"[^>]* hidden/s',$rendered) && strpos($rendered,'Conditional field (always visible in editor)')!==false,'editor shows conditional fields');
    $conditional[1]->props['condition_field']='Unknown';
    check(strpos($view->render($props,$conditional),'Conditional visibility for')!==false,'preview identifies invalid rule');

    $GLOBALS['preview']=false;
    $upload=$view->render($props,[$child('file','Document',['required'=>true,'upload_profile'=>'pdf','upload_mb'=>'1'])]);
    check(strpos($upload,'enctype="multipart/form-data" data-ytf-uploads="1"')!==false,'upload form multipart');
    check(strpos($upload,'name="ytf_files[f1]"')!==false && strpos($upload,'accept=".pdf"')!==false && strpos($upload,'data-ytf-max-bytes="1048576"')!==false,'file input policy rendered');

    $GLOBALS['preview']=false;
    $spamProps=array_replace($props,['spam_mode'=>'question']);
    $protected=$view->render($spamProps,[$child('text','Name')]);
    check(strpos($protected,'data-ytf-spam="question"')!==false && strpos($protected,'name="ytf_answer"')!==false,'question markup emitted');
    $enhanced=$view->render(array_replace($props,['spam_mode'=>'enhanced']),[$child('text','Name')]);
    check(strpos($enhanced,'data-ytf-spam="enhanced"')!==false && strpos($enhanced,'name="ytf_answer"')===false,'invisible mode has no answer field');

    $turnProps=array_replace($props,['spam_mode'=>'turnstile']);
    $GLOBALS['preview']=false;
    $missing=$view->render($turnProps,$children);
    check(strpos($missing,'data-ytf-contact="disabled"')!==false,'Turnstile without keys fails closed');
    $GLOBALS['test_turnstile_keys']=['site'=>'real_site_dummy_123','secret'=>'secret_not_rendered_123'];
    $rendered=$view->render($turnProps,$children);
    check(strpos($rendered,'data-ytf-turnstile="real_site_dummy_123"')!==false && strpos($rendered,'secret_not_rendered_123')===false,'only public site key rendered');
    preg_match('/name="token" value="([^"]+)"/',$rendered,$m);
    check(strpos($rendered,'data-ytf-cdata="'.YTForms\turnstile_binding(html_entity_decode($m[1],ENT_QUOTES)).'"')!==false,'widget binds to exact form token');
    $GLOBALS['preview']=true;
    $preview=$view->render($turnProps,$children);
    check(strpos($preview,'data-ytf-turnstile=')===false && strpos($preview,'data-ytf-contact="disabled"')!==false,'no widget in editor preview');
    function __($source,$domain) {
        return $domain==='yt-forms'?($GLOBALS['test_translations'][$source]??$source):$source;
    }
    $GLOBALS['preview']=false;
    $GLOBALS['test_translations']=['Sending…'=>'Verzenden…','Fields marked * are required.'=>'Velden met een * zijn verplicht.','Select at least one option.'=>'Selecteer minstens één optie.','Max %d MB'=>'Max. %d MB','What is {a} + {b}?'=>'Hoeveel is {a} + {b}?'];
    $local=$view->render(array_replace($props,['button_label'=>'Eigen tekst']),[
        $child('checkbox_group','Mijn keuzes',['required'=>true,'options'=>"A\nB",'help'=>'Kies zorgvuldig']),
        $child('file','Upload',['help'=>'PDF','upload_profile'=>'pdf','upload_mb'=>'2']),
    ]);
    check(strpos($local,'Velden met een * zijn verplicht.')!==false && strpos($local,'Selecteer minstens één optie.')!==false,'localized required instructions');
    check(strpos($local,'Eigen tekst')!==false && strpos($local,'Mijn keuzes')!==false,'user-authored content unchanged');
    preg_match('/data-ytf-messages="([^"]*)"/',$local,$m);
    $dict=json_decode(html_entity_decode($m[1],ENT_QUOTES),true);
    check(($dict['Sending…']??'')==='Verzenden…' && ($dict['What is {a} + {b}?']??'')==='Hoeveel is {a} + {b}?','localized script dictionary');
    check(preg_match('/<fieldset[^>]*aria-describedby="[^"]+-help [^"]+-required"/',$local)===1,'group help and requirement linked');
    check(preg_match('/<input type="file"[^>]*aria-describedby="[^"]+-help [^"]+-limits"/',$local)===1,'upload help and limits linked');
    check(strpos($local,'Max. 2 MB')!==false,'localized upload limit');
    // Existing buttons remain text-only, and both render paths share the icon implementation.
    check(YTForms\render_submit_button([])==='<button class="el-button uk-button uk-button-primary" type="submit" disabled>Send message</button>','legacy button unchanged');
    $iconProps=array_replace($props,['button_icon'=>'mail','button_icon_align'=>'left','button_label'=>'Send & go']);
    $left=$view->render($iconProps,$children);
    check(preg_match('/<button[^>]*type="submit" disabled><span aria-hidden="true" class="uk-margin-xsmall-right" uk-icon="icon: mail"><\/span>Send &amp; go<\/button>/',$left)===1,'native left icon with escaped label and decorative accessibility');
    $right=$view->render(array_replace($iconProps,['button_icon_align'=>'right','button_fullwidth'=>true,'button_style'=>'secondary','button_icon'=>'yti-lucide-send']),$children);
    check(preg_match('/<button[^>]*uk-button-secondary uk-width-1-1 uk-flex-inline uk-flex-center uk-flex-middle[^>]*>Send &amp; go<span aria-hidden="true" class="uk-margin-xsmall-left" uk-icon="icon: yti-lucide-send"><\/span><\/button>/',$right)===1,'right extension icon, full width and secondary style');
    $legacy=require __DIR__.'/../yt-forms/elements/contact/element.php';
    $contact=$view->renderContact(array_replace($legacy['defaults'],['button_icon'=>'mail']));
    check(strpos($contact,'uk-icon="icon: mail"')!==false && strpos($contact,'value="ytf_contact"')!==false,'legacy contact icon and routing preserved');
    foreach (['<svg onload=alert(1)>','mail; ratio: 4','x" onclick="alert(1)',[],str_repeat('a',129)] as $bad) {
        check(strpos(YTForms\render_submit_button(['button_icon'=>$bad]),'uk-icon=')===false,'invalid icon safely omitted');
    }
    check(strpos(YTForms\render_submit_button(['button_icon'=>'mail','button_icon_align'=>'bad']),'uk-margin-xsmall-right')!==false,'invalid alignment defaults left');
    check(strpos(YTForms\render_submit_button(['button_icon'=>'mail','button_label'=>'']),'Send message')!==false,'icon never removes accessible button label');
    $GLOBALS['preview']=true;
    $preview=$view->render($iconProps,$children);
    check(strpos($preview,'uk-icon="icon: mail"')!==false && strpos($preview,'data-ytf-contact="disabled"')!==false,'icon visible in non-submittable preview');
    $GLOBALS['preview']=false;
    preg_match('/name="token" value="([^"]+)"/',$left,$m);
    $signed=YTForms\read_token(html_entity_decode($m[1],ENT_QUOTES));
    check(!isset($signed['button_icon']) && !isset($signed['button_icon_align']),'appearance excluded from authenticated submission configuration');
}
