<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

/** Only this short-lived object can ask News to stage an affirmative, validated choice. */
final class NewsletterRequest {
    private const CAPABILITY = ['contract'=>'yt-news-subscribe','version'=>1];
    private static $active;
    private $data;
    private $plan;
    private function __construct(array $plan,string $email) {
        $this->plan=$plan;
        $notice=$plan['notice'];
        $this->data=['site'=>get_current_blog_id(),'list'=>$notice['list'],'version'=>$notice['version'],
            'locale'=>$notice['locale'],'notice_id'=>$notice['notice_id'],'binding'=>$plan['binding'],
            'revision'=>$plan['revision'],'email'=>$email,'consent'=>true,'mode'=>$plan['mode']];
        // Cached HTML is shared. Distinguish mailboxes while keeping a replay of
        // the same checked choice on the same signed page idempotent.
        $this->data['request']=newsletter_sign(['request',$plan['token'],$this->data]);
    }
    private function __clone() {}
    public static function capability(): array { return self::CAPABILITY; }
    public function projection(): array { return self::$active===$this?$this->data:[]; }
    public function current(): bool {
        if (self::$active!==$this || !wp_doing_ajax() || !is_ssl() || is_multisite()
            || ($_SERVER['REQUEST_METHOD']??'')!=='POST' || post_string('action')!=='ytf_subscription'
            || !hash_equals($this->plan['token'],post_string('token')??'')) return false;
        $current=newsletter_authority($this->plan['page'],$this->plan['key'],true);
        return $current && newsletter_approver($current['owner'],$current['page']) && $current['binding']===$this->plan['binding']
            && $current['revision']===$this->plan['revision'] && $this->plan['expires']>time();
    }
    public static function deliver(array $plan,string $email): string {
        if (self::$active || empty($plan['notice']) || !newsletter_peer()) return 'unavailable';
        try {
            $fresh=newsletter_resolve($plan['token']);
            if (!$fresh || $fresh!==$plan || !is_email($email)) return 'unavailable';
            $command=new self($fresh,$email);
            self::$active=$command;
            if (!$command->current()) return 'unavailable';
            $result=\YTNews\FormsSignup::submit($command);
            return in_array($result,['received','invalid','unavailable','uncertain'],true)?$result:'uncertain';
        } catch (\Throwable $e) { return 'uncertain'; }
        finally { self::$active=null; }
    }
}

function newsletter_peer(): bool {
    try {
        return is_ssl() && !is_multisite() && class_exists('YTNews\\FormsSignup',false)
            && is_callable(['YTNews\\FormsSignup','capability']) && is_callable(['YTNews\\FormsSignup','catalog'])
            && is_callable(['YTNews\\FormsSignup','notice']) && is_callable(['YTNews\\FormsSignup','submit'])
            && \YTNews\FormsSignup::capability()===NewsletterRequest::capability();
    } catch (\Throwable $e) { return false; }
}

function newsletter_options(): array {
    $options=[];
    if (!newsletter_peer() || !current_user_can('manage_options') || !current_user_can('edit_theme_options')) return [];
    try {
        foreach (\YTNews\FormsSignup::catalog() as $n) {
            $label=$n['title'].' (#'.$n['list'].', v'.$n['version'].', '.$n['locale'].')';
            $options[$label]=$n['list'].':'.$n['notice_id'];
        }
    } catch (\Throwable $e) { return []; }
    return $options;
}

function newsletter_sign(array $values): string {
    return hash_hmac('sha256',serialize(['ytf-news-v1',get_current_blog_id(),home_url('/'),site_url('/'),$values]),wp_salt('auth'));
}

function newsletter_instance($value): bool {
    return is_string($value) && preg_match('/\A[a-f0-9]{32}\z/',$value)===1;
}

/** Normalize a saved mapping. Sender, address and action identities cannot come from a visitor. */
function newsletter_plan(array $props,array $fields,?string &$error): ?array {
    $mode=$props['newsletter_mode']??'subscribe';
    $email=$props['newsletter_email']??'f1';
    $consent=$props['newsletter_consent']??'f2';
    $key=$props['newsletter_key']??null;
    $target=$props['newsletter_target']??null;
    $input=input_fields($fields);
    $map=array_column($input,null,'id');
    if (!newsletter_instance($key) || !is_string($target)
        || !preg_match('/\A([1-9][0-9]{0,17}):([0-9a-f]{64})\z/',$target,$match)
        || !in_array($mode,['subscribe','mixed'],true) || !is_string($email) || !is_string($consent)
        || ($map[$email]['type']??null)!=='email' || !$map[$email]['required'] || isset($map[$email]['condition'])
        || ($map[$consent]['type']??null)!=='checkbox' || $map[$consent]['required']!==($mode==='subscribe')
        || isset($map[$consent]['condition']) || ($mode==='subscribe' && count($input)!==2)) {
        $error=visitor_text('Choose a current list and map a required email and a separate newsletter checkbox. Check the mode and field positions.');
        return null;
    }
    if ($mode==='mixed') {
        $config=form_config($props+['mail_subject'=>'Website form submission'],$fields,$error);
    } else {
        $actions=submission_actions_config(['spam_mode'=>$props['spam_mode']??'standard','name'=>'Newsletter'],$error);
        $config=$actions?['kind'=>'form','fields'=>$input,'actions'=>$actions]:null;
    }
    if (!$config || !valid_form_token($config)) return null;
    $notice=null;
    if (newsletter_peer()) {
        try { $notice=\YTNews\FormsSignup::notice((int)$match[1],$match[2]); } catch (\Throwable $e) {}
    }
    if (!$notice && $mode==='subscribe') {
        $error=visitor_text('This subscription form is unavailable. Please contact the site owner.');
        return null;
    }
    $shape=newsletter_sign(['schema',$mode,$email,$consent,$key,$target,$fields,$config]);
    return compact('config','notice','key','email','consent','mode','shape');
}

