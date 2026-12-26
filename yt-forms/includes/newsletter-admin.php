<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

/** Issue a review of the current saved document and the prior registry generation. */
function newsletter_review(int $page,string $key): ?array {
    $owner=(int)get_current_user_id();
    if (!newsletter_instance($key) || !newsletter_approver($owner,$page) || !newsletter_peer()) return null;
    $document=newsletter_document($page);
    $node=$document['nodes'][$key]??null;
    $error=null;
    if (!$node || !($plan=newsletter_saved($node,$error)) || !$plan['notice']) return null;
    $previous=newsletter_entry($key);
    if ($previous && $previous['page']!==$page) return null;
    $proposal=['page'=>$page,'key'=>$key,'source'=>$document['source'],'path'=>$node['path'],
        'shape'=>$plan['shape'],'owner'=>$owner];
    $review=newsletter_sign(['review',$proposal,$previous['revision']??'']);
    $active=$previous && newsletter_source_matches($previous,$document,$node) && $previous['shape']===$plan['shape']
        && newsletter_approver($previous['owner'],$page);
    return compact('review','proposal','active','plan');
}

/** Called only after an authorized editor has saved a deliberate list choice or edited a connected form. */
function newsletter_activate_choice(array $document,string $key,string $target,int $owner,bool $refresh=false): bool {
    $page=$document['page'];
    $node=$document['nodes'][$key]??null;
    if (!$node || !$node['visible'] || $owner!==(int)get_current_user_id()
        || ($node['props']['newsletter_mode']??'subscribe')!=='subscribe'
        || ($node['props']['newsletter_target']??null)!==$target) return false;
    $record=newsletter_review($page,$key);
    if (!$record || $record['proposal']['source']!==$document['source']) return false;
    $previous=newsletter_entry($key);
    if ($previous && (!$previous['owner'] || $previous['page']!==$page)) return false;
    if ($refresh && (!$previous || strpos($previous['source'],newsletter_choice_scope($page,$key,$target))!==0)) return false;
    $source=newsletter_choice_source($page,$key,$node);
    if (!$source) return false;
    if ($record['active'] && $previous && $previous['source']===$source) return true;
    return newsletter_authorize($page,$key,$record['review'],$source);
}

/** Compare the prior signed generation in the write, so a concurrent disable always wins. */
function newsletter_write_choice(string $name,string $encoded,?array $previous): bool {
    global $wpdb;
    if ($previous) {
        $sql=$wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s
            WHERE option_name=%s AND BINARY option_value=%s",$encoded,$name,wp_json_encode($previous));
    } else {
        $sql=$wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload)
            VALUES (%s,%s,'no')",$name,$encoded);
    }
    if ($wpdb->query($sql)!==1) return false;
    wp_cache_delete($name,'options');
    if (!$previous) wp_cache_delete('notoptions','options');
    return true;
}

function newsletter_authorize(int $page,string $key,string $review,string $choiceSource=''): bool {
    $record=newsletter_review($page,$key);
    if (!$record || !hash_equals($record['review'],$review)) return false;
    $entry=$record['proposal'];
    if ($choiceSource!=='') $entry['source']=$choiceSource;
    $entry['binding']=bin2hex(random_bytes(32));
    $entry['revision']=newsletter_sign(['approval',$entry]);
    $name=newsletter_option($key);
    $encoded=wp_json_encode($entry);
    if (!is_string($encoded)) return false;
    $previous=newsletter_entry($key);
    if (($previous && $previous['page']!==$page)
        || !hash_equals(newsletter_sign(['review',$record['proposal'],$previous['revision']??'']),$review)) return false;
    if ($choiceSource!=='') {
        if (($previous && !$previous['owner']) || !newsletter_write_choice($name,$encoded,$previous)) return false;
    } elseif ($previous) {
        if (!update_option($name,$encoded,false)) return false;
    } elseif (!add_option($name,$encoded,'',false)) return false;
    update_option('ytf_newsletter_enabled_v1',1,false);
    $fresh=newsletter_active_plan($page,$key);
    return $fresh && $fresh['binding']===$entry['binding'] && $fresh['notice']===$record['plan']['notice'];
}

function newsletter_revoke(int $page,string $key,string $revision): bool {
    $entry=newsletter_entry($key);
    if (!$entry || !$entry['owner'] || $entry['page']!==$page || !current_user_can('manage_options')
        || !hash_equals($entry['revision'],$revision)) return false;
    // Keep a new generation so an outstanding pre-approval POST cannot re-enable a revoked form.
    unset($entry['revision']);
    $entry['source']='';
    $entry['owner']=0;
    $entry['binding']=bin2hex(random_bytes(32));
    $entry['revision']=newsletter_sign(['approval',$entry]);
    $encoded=wp_json_encode($entry);
    return is_string($encoded) && update_option(newsletter_option($key),$encoded,false)
        && newsletter_entry($key)===$entry;
}

function newsletter_settings_link(int $page): string {
    return add_query_arg(['page'=>'ytf-newsletter','document'=>$page],admin_url('options-general.php'));
}

