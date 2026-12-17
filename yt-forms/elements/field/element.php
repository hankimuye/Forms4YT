<?php
return [
    'name'=>'ytf_field', 'title'=>'Field', 'width'=>500,
    'icon'=>'${url:images/icon.svg}', 'iconSmall'=>'${url:images/iconSmall.svg}',
    'element'=>false,
    'templates'=>['render'=>__DIR__.'/templates/empty.php','content'=>__DIR__.'/templates/empty.php'],
    'defaults'=>['label'=>'New field','field_type'=>'text','placeholder'=>'','help'=>'','required'=>false,'options'=>"Option 1\nOption 2",'field_width'=>'1-1','rows'=>'6'],
    'fields'=>[
        'label'=>['label'=>'Label'],
        'field_type'=>['label'=>'Field type','type'=>'select','options'=>[
            'Text'=>'text','Email'=>'email','Telephone'=>'tel','Number'=>'number','Message / multiline text'=>'textarea',
            'Dropdown'=>'select','Radio buttons'=>'radio','Checkbox'=>'checkbox','Date'=>'date',
        ]],
        'placeholder'=>['label'=>'Placeholder','show'=>"field_type=='text' || field_type=='email' || field_type=='tel' || field_type=='number' || field_type=='textarea' || field_type=='select'"],
        'help'=>['label'=>'Help text'],
        'required'=>['type'=>'checkbox','text'=>'Required field'],
        'options'=>['label'=>'Choices','type'=>'textarea','description'=>'One choice per line, up to 12.','show'=>"field_type=='select' || field_type=='radio'"],
        'rows'=>['label'=>'Rows','type'=>'select','options'=>['4'=>'4','6'=>'6','8'=>'8','10'=>'10'],'show'=>"field_type=='textarea'"],
        'field_width'=>['label'=>'Width on tablet and desktop','type'=>'select','options'=>['Full width'=>'1-1','Half width'=>'1-2','One third'=>'1-3']],
    ],
    'fieldset'=>['default'=>['fields'=>['label','field_type','placeholder','help','required','options','rows','field_width']]],
];