/** Inspect only one published, password-free singular WordPress document. */
function newsletter_document(int $page,bool $lock=false): ?array {
    global $wpdb;
    if ($page<1 || !is_ssl() || is_multisite()) return null;
    $row=$wpdb->get_row($wpdb->prepare("SELECT post_content,post_modified_gmt FROM {$wpdb->posts}
        WHERE ID=%d AND post_status='publish' AND post_password='' AND post_type IN ('page','post')
        AND OCTET_LENGTH(post_content)<=4194304".($lock?' LOCK IN SHARE MODE':''),$page),ARRAY_A);
    if (!is_array($row) || $wpdb->last_error!=='' || !is_string($row['post_content'])) return null;
    // Match YOOtheme's collision marker byte for byte, before trimming the layout.
    // This is only a concurrency check. Approval always requires the signed registry.
    $content_hash=md5($row['post_content']);
    $raw=trim($row['post_content']);
    $source=newsletter_sign(['page',$page,$row['post_modified_gmt'],$raw]);
    // WordPress stores the YOOtheme layout as JSON, often in an HTML comment.
    // Ignore the generated fallback markup outside the unique layout comment.
    $decode=static function($json) {
        $tree=json_decode($json,false,72);
        return is_object($tree) && ($tree->type??'')==='layout' && is_array($tree->children??null)?$tree:null;
    };
    $layout=$decode($raw);
    if (!$layout) {
        $offset=0; $seen=0;
        while (($start=strpos($raw,'<!--',$offset))!==false) {
            if (++$seen>256) return null;
            $end=strpos($raw,'-->',$start+4);
            if ($end===false) return null;
            $candidate=$decode(trim(substr($raw,$start+4,$end-$start-4)));
            if ($candidate) {
                if ($layout) return null;
                $layout=$candidate;
            }
            $offset=$end+3;
        }
    }
    if (!$layout) return null;
    $nodes=[]; $count=0;
    $scan=static function($item,$path,bool $visible) use (&$scan,&$count,&$nodes) {
        if (!is_object($item) || ++$count>4096 || !is_string($item->type??null)
            || !is_array($item->children??[])) return false;
        $props=(array)($item->props??[]);
        $visible=$visible && ($props['status']??'')!=='disabled' && empty($item->source)
            && empty($props['source']) && empty($props['dynamic']);
        if ($item->type==='ytf_subscription') {
            $key=$props['newsletter_key']??'';
            if (!newsletter_instance($key) || isset($nodes[$key])) return false;
            foreach (($item->children??[]) as $field) {
                $attributes=(array)($field->props??[]);
                if (!empty($field->source) || !empty($attributes['source']) || !empty($attributes['dynamic'])
                    || !empty($field->children)) $visible=false;
            }
            $nodes[$key]=['props'=>$props,'children'=>$item->children??[],'path'=>$path,'visible'=>$visible];
        }
        foreach (($item->children??[]) as $i=>$child) if (!$scan($child,$path.'.'.$i,$visible)) return false;
        return true;
    };
    return $scan($layout,'0',true)?compact('page','source','content_hash','nodes'):null;
}

function newsletter_saved(array $node,?string &$error): ?array {
    if (!$node['visible']) return null;
    $fields=field_schema($node['children'],$error);
    if (!$fields) return null;
    $plan=newsletter_plan($node['props'],$fields,$error);
    if (!$plan) return null;
    $labels=array_column($fields,'label','id');
    return $plan+['email_label'=>$labels[$plan['email']],'consent_label'=>$labels[$plan['consent']]];
}

function newsletter_option(string $key): string { return 'ytf_subscription_v1_'.$key; }

/** Read the current, signed registry entry directly so a stale object cache cannot authorize a send. */
function newsletter_entry(string $key,bool $lock=false): ?array {
    global $wpdb;
    if (!newsletter_instance($key)) return null;
    $raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s".
        ($lock?' LOCK IN SHARE MODE':''),newsletter_option($key)));
    if ($wpdb->last_error!=='' || !is_string($raw) || strlen($raw)>2048) return null;
    $r=json_decode($raw,true,4);
    if (!is_array($r) || array_keys($r)!==['page','key','source','path','shape','owner','binding','revision']) return null;
    $revision=array_pop($r);
    if ($r['key']!==$key || !is_int($r['page']) || !is_int($r['owner']) || !is_string($revision)
        || !hash_equals(newsletter_sign(['approval',$r]),$revision)) return null;
    return $r+['revision'=>$revision];
}

