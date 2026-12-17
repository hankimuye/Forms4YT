<?php
namespace YTForms {
    // Simulate the PHP SAPI upload provenance check; content checks remain real.
    function is_uploaded_file($path) {return in_array($path,$GLOBALS['test_upload_paths']??[],true) && is_file($path);}
    function move_uploaded_file($from,$to) {return is_uploaded_file($from) && rename($from,$to);}
}
namespace {
require __DIR__.'/contact-test.php';
$make=static function($type,$label,$props=[]) {return (object)['type'=>'ytf_field','props'=>['field_type'=>$type,'label'=>$label]+$props];};
$props=['confirmation_enabled'=>true,'confirmation_subject'=>'Thanks','confirmation_body'=>'Received','confirmation_copy'=>true];
$fields=YTForms\field_schema([
 $make('email','Email',['required'=>true]),
 $make('file','Document',['required'=>true,'upload_profile'=>'pdf','upload_mb'=>'1']),
 $make('checkbox','More'),
 $make('file','Extra',['condition_enabled'=>true,'condition_field'=>'More','condition_value'=>'Yes','upload_profile'=>'images']),
],$err);
check($fields!==null,'file field schema valid');
$cfg=YTForms\form_config($props,$fields);
$token=YTForms\make_token($cfg);
check(YTForms\read_token($token)['fields'][1]['upload_mb']===1,'file policy signed');
$bad=$cfg;$bad['fields'][1]['upload_profile']='php';check(YTForms\read_token(YTForms\make_token($bad))===null,'unknown profile rejected');
check(YTForms\field_schema(array_fill(0,4,$make('file','Doc')),$err)===null,'file field count limit');
function fake_file($name,$contents,$type='application/pdf') {
    $path=tempnam(sys_get_temp_dir(),'ytftest');
    file_put_contents($path,$contents);
    $GLOBALS['test_upload_paths'][]=$path;
    return ['name'=>$name,'tmp_name'=>$path,'type'=>$type,'size'=>strlen($contents),'error'=>UPLOAD_ERR_OK];
}
function fake_multipart(array $files) {
    $raw=[];
    foreach($files as $id=>$file) foreach($file as $key=>$value) $raw[$key][$id]=$value;
    return ['ytf_files'=>$raw];
}
$pdf="%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
$valid=fake_file('my document.pdf',$pdf,'text/plain');
$parsed=YTForms\parse_uploads($cfg,fake_multipart(['f2'=>$valid]));
check($parsed!==null && $parsed['f2']['name']==='f2-my-document.pdf','real MIME validated; browser type ignored and filename sanitized');
foreach ([
 fake_file('hack.php',$pdf),
 fake_file('fake.pdf','<?php echo 1;'),
 fake_file('../unsafe.pdf',$pdf),
 fake_file('fake.jpg',$pdf),
 fake_file('large.pdf',$pdf.str_repeat('x',1024*1024)),
] as $file) check(YTForms\parse_uploads($cfg,fake_multipart(['f2'=>$file]))===null,'bad file rejected '.$file['name']);
check(YTForms\parse_uploads($cfg,fake_multipart(['f1'=>$valid]))===null,'upload to non-file field rejected');
$forged=$valid;$forged['tmp_name']=__FILE__;check(YTForms\parse_uploads($cfg,fake_multipart(['f2'=>$forged]))===null,'non-upload path rejected');
$wrongSize=$valid;$wrongSize['size']++;check(YTForms\parse_uploads($cfg,fake_multipart(['f2'=>$wrongSize]))===null,'size mismatch rejected');
$empty=['name'=>'','tmp_name'=>'','type'=>'','size'=>0,'error'=>UPLOAD_ERR_NO_FILE];
check(YTForms\parse_uploads($cfg,fake_multipart(['f2'=>$empty]))===[],'empty optional multipart value recognized');
check(YTForms\validate_form($cfg,['f1'=>'visitor@example.com'],[])===null,'required file cannot be omitted');
check(YTForms\validate_form($cfg,['f1'=>'visitor@example.com','f2'=>'forged filename'],$parsed)===null,'forged text field rejected');
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN8sAAAAASUVORK5CYII=');
$image=fake_file('photo.png',$png,'image/png');
$both=YTForms\parse_uploads($cfg,fake_multipart(['f2'=>$valid,'f4'=>$image]));
check($both!==null && count($both)===2,'image content accepted along with PDF');
check(YTForms\validate_form($cfg,['f1'=>'visitor@example.com'],$both)===null,'hidden attachment rejected');
check(YTForms\validate_form($cfg,['f1'=>'visitor@example.com','f3'=>'1'],$both)!==null,'visible conditional attachment allowed');
$GLOBALS['transients']=[]; $GLOBALS['mail_history']=[]; $GLOBALS['attachment_history']=[];
$_FILES=fake_multipart(['f2'=>$valid,'f4'=>$image]);
check(invoke_form(['f1'=>'visitor@example.com','f3'=>'1'],$token)->status===200,'multipart endpoint sends');
[$owner,$confirmation]=$GLOBALS['attachment_history'];
check(count($owner['paths'])===2 && $owner['exists']===[true,true] && $confirmation['paths']===[],'files exist during owner notification only');
check(!file_exists($owner['paths'][0]) && !is_dir(dirname($owner['paths'][0])),'temporary attachment directory removed');
check(strpos($GLOBALS['mail_history'][0][2],'f2-my-document.pdf')!==false && strpos($GLOBALS['mail_history'][1][2],'f4-photo.png')!==false,'mail body and confirmation include metadata');
$GLOBALS['transients']=[];$GLOBALS['mail_ok']=false; $GLOBALS['attachment_history']=[];
$file=fake_file('failed.pdf',$pdf);
$_FILES=fake_multipart(['f2'=>$file]);
check(invoke_form(['f1'=>'visitor@example.com'],$token)->status===500,'mail failure reported');
check(!is_dir(dirname($GLOBALS['attachment_history'][0]['paths'][0])),'cleanup after failed delivery');
$GLOBALS['mail_ok']=true; $_FILES=[];
$bigConfig=YTForms\form_config([],YTForms\field_schema([$make('file','One',['upload_mb'=>'5']),$make('file','Two',['upload_mb'=>'5'])]));
$big1=fake_file('one.pdf',$pdf.str_repeat('x',3*1024*1024));
$big2=fake_file('two.pdf',$pdf.str_repeat('x',3*1024*1024));
check(YTForms\parse_uploads($bigConfig,fake_multipart(['f1'=>$big1,'f2'=>$big2]))===null,'combined 5 MiB limit enforced');
$publicBefore=$_SERVER['DOCUMENT_ROOT']??null; $_SERVER['DOCUMENT_ROOT']=sys_get_temp_dir();
check(YTForms\private_upload_root()===null,'temporary directory within public root rejected');
if ($publicBefore===null) unset($_SERVER['DOCUMENT_ROOT']); else $_SERVER['DOCUMENT_ROOT']=$publicBefore; 
foreach ($GLOBALS['test_upload_paths'] as $path) if(is_file($path)) unlink($path);
}
