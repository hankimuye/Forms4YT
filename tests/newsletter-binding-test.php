<?php
namespace YTForms;
/** Offline published-document and authorization lifecycle tests. No WP bootstrap, network or mail. */
if (PHP_SAPI!=='cli' || defined('ABSPATH')) exit(1);
define('ABSPATH',__DIR__.'/');
define('DAY_IN_SECONDS',86400);
define('ARRAY_A','ARRAY_A');
foreach (['contact','forms','newsletter','newsletter-admin'] as $file) {
    require_once __DIR__.'/../yt-forms/includes/'.$file.'.php';
}

const PAGE=37;
const KEY='1234567890abcdef1234567890abcdef';
const OTHER='9876543210abcdef9876543210abcdef';
const NEWS_RIGHTS=['yt_news_manage_audience','yt_news_review_consent'];

function check(bool $ok,string $label): void {
    if (!$ok) throw new \RuntimeException('FAIL '.$label);
    echo "PASS $label\n";
}
function is_ssl(): bool { return true; }
function is_multisite(): bool { return false; }
function is_admin(): bool { return false; }
function is_preview(): bool { return $GLOBALS['preview']; }
function is_customize_preview(): bool { return false; }
function is_singular($types): bool { return true; }
function wp_doing_ajax(): bool { return true; }
function get_queried_object_id(): int { return $GLOBALS['page']; }
function get_current_blog_id(): int { return $GLOBALS['site']; }
function get_current_user_id(): int { return $GLOBALS['actor']; }
function current_user_can($cap,...$args): bool { return user_can(get_current_user_id(),$cap,...$args); }
function user_can($id,$cap,...$args): bool {
    return in_array($id,[13,14],true) && !in_array($cap,$GLOBALS['missing'],true);
}
function time(): int { return $GLOBALS['now']; }
function home_url($path=''): string { return 'https://forms.example.org'.$path; }
function site_url($path=''): string { return home_url($path); }
function admin_url($path): string { return home_url('/wp-admin/'.$path); }
function wp_salt($name): string { return 'fixture-only-'.$name; }
function wp_json_encode($v) { return json_encode($v); }
function wp_unslash($v) { return stripslashes($v); }
function sanitize_text_field($v) { return trim(strip_tags($v)); }
function sanitize_textarea_field($v) { return trim(strip_tags($v)); }
function is_email($v) { return filter_var($v,FILTER_VALIDATE_EMAIL); }
function get_option($key,$fallback=false) { return $GLOBALS['store'][$key]??$fallback; }
function add_option($key,$value,$deprecated='',$autoload=false): bool {
    if (isset($GLOBALS['store'][$key])) return false;
    return update_option($key,$value,$autoload);
}
function update_option($key,$value,$autoload=false): bool {
    if ($GLOBALS['failWrite'] || $autoload!==false || get_option($key)===$value) return false;
    $GLOBALS['store'][$key]=$value;
    return true;
}
function delete_option($key): bool { unset($GLOBALS['store'][$key]); return true; }
function esc_html($v): string { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function esc_attr($v): string { return esc_html($v); }
function esc_url($v): string { return esc_html($v); }
function get_the_title($id): string { return 'Page <fixture>'; }
function submit_button($label,...$args): void { echo '<button>'.esc_html($label).'</button>'; }
function wp_nonce_field($scope): void { echo '<input name="_wpnonce" value="'.hash('sha256',$scope).'">'; }
function add_query_arg($args,$value,$path=''): string {
    if (is_array($args)) return $value.'?'.http_build_query($args);
    return $path.'&'.http_build_query([$args=>$value]);
}
final class Result extends \Exception {}
function wp_die($message,...$args): void { throw new Result('forbidden'); }
function wp_safe_redirect($to,$status): void {
    if ($status!==303) throw new \RuntimeException('Expected a post-redirect-get response');
    parse_str(parse_url($to,PHP_URL_QUERY),$params);
    throw new Result($params['result']);
}
function check_admin_referer($scope): void {
    if (($_POST['_wpnonce']??'')!==hash('sha256',$scope)) throw new Result('forbidden');
}

/** Supply only the exact post and option selected by the plugin. */
final class Documents {
    public $posts='wp_posts', $options='wp_options', $last_error='', $rows=[];
    public function prepare($sql,$arg): array { return [$sql,$arg]; }
    public function get_row($query,$type): ?array {
        [$sql,$id]=$query;
        foreach (["post_status='publish'","post_password=''","post_type IN ('page','post')","OCTET_LENGTH(post_content)"] as $guard) {
            if (strpos($sql,$guard)===false) throw new \RuntimeException('Missing post guard '.$guard);
        }
        return $this->rows[$id]??null;
    }
    public function get_var($query) { return get_option($query[1],null); }
}

final class NewsStub {
    public static $version=1, $active=true, $calls=[];
    public static function capability(): array { return ['contract'=>'yt-news-subscribe','version'=>self::$version]; }
    public static function catalog(): array {
        return self::$active?[['list'=>7,'version'=>3,'locale'=>'nl','notice_id'=>hash('sha256','notice'),
            'title'=>'Monthly','controller'=>'Desk','notice'=>'A & B']]:[];
    }
    public static function notice($list,$id): ?array {
        return $list===7 && $id===hash('sha256','notice')?(self::catalog()[0]??null):null;
    }
    public static function submit($command): string {
        if (!$command->current()) throw new \RuntimeException('Inactive command');
        self::$calls[]=$command;
        return 'received';
    }
}

function element(bool $mixed=false,string $key=KEY): array {
    $props=['newsletter_key'=>$key,'newsletter_target'=>'7:'.hash('sha256','notice'),
        'newsletter_mode'=>$mixed?'mixed':'subscribe','newsletter_email'=>'f1','newsletter_consent'=>'f2',
        'recipient'=>'contact@example.org','name'=>'Test form'];
    $children=[
        ['field_type'=>'email','label'=>'Address','required'=>true],
        ['field_type'=>'checkbox','label'=>'Subscribe','required'=>!$mixed],
    ];
    return ['type'=>'ytf_subscription','props'=>$props,'children'=>array_map(static function($props) {
        return ['type'=>'ytf_field','props'=>$props];
    },$children)];
}
function publish(array $nodes,int $id=PAGE,bool $comment=false): void {
    $json=json_encode(['type'=>'layout','children'=>$nodes]);
    $GLOBALS['wpdb']->rows[$id]=['post_content'=>$comment?'<p>Fallback</p><!-- '.$json.' -->':$json,
        'post_modified_gmt'=>'2026-12-23 11:00:00'];
}
function render(array $form,bool $preview=false): ?array {
    $error=null;
    $schema=field_schema(json_decode(json_encode($form['children'])),$error);
    return $schema ? newsletter_render($form['props'],$schema,$preview,$error) : null;
}
function change(string $op,string $review,bool $ack=true,bool $nonce=true): string {
    $_POST=['document'=>(string)PAGE,'instance'=>KEY,'operation'=>$op,'review'=>$review];
    if ($ack) $_POST['approve']='yes';
    if ($nonce) $_POST['_wpnonce']=hash('sha256','ytf-news-'.$op.'-'.PAGE.'-'.KEY.'-'.$review);
    try { newsletter_change(); } catch (Result $e) { return $e->getMessage(); }
    throw new \RuntimeException('Missing admin response');
}
function approval(): array {
    $review=newsletter_review(PAGE,KEY);
    if (!$review || !newsletter_authorize(PAGE,KEY,$review['review'])) throw new \RuntimeException('Missing approval');
    return newsletter_entry(KEY);
}

$wpdb=new Documents();
$actor=13;
$now=1800000000;
$site=1;
$page=PAGE;
$missing=$store=[];
$failWrite=$preview=false;
$_SERVER['REQUEST_METHOD']='POST';
$form=element();
publish([$form],PAGE,true);
check(!newsletter_peer() && newsletter_options()===[] && !newsletter_review(PAGE,KEY) && !render($form),
    'A missing News plugin leaves the standalone form unavailable');
class_alias(NewsStub::class,'YTNews\\FormsSignup');
NewsStub::$version=2;
check(!newsletter_peer() && newsletter_options()===[],'An unsupported bridge cannot enumerate lists');
NewsStub::$version=1;
check(newsletter_peer() && count(newsletter_options())===1,'A compatible peer loaded later supplies editor choices');
check(render($form,true)['token']==='' && !render($form) && !$store,'Preview and publication alone cannot issue a visitor token');
$first=newsletter_review(PAGE,KEY);
check($first && !$first['active'] && $first['plan']['notice']['list']===7 && !$store,
    'Review reads the unique layout comment without writing a binding');
$_GET=['document'=>(string)PAGE];
ob_start(); newsletter_settings(); $html=ob_get_clean();
check(strpos($html,'Page &lt;fixture&gt;')!==false && strpos($html,'A &amp; B')!==false
    && strpos($html,'Address (f1)')!==false && strpos($html,'Subscribe (f2)')!==false
    && strpos($html,'required name="approve"')!==false && strpos($html,'checked')===false && !$store,
    'The approval screen escapes the notice and shows the field mapping with an unchecked control');
$review=$first['review'];
$_SERVER['REQUEST_METHOD']='GET';
check(change('authorize',$review)==='forbidden' && !$store,'An admin GET cannot authorize a form');
$_SERVER['REQUEST_METHOD']='POST';
check(change('authorize',$review,true,false)==='forbidden' && !$store,'Authorization requires its scoped nonce');
check(change('authorize',$review,false)==='changed' && !$store,'Authorization requires a deliberate acknowledgement');
check(!newsletter_authorize(PAGE,KEY,str_repeat('0',64)) && !$store,'A forged review cannot authorize a form');
$actor=14;
check(!newsletter_authorize(PAGE,KEY,$review) && !$store,'Another administrator cannot reuse this review');
$actor=13;
$failWrite=true;
check(!newsletter_authorize(PAGE,KEY,$review) && !render($form),'A failed registry write cannot activate a form');
$failWrite=false;
$original=$wpdb->rows[PAGE];
$wpdb->rows[PAGE]['post_modified_gmt']='2026-12-23 11:01:00';
check(!newsletter_authorize(PAGE,KEY,$review),'Saving the page after review requires a new review');
$wpdb->rows[PAGE]=$original;
check(change('authorize',$review)==='saved' && newsletter_review(PAGE,KEY)['active'],'Matching review and approval enable the published instance');
$entry=newsletter_entry(KEY);
$token=render($form)['token'];
check(!newsletter_authorize(PAGE,KEY,$review) && newsletter_entry(KEY)===$entry,'Reposting a consumed review preserves the active revision');
check(newsletter_resolve($token)['notice']['list']===7 && strpos($token,'@')===false && strpos($token,'Monthly')===false,
    'An authorized page token resolves its approved list without publishing contact details');
check(!newsletter_resolve('legacy') && !newsletter_resolve(substr($token,0,-1).($token[-1]==='0'?'1':'0')),
    'Malformed or edited visitor tokens cannot resolve');
$preview=true;
check(!render($form),'A WordPress preview cannot issue a real form token');
$preview=false;
$site=2;
check(!newsletter_resolve($token) && !newsletter_entry(KEY),'A copied site cannot reuse the token or registry');
$site=1;
$now+=DAY_IN_SECONDS;
check(!newsletter_resolve($token),'Visitor tokens expire at the exact day boundary');
$now-=DAY_IN_SECONDS;
$name=newsletter_option(KEY);
$signed=$store[$name];
$store[$name]=json_encode(['owner'=>14]+$entry);
check(!newsletter_entry(KEY) && !newsletter_resolve($token),'Tampering with a registry entry invalidates it');
$store[$name]=$signed;
foreach (array_merge(['manage_options','edit_theme_options','edit_post'],NEWS_RIGHTS) as $right) {
    $missing=[$right];
    check(!newsletter_review(PAGE,KEY) && !newsletter_resolve($token),'The form requires the current approval right '.$right);
}
$missing=[];
NewsStub::$active=false;
check(!newsletter_review(PAGE,KEY) && !newsletter_resolve($token),'A withdrawn notice invalidates cached standalone HTML');
NewsStub::$active=true;
publish([$form],PAGE+1);
$page=PAGE+1;
check(!newsletter_review($page,KEY) && !render($form),'A copied post cannot reuse the original instance');
$page=PAGE;
publish([$form,$form]);
check(!newsletter_document(PAGE) && !newsletter_resolve($token),'Two copies of an instance on one page fail closed');
publish([$form,element(false,OTHER)]);
check(count(newsletter_document(PAGE)['nodes'])===2 && !newsletter_resolve($token),
    'Distinct instances can coexist but old tokens become stale when the page changes');
$wpdb->rows[PAGE]=$original;
$wpdb->rows[PAGE]['post_content'].=$original['post_content'];
check(!newsletter_document(PAGE),'Two layout comments are ambiguous');
foreach (['disabled','dynamic','reordered','renamed','required','type','mapping','notice'] as $case) {
    $changed=$form;
    switch ($case) {
        case 'disabled': $changed['props']['status']='disabled'; break;
        case 'dynamic': $changed['props']['source']='unverified'; break;
        case 'reordered': $changed['children']=array_reverse($changed['children']); break;
        case 'renamed': $changed['children'][0]['props']['label']='New address'; break;
        case 'required': $changed['children'][1]['props']['required']=false; break;
        case 'type': $changed['children'][0]['props']['field_type']='text'; break;
        case 'mapping': $changed['props']['newsletter_email']='f2'; break;
        case 'notice': $changed['props']['newsletter_target']='7:'.str_repeat('e',64); break;
    }
    publish([$changed]);
    $r=newsletter_review(PAGE,KEY);
    check(!newsletter_resolve($token) && (!$r || !$r['active']) && ($case==='renamed' || !$r),
        'A saved change blocks the old authorization: '.$case);
}
$wpdb->rows[PAGE]=$original;
unset($wpdb->rows[PAGE]);
check(!newsletter_resolve($token),'A missing published source cannot resolve');
$wpdb->rows[PAGE]=$original;
$next=approval();
check($next['revision']!==$entry['revision'] && !newsletter_resolve($token) && !newsletter_revoke(PAGE,KEY,$entry['revision']),
    'New approval rotates the visitor token and invalidates older revoke requests');
$nextToken=render($form)['token'];
check(!newsletter_revoke(PAGE+1,KEY,$next['revision']),'Revocation must target the approved document');
check(change('revoke',$next['revision'])==='saved' && !newsletter_resolve($nextToken) && !render($form),
    'Revoking the current revision invalidates cached visitor tokens immediately');
check(!newsletter_authorize(PAGE,KEY,$review),'An old administrator review cannot reactivate a revoked form');

$mixed=element(true);
publish([$mixed]);
approval();
$mixedToken=render($mixed)['token'];
foreach (NEWS_RIGHTS as $right) {
    $missing=[$right];
    $remaining=newsletter_resolve($mixedToken);
    check($remaining && $remaining['notice']===null && $remaining['config']['recipient']==='contact@example.org',
        'Contact stays available when the approver loses '.$right);
}
$missing=[];
NewsStub::$version=2;
$remaining=newsletter_resolve($mixedToken);
check($remaining && $remaining['notice']===null && !newsletter_review(PAGE,KEY),
    'Unavailable News integration leaves ordinary mixed-mode contact available');
NewsStub::$version=1;
NewsStub::$active=false;
check(newsletter_resolve($mixedToken)['notice']===null,'An unavailable list disables only the optional subscription');
$withoutNotice=render($mixed)['token'];
NewsStub::$active=true;
check(newsletter_resolve($withoutNotice)['notice']===null && newsletter_resolve($mixedToken)['notice']!==null,
    'A contact-only render cannot gain consent authority after the notice becomes available');
$missing=['edit_post'];
check(!newsletter_resolve($mixedToken),'A missing page editor right disables the whole mixed form');
$missing=[];
$wpdb->rows[PAGE]['post_modified_gmt']='2026-12-23 11:03:00';
check(!newsletter_resolve($mixedToken),'A stale mixed form cannot reuse cached contact settings');
check(!NewsStub::$calls,'Rendering, reviewing, authorizing and resolving never call subscriber admission');
