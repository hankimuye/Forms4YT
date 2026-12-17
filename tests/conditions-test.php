<?php
require __DIR__.'/contact-test.php';
$make=static function($type,$label,$props=[]) { return (object)['type'=>'ytf_field','props'=>['field_type'=>$type,'label'=>$label]+$props]; };
$rule=static function($label,$value,$operator='matches') {return ['condition_enabled'=>true,'condition_field'=>$label,'condition_value'=>$value,'condition_operator'=>$operator];};
$children=[
 $make('radio','Customer',['options'=>"Private\nBusiness",'required'=>true]),
 $make('text','Company',['required'=>true]+$rule('Customer','Business')),
 $make('checkbox','VAT',$rule('Customer','Business')),
 $make('text','VAT number',['required'=>true]+$rule('VAT','Yes')),
 $make('checkbox_group','Interests',['options'=>"Art\nMusic"]+$rule('Customer','Private')),
 $make('textarea','Art details',['required'=>true]+$rule('Interests','Art')),
 $make('text','Other interests',$rule('Interests','Art','not_matches')),
 $make('heading','Company section',$rule('Customer','Business')),
 $make('email','Email',['required'=>true]),
];
$fields=YTForms\field_schema($children,$error);
check($fields!==null && $fields[1]['condition']['source']==='f1' && $fields[7]['condition']['source']==='f1','input and display rules resolve exact source IDs');
$config=YTForms\form_config([],$fields);
$token=YTForms\make_token($config);
check(YTForms\read_token($token)['fields'][3]['condition']['source']==='f3','conditions authenticated in token');
$private=['f1'=>'Private','f8'=>'visitor@example.com'];
$data=YTForms\validate_form($config,$private);
check($data!==null && !isset($data['values']['f2'],$data['values']['f4']) && strpos($data['body'],'Company:')===false,'hidden required fields omitted');
check(YTForms\validate_form($config,$private+['f2'=>'Forged'])===null,'forged hidden field rejected');
check(YTForms\validate_form($config,$private+['f3'=>'1'])===null,'forged hidden controller rejected');
check(YTForms\validate_form($config,$private+['f5'=>['Art']])===null,'visible required dependent enforced');
$data=YTForms\validate_form($config,$private+['f5'=>['Art','Music'],'f6'=>'Painting']);
check($data!==null && $data['values']['f6']==='Painting' && !isset($data['values']['f7']),'group matches containment');
$data=YTForms\validate_form($config,$private+['f5'=>['Music'],'f7'=>'Other']);
check($data!==null && $data['values']['f7']==='Other' && !isset($data['values']['f6']),'group does not contain');
check(!isset(YTForms\validate_form($config,$private)['values']['f7']),'unanswered group does not satisfy negative rule');
$business=['f1'=>'Business','f2'=>'Acme','f8'=>'visitor@example.com'];
check(YTForms\validate_form($config,$business)!==null,'unchecked visible checkbox does not match Yes');
check(YTForms\validate_form($config,$business+['f3'=>'1'])===null,'checked checkbox requires dependent');
check(YTForms\validate_form($config,$business+['f3'=>'1','f4'=>'123'])!==null,'chained condition passes');
check(YTForms\validate_form($config,['f1'=>'Business','f8'=>'visitor@example.com'])===null,'visible company field required');
$negative=YTForms\field_schema([$make('checkbox','Check'),$make('text','Reason',['required'=>true]+$rule('Check','No'))]);
$negative=YTForms\form_config([],$negative);
check(YTForms\validate_form($negative,[])===null && YTForms\validate_form($negative,['f2'=>'Reason'])!==null,'unchecked checkbox matches No');
check(YTForms\validate_form($negative,['f1'=>'1'])!==null,'checking hides No dependent');
foreach ([
 [$make('text','Target',$rule('Later','Yes')),$make('checkbox','Later')],
 [$make('checkbox','Dup'),$make('checkbox','Dup'),$make('text','Target',$rule('Dup','Yes'))],
 [$make('text','Source'),$make('text','Target',$rule('Source','Yes'))],
 [$make('checkbox','Source'),$make('text','Target',$rule('Source','Maybe'))],
 [$make('checkbox','Source'),$make('text','Target',$rule('Source','Yes','invalid'))],
 [$make('checkbox','Source',$rule('Source','Yes'))],
] as $invalid) {
 $e=null; check(YTForms\field_schema($invalid,$e)===null && strpos($e,'Conditional visibility')!==false,'invalid rule rejected and diagnosed');
}
$bad=$config;$bad['fields'][1]['condition']['source']='f3';
check(YTForms\read_token(YTForms\make_token($bad))===null,'forward dependency rejected by token reader');
$bad=$config;$bad['fields'][1]['condition']['value']='Unknown';
check(YTForms\read_token(YTForms\make_token($bad))===null,'unknown signed choice rejected');
$onlyConditional=YTForms\field_schema([$make('checkbox','Contact'),$make('email','Email',['required'=>true]+$rule('Contact','Yes'))]);
$e=null;check(YTForms\form_config(['confirmation_enabled'=>true,'confirmation_subject'=>'Thanks','confirmation_body'=>'Received'],$onlyConditional,$e)===null && strpos($e,'unconditional')!==false,'confirmation requires unconditional required email');
$GLOBALS['transients']=[]; $GLOBALS['mail_history']=[];
check(invoke_form($private,$token)->status===200,'endpoint accepts hidden required fields omitted');
check(strpos($GLOBALS['mail'][2],'Company:')===false,'hidden fields absent from mail');
check(invoke_form($private+['f2'=>'Tampered'],$token)->status===400,'endpoint rejects hidden data');