function newsletter_page_owner(int $owner,int $page): bool {
    return $owner>0 && user_can($owner,'manage_options') && user_can($owner,'edit_theme_options')
        && user_can($owner,'edit_post',$page);
}

function newsletter_approver(int $owner,int $page): bool {
    return newsletter_page_owner($owner,$page) && user_can($owner,'yt_news_manage_audience')
        && user_can($owner,'yt_news_review_consent');
}

/** An editor connection follows its unique form across unrelated edits on this page.
 * Keep the target separate so a field edit can never approve a different list or notice. */
function newsletter_choice_scope(int $page,string $key,string $target): string {
    return 'choice-v1:'.newsletter_sign(['target',$page,$key,$target]).':';
}

function newsletter_choice_source(int $page,string $key,array $node): string {
    $target=$node['props']['newsletter_target']??null;
    if (!is_string($target) || ($node['props']['newsletter_mode']??'subscribe')!=='subscribe') return '';
    return newsletter_choice_scope($page,$key,$target).newsletter_sign(['form',$page,$key,$node['props'],$node['children']]);
}

function newsletter_source_matches(array $entry,array $document,array $node): bool {
    if (!$node['visible'] || !$entry['owner'] || !$entry['source']) return false;
    // Existing RC1 and manually reviewed contact forms retain the original, stricter approval.
    if ($document['source']===$entry['source'] && $node['path']===$entry['path']) return true;
    return hash_equals($entry['source'],newsletter_choice_source($document['page'],$entry['key'],$node));
}

function newsletter_authority(int $page,string $key,bool $lock=false): ?array {
    $entry=newsletter_entry($key,$lock);
    if (!$entry || $entry['page']!==$page || !newsletter_page_owner($entry['owner'],$page)) return null;
    $document=newsletter_document($page,$lock);
    $node=$document['nodes'][$key]??null;
    if (!$node || !newsletter_source_matches($entry,$document,$node)) return null;
    return $entry+['node'=>$node];
}

function newsletter_active_plan(int $page,string $key): ?array {
    $entry=newsletter_authority($page,$key);
    $error=null;
    if (!$entry || !($plan=newsletter_saved($entry['node'],$error)) || $plan['shape']!==$entry['shape']) return null;
    if (!newsletter_approver($entry['owner'],$page)) {
        if ($plan['mode']!=='mixed') return null;
        $plan['notice']=null;
    }
    return $plan+['page'=>$page,'binding'=>$entry['binding'],'revision'=>$entry['revision']];
}

/** No PII, routing details, list or configuration in the public page token. */
function newsletter_token(array $plan): string {
    $body=implode('.', ['ytfn1',$plan['page'],$plan['key'],$plan['revision'],time()+DAY_IN_SECONDS,($plan['notice']?'1':'0'),bin2hex(random_bytes(16))]);
    return $body.'.'.newsletter_sign(['render',$body]);
}

function newsletter_resolve(string $token): ?array {
    if (strlen($token)>320 || !preg_match('/\A(ytfn1\.([1-9][0-9]{0,17})\.([0-9a-f]{32})\.([0-9a-f]{64})\.([0-9]{10})\.([01])\.[0-9a-f]{32})\.([0-9a-f]{64})\z/',$token,$m)
        || (int)$m[5]<=time() || (int)$m[5]>time()+DAY_IN_SECONDS
        || !hash_equals(newsletter_sign(['render',$m[1]]),$m[7])) return null;
    $plan=newsletter_active_plan((int)$m[2],$m[3]);
    if (!$plan || !hash_equals($plan['revision'],$m[4])) return null;
    // A cached contact-only render cannot acquire an opt-in it never displayed.
    if ($m[6]==='0') {
        if ($plan['mode']!=='mixed') return null;
        $plan['notice']=null;
    }
    return $plan+['token'=>$token,'expires'=>(int)$m[5]];
}

function newsletter_render(array $props,array $fields,bool $preview,?string &$error): ?array {
    try {
        $plan=newsletter_plan($props,$fields,$error);
        if (!$plan) return null;
        if ($preview) return $plan+['token'=>''];
        if (is_admin() || is_preview() || is_customize_preview() || !is_singular(['post','page'])) return null;
        $saved=newsletter_active_plan((int)get_queried_object_id(),$plan['key']);
        if (!$saved || !hash_equals($saved['shape'],$plan['shape'])) return null;
        return $saved+['token'=>newsletter_token($saved)];
    } catch (\Throwable $e) { return null; }
}