function newsletter_change(): void {
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || !current_user_can('manage_options')
        || !is_ssl() || is_multisite()) wp_die(esc_html(visitor_text('Permission denied.')),'',['response'=>403]);
    $page=(int)post_string('document');
    $key=post_string('instance')??'';
    $action=post_string('operation')??'';
    $revision=post_string('review')??'';
    check_admin_referer('ytf-news-'.$action.'-'.$page.'-'.$key.'-'.$revision);
    $ok=false;
    try {
        if ($action==='authorize' && post_string('approve')==='yes') $ok=newsletter_authorize($page,$key,$revision);
        if ($action==='revoke') $ok=newsletter_revoke($page,$key,$revision);
    } catch (\Throwable $e) { $ok=false; }
    wp_safe_redirect(add_query_arg('result',$ok?'saved':'changed',newsletter_settings_link($page)),303);
    exit;
}

function newsletter_control(int $page,string $key,string $revision,string $action): void {
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    foreach (['action'=>'ytf_newsletter_change','document'=>$page,'instance'=>$key,
        'review'=>$revision,'operation'=>$action] as $name=>$value) {
        echo '<input type="hidden" name="'.esc_attr($name).'" value="'.esc_attr((string)$value).'">';
    }
    wp_nonce_field('ytf-news-'.$action.'-'.$page.'-'.$key.'-'.$revision);
    if ($action==='authorize') {
        echo '<p><label><input type="checkbox" required name="approve" value="yes"> '
            .esc_html(visitor_text('I approve this published form, the field mapping and the current subscription notice.')).'</label></p>';
        submit_button(visitor_text('Authorize form'),'primary','submit',false);
    } else submit_button(visitor_text('Disable form'),'secondary','submit',false);
    echo '</form>';
}

function newsletter_settings(): void {
    if (!current_user_can('manage_options')) return;
    $id=$_GET['document']??'';
    $page=is_string($id) && ctype_digit($id)?(int)$id:0;
    echo '<div class="wrap"><h1>'.esc_html(visitor_text('Newsletter forms')).'</h1>';
    if (isset($_GET['result'])) {
        $ok=$_GET['result']==='saved';
        echo '<div class="notice '.($ok?'notice-success':'notice-warning').'"><p>'
            .esc_html($ok?visitor_text('The form setting was saved.'):visitor_text('The form changed or is unavailable. Review the published form again.')).'</p></div>';
    }
    echo '<p>'.esc_html(visitor_text('For newsletter signups, choose a list and save the published page in YOOtheme. Use this screen to disable or restore a form, or to review a combined contact and newsletter form.')).'</p>'
        .'<form method="get"><input type="hidden" name="page" value="ytf-newsletter"><label>'
        .esc_html(visitor_text('Page or post ID')).' <input type="number" name="document" min="1" required value="'.esc_attr($page?(string)$page:'').'"></label> ';
    submit_button(visitor_text('Review published forms'),'secondary','submit',false);
    echo '</form>';
    if ($page && current_user_can('edit_post',$page)) {
        $document=newsletter_document($page);
        if (empty($document['nodes'])) {
            echo '<p>'.esc_html(visitor_text('No unique newsletter forms found. Check the page ID and publication status. Replace duplicated forms with new presets.')).'</p>';
        }
        foreach (($document['nodes']??[]) as $key=>$node) {
            $key=(string)$key;
            $r=newsletter_review($page,$key);
            $old=newsletter_entry($key);
            echo '<section class="card" style="max-width:48rem"><h2>'.esc_html(get_the_title($page)).' · '.esc_html($node['path']).'</h2>';
            if (!$r) {
                echo '<p>'.esc_html(visitor_text('Check YT News, your permissions, the current notice and the field mapping. A copied form needs a new preset.')).'</p>';
            } else {
                $plan=$r['plan'];
                $n=$plan['notice'];
                echo '<p><strong>'.esc_html($n['title']).'</strong> · '.esc_html($n['controller']).' · '.esc_html($n['locale']).' · v'.(int)$n['version'].'</p>'
                    .'<blockquote style="white-space:pre-wrap">'.esc_html($n['notice']).'</blockquote>'
                    .'<p>'.esc_html($plan['mode']==='subscribe'?visitor_text('Newsletter subscription only'):visitor_text('Contact with optional subscription')).'</p>';
                foreach (['email'=>visitor_text('Email address field'),'consent'=>visitor_text('Newsletter consent checkbox')] as $field=>$label) {
                    echo '<p><strong>'.esc_html($label).'</strong> '.esc_html($plan[$field.'_label']).' ('.esc_html($plan[$field]).')</p>';
                }
                if ($plan['mode']==='mixed') echo '<p><strong>'.esc_html(visitor_text('Contact recipient')).'</strong> '.esc_html($plan['config']['recipient']).'</p>';
                if ($r['active']) {
                    echo '<p><strong>'.esc_html(visitor_text('Authorized')).'</strong></p>';
                } else newsletter_control($page,$key,$r['review'],'authorize');
            }
            if ($old && $old['owner'] && $old['page']===$page) newsletter_control($page,$key,$old['revision'],'revoke');
            echo '</section>';
        }
    }
    echo '</div>';
}

function newsletter_menu(): void {
    if (!newsletter_peer() && !get_option('ytf_newsletter_enabled_v1',false)) return;
    $title=visitor_text('Newsletter forms');
    add_options_page($title,$title,'manage_options','ytf-newsletter',__NAMESPACE__.'\\newsletter_settings');
}
