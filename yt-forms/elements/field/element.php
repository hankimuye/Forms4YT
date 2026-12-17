<?php
return [
    'name'=>'ytf_field', 'title'=>'Field', 'width'=>500,
    'icon'=>'${url:images/icon.svg}', 'iconSmall'=>'${url:images/iconSmall.svg}',
    'element'=>false,
    'templates'=>['render'=>__DIR__.'/templates/empty.php','content'=>__DIR__.'/templates/empty.php'],
    'defaults'=>['label'=>'New field','field_type'=>'text','placeholder'=>'','help'=>'','required'=>false,'options'=>"Option 1\nOption 2",'field_width'=>'1-1','rows'=>'6','choice_layout'=>'stacked','static_text'=>'','heading_level'=>'h3'],
    'fields'=>[
        'label'=>['label'=>'Label'],
        'field_type'=>['label'=>'Field type','type'=>'select','options'=>[
            'Text'=>'text','Email'=>'email','Telephone'=>'tel','Number'=>'number','Message / multiline text'=>'textarea',
            'Dropdown'=>'select','Radio buttons'=>'radio','Checkbox'=>'checkbox','Checkbox group'=>'checkbox_group',
            'Date'=>'date','Time'=>'time','Website URL'=>'url','Section heading'=>'heading','Description / instructions'=>'description',
        ]],
        'placeholder'=>['label'=>'Placeholder','show'=>"field_type=='text' || field_type=='email' || field_type=='tel' || field_type=='number' || field_type=='textarea' || field_type=='select' || field_type=='url'"],
        'help'=>['label'=>'Help text','show'=>"field_type!='heading' && field_type!='description'"],
        'required'=>['type'=>'checkbox','text'=>'Required field','show'=>"field_type!='heading' && field_type!='description'"],
        'options'=>['label'=>'Choices','type'=>'textarea','description'=>'One choice per line, up to 12.','show'=>"field_type=='select' || field_type=='radio' || field_type=='checkbox_group'"],
        'choice_layout'=>['label'=>'Choice layout','type'=>'select','options'=>['Stacked'=>'stacked','Inline'=>'inline'],'show'=>"field_type=='radio' || field_type=='checkbox_group'"],
        'heading_level'=>['label'=>'Heading level','type'=>'select','options'=>['H2'=>'h2','H3'=>'h3','H4'=>'h4'],'show'=>"field_type=='heading'"],
        'static_text'=>['label'=>'Description text','type'=>'textarea','show'=>"field_type=='description'"],
        'rows'=>['label'=>'Rows','type'=>'select','options'=>['4'=>'4','6'=>'6','8'=>'8','10'=>'10'],'show'=>"field_type=='textarea'"],
        'field_width'=>['label'=>'Width on tablet and desktop','type'=>'select','options'=>['Full width'=>'1-1','Half width'=>'1-2','One third'=>'1-3','Two thirds'=>'2-3','One quarter'=>'1-4','Three quarters'=>'3-4']],
    ],
    'fieldset'=>['default'=>['fields'=>['label','field_type','placeholder','help','required','options','choice_layout','heading_level','static_text','rows','field_width']]],
];
