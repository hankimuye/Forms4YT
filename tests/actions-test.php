<?php
require __DIR__.'/contact-test.php';
require __DIR__.'/../yt-forms/includes/storage.php';
define('HOUR_IN_SECONDS',3600);
function wp_next_scheduled($hook) { return $GLOBALS['scheduled']??false; }
function wp_schedule_event($time,$interval,$hook) { $GLOBALS['scheduled']=$time; return true; }
class FakeDB {
    public $prefix='wp_'; public $insert_id=0; public $rows=[]; public $fail=false; public $suppressed=false; public $failUpdate=false;
    public function suppress_errors($flag){$old=$this->suppressed;$this->suppressed=$flag;return $old;}
    public function esc_like($s){return $s;}
    public function prepare($sql,...$params){return [$sql,$params];}
    public function get_var($sql){return 'wp_ytf_submissions';}
    public function insert($table,$row,$format){if($this->fail)return false;$this->rows[++$this->insert_id]=$row;return 1;}
    public function update($table,$row,$where,$format,$whereFormat){if($this->failUpdate)return false;$this->rows[$where['id']]=array_merge($this->rows[$where['id']],$row);return 1;}
    public function query($sql){foreach($this->rows as $id=>$row)if($row['expires_at']<=$sql[1][0])unset($this->rows[$id]);return true;}
}
$wpdb=new FakeDB();
$GLOBALS['transients']=[]; $GLOBALS['mail_ok']=true;
$props=['confirmation_enabled'=>true,'confirmation_subject'=>'Received','confirmation_body'=>"Thanks\nWe will reply.",'storage_enabled'=>true,'retention_days'=>'7','redirect_enabled'=>true,'redirect_url'=>'https://example.com/thanks/?x=1#done'];
$cfg=YTForms\mail_config($props);
check($cfg!==null && $cfg['actions']['redirect']==='/thanks/?x=1#done','all actions configured and normalized');
foreach(['https://evil.example/','//evil.example/','/\\evil.example','javascript:alert(1)','https://example.com@evil.example/','https://example.com//evil.example','/a b',"/a\n"] as $bad) {
    // Whitespace at the boundary is intentionally trimmed; embedded newline is forbidden.
    if($bad==="/a\n") $bad="/a\nb";
    check(YTForms\safe_redirect_path($bad)===null,'unsafe redirect rejected: '.json_encode($bad));
}
check(YTForms\mail_config(array_replace($props,['redirect_url'=>'']))===null,'redirect must have a destination');
check(YTForms\mail_config(array_replace($props,['confirmation_subject'=>'']))===null,'confirmation subject required');
check(YTForms\mail_config(array_replace($props,['retention_days'=>4]))===null,'retention allowlist');
check(YTForms\form_config($props,YTForms\field_schema([$makeField('email','Email')]))===null,'confirmation requires a required email');
check(YTForms\form_config($props,YTForms\field_schema([$makeField('email','Email',true)]))!==null,'required email permits confirmation');
check(YTForms\read_token(YTForms\make_token($cfg))['actions']===$cfg['actions'],'actions authenticated in token');
$old=$cfg;unset($old['actions']);check(YTForms\read_token(YTForms\make_token($old))!==null,'legacy token accepted');
$result=YTForms\run_submission_actions($cfg,'Test','Body: message','visitor@example.com');
check($result===['code'=>'sent','redirect'=>'/thanks/?x=1#done'],'successful combined actions redirect');
check($GLOBALS['mail'][0]==='visitor@example.com' && $GLOBALS['mail'][1]==='Received' && $GLOBALS['mail'][2]==="Thanks\nWe will reply.",'confirmation fixed text and validated recipient');
check($wpdb->rows[1]['body']==='Body: message' && $wpdb->rows[1]['mail_status']==='sent' && $wpdb->rows[1]['confirmation_status']==='sent','stored submission statuses');
check(strtotime($wpdb->rows[1]['expires_at'])-strtotime($wpdb->rows[1]['created_at'])===7*DAY_IN_SECONDS,'retention at receipt');
check(isset($GLOBALS['scheduled']) && !$wpdb->suppressed,'cleanup scheduled and error handling restored');
$plain=YTForms\mail_config([]);
check(YTForms\run_submission_actions($plain,'Test','Text','visitor@example.com')===['code'=>'sent'] && count($wpdb->rows)===1,'storage disabled by default');
$wpdb->fail=true;$GLOBALS['mail']=[];
check(YTForms\run_submission_actions($cfg,'Test','Body','visitor@example.com')===['code'=>'storage'] && !$GLOBALS['mail'],'storage failure stops email');
$wpdb->fail=false;$GLOBALS['mail_ok']=false;
check(YTForms\run_submission_actions($plain,'Test','Body','visitor@example.com')===['code'=>'delivery'],'primary failure when not stored');
check(YTForms\run_submission_actions($cfg,'Test','Body','visitor@example.com')===['code'=>'partial'] && $wpdb->rows[2]['mail_status']==='failed' && $wpdb->rows[2]['confirmation_status']==='skipped','saved primary failure is partial');
$GLOBALS['mail_ok']=true;
YTForms\run_submission_actions($cfg,'Test','Body','visitor@example.com');
check(YTForms\run_submission_actions($cfg,'Test','Body','visitor@example.com')===['code'=>'partial'] && $wpdb->rows[4]['confirmation_status']==='rate','confirmation rate capped and redirect withheld');
$GLOBALS['mail_sequence']=[true,false];
check(YTForms\run_submission_actions($cfg,'Test','Body','failure@example.com')===['code'=>'partial'] && $wpdb->rows[5]['confirmation_status']==='failed','confirmation failure withheld redirect');
$wpdb->failUpdate=true;
check(YTForms\run_submission_actions($cfg,'Test','Body','other@example.com')===['code'=>'partial'],'status update failure does not invite resubmission');
$wpdb->rows[1]['expires_at']='2000-01-01 00:00:00'; YTForms\cleanup_submissions();
check(!isset($wpdb->rows[1]) && isset($wpdb->rows[2]),'cleanup removes only expired rows');
