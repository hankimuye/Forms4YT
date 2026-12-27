<?php
declare(strict_types=1);
namespace YTForms;
// Continue forms-upgrade.php after genuine cached form tokens have been read.
if (PHP_SAPI!=='cli' || !defined('ABSPATH') || !isset($tokens,$ticket)) exit(2);
require $dir.'/includes/newsletter-submit.php';
function supports_theme(): bool { return true; }
function wp_unslash($s) { return stripslashes($s); }
function get_transient($key) { return $GLOBALS['transients'][$key]??false; }
function set_transient($key,$value,$ttl) { $GLOBALS['transients'][$key]=$value; return true; }
function wp_mail($recipient,...$args): bool { $GLOBALS['recorded'][]=$recipient; return true; }
class FixtureReply extends \Exception {}
function wp_send_json_error($data,$status): void { throw new FixtureReply($data['code'],$status); }
function wp_send_json_success($data): void { throw new FixtureReply($data['code'],200); }
function response(string $handler,string $token,array $input): array {
    $_POST=['token'=>$token,'website'=>'']+$input;
    try { $handler(); } catch (FixtureReply $r) { return [$r->getCode(),$r->getMessage()]; }
    throw new \RuntimeException('Missing endpoint reply');
}
$clock=1800000010;
$site=1;
$_FILES=$recorded=$transients=[];
$_SERVER=['REQUEST_METHOD'=>'POST','REMOTE_ADDR'=>'192.0.2.5'];
$contact=['name'=>'Reader','email'=>'reader@example.org','message'=>'Test','consent'=>'1'];
$custom=['ytf_fields'=>['f1'=>'reader@example.org']];
$checked=['action'=>'ytf_subscription','ytf_fields'=>['f1'=>'reader@example.org','f2'=>'1']];
foreach (['contact'=>'submit_contact','custom'=>'submit_form'] as $name=>$method) {
    $handler=__NAMESPACE__.'\\'.$method;
    $fields=$name==='contact'?$contact:$custom;
    verify(response($handler,$tokens[$name],$fields)===[200,'sent'],"Cached $name submission works after the upgrade");
    verify(response(__NAMESPACE__.'\\submit_newsletter',$tokens[$name],$checked)===[403,'token'],
        "Checked newsletter fields cannot upgrade a cached $name request");
    verify(response($handler,$ticket,$fields)===[403,'token'],"Newsletter ticket rejected by the $name route");
}
verify($recorded===['desk@example.org','desk@example.org'],'Only the two legitimate contacts reach the local recorder');
