<?php
require __DIR__.'/contact-test.php';
require __DIR__.'/../yt-forms/includes/export.php';
$GLOBALS['transients']=[]; $GLOBALS['mail_ok']=true;
$props=['mail_subject'=>'Enquiry from {{Name}}','notification_body'=>"Hello\n{{Message}}\n\n{{all_fields}}"];
$cfg=YTForms\form_config($props,$schema,$err);
check($cfg!==null && $cfg['notification_templates']===true,'notification configuration accepted');
check(YTForms\read_token(YTForms\make_token($cfg))!==null,'notification token accepted');
$input['f5']='A literal {{Name}}';
check(invoke_form($input,YTForms\make_token($cfg))->status===200,'notification endpoint success');
check($GLOBALS['mail'][1]==='Enquiry from Klaas','dynamic notification subject');
check(strpos($GLOBALS['mail'][2],"Hello\nA literal {{Name}}\n\nName:")===0,'body substitutions not recursive');
$err=null;
check(YTForms\form_config(['mail_subject'=>'{{Missing}}'],$schema,$err)===null && strpos($err,'Missing')!==false,'unknown placeholder diagnosed');
check(YTForms\form_config(['mail_subject'=>'{{Name'], $schema,$err)===null,'unclosed placeholder rejected');
check(YTForms\form_config(['mail_subject'=>'{{all_fields}}'],$schema,$err)===null,'all fields in subject rejected');
check(YTForms\form_config(['notification_body'=>'{{all_fields}}{{all_fields}}'],$schema,$err)===null,'repeated all fields rejected');
$duplicate=$schema;$duplicate[1]['label']='Name';
check(YTForms\form_config($props,$duplicate,$err)===null,'ambiguous label rejected');
$old=$cfg;unset($old['notification_templates'],$old['notification_body']);
check(YTForms\read_token(YTForms\make_token($old))!==null,'old literal-subject token compatible');
check(YTForms\notification_subject("Hi\r\nBcc: spam@example.com")==='Hi Bcc: spam@example.com','subject newlines removed');
check(strlen(YTForms\notification_subject(str_repeat('é',300)))===400,'expanded subject safely bounded');
$err=null;
check(YTForms\mail_config(['redirect_enabled'=>true,'redirect_url'=>'https://elsewhere.example/'],$err)===null && strpos($err,'Redirect')!==false,'redirect-specific diagnosis');
$err=null;
check(YTForms\form_config(['confirmation_enabled'=>true,'confirmation_subject'=>'Thanks','confirmation_body'=>'Received'],YTForms\field_schema([$makeField('text','Name',true)]),$err)===null && strpos($err,'Required')!==false,'email-specific diagnosis');
foreach (['=1+1','+1','-1','@sum','  =1',"\ttext","\rtext",'＝1'] as $value) check(YTForms\csv_cell($value)==="'".$value,'CSV formula protection '.json_encode($value));
check(YTForms\csv_cell('Normal, "quoted"')==='Normal, "quoted"','ordinary cells unchanged');
$stream=fopen('php://temp','w+b');
$row=['id'=>1,'form_label'=>'=1+1','created_at'=>'2026-12-17','body'=>"Name: \"Klaas\",\nMessage: Hello",'expires_at'=>'2027-01-17','mail_status'=>'sent','confirmation_status'=>'disabled'];
YTForms\write_submissions_csv($stream,[$row]);rewind($stream);
check(fread($stream,3)==="\xEF\xBB\xBF",'CSV UTF-8 BOM');
$header=fgetcsv($stream,0,',','"','');$record=fgetcsv($stream,0,',','"','');
check(count($header)===7 && $header[6]==='Submission','CSV column headers');
check(count($record)===7 && $record[1]==="'=1+1" && $record[6]===$row['body'],'CSV round trip with quotes and newlines');
check(fgetcsv($stream,0,',','"','')===false,'single data row');fclose($stream);
define('ARRAY_A','ARRAY_A');
class ExportDB {
    public $prefix='wp_'; public $last_error=''; public $queries=[];
    public function esc_like($s){return $s;}
    public function prepare($sql,...$params){return [$sql,$params];}
    public function get_var($sql){return is_array($sql)?'wp_ytf_submissions':205;}
    public function get_results($sql,$format) {
        [$query,$params]=$sql; [$last,$max,$now]=$params;
        $this->queries[]=$params;
        $ret=[];
        for($i=$last+1;$i<=$max && count($ret)<100;$i++) {
            if ($i===4) continue; // expired row, omitted by query
            $ret[]=['id'=>$i];
        }
        return $ret;
    }
}
require __DIR__.'/../yt-forms/includes/storage.php';
$wpdb=new ExportDB();
$exported=iterator_to_array(YTForms\export_rows(),false);
check(count($exported)===204 && $exported[0]['id']===1 && end($exported)['id']===205 && count($wpdb->queries)===3,'batched export with expiry and snapshot bounds');
check($wpdb->queries[1][0]===101 && $wpdb->queries[2][0]===201 && $wpdb->queries[2][1]===205,'export cursor advances correctly');
class Denied extends Exception {}
function current_user_can($cap){return $GLOBALS['can_export']??false;}
function wp_die($message,$title='',$args=[]){throw new Denied($message);}
function check_admin_referer($action){throw new Denied('bad nonce');}
$_SERVER['REQUEST_METHOD']='POST';
try {YTForms\export_submissions_action();check(false,'non-admin export denied');}catch(Denied $e){check($e->getMessage()==='Not allowed.','non-admin export denied');}
$GLOBALS['can_export']=true;
$_SERVER['REQUEST_METHOD']='GET';
try {YTForms\export_submissions_action();check(false,'GET export denied');}catch(Denied $e){check($e->getMessage()==='Not allowed.','GET export denied');}
$_SERVER['REQUEST_METHOD']='POST';
try {YTForms\export_submissions_action();check(false,'invalid nonce denied');}catch(Denied $e){check($e->getMessage()==='bad nonce','invalid nonce denied');}
