<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

/** The savedPage callback runs only in the site's authenticated page editor. */
function newsletter_editor_config(): void {
    if (isset($_GET['yt_news_editor']) || !newsletter_peer() || !current_user_can('manage_options')
        || !current_user_can('edit_theme_options') || !current_user_can('yt_news_manage_audience')
        || !current_user_can('yt_news_review_consent')) return;
    $config=wp_json_encode([
        'saveUrl'=>admin_url('admin-ajax.php'),
        'nonce'=>wp_create_nonce('ytf_newsletter_save'),
    ],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
    if (is_string($config)) echo '<script>window.ytfNewsletter='.$config.';</script>'."\n";
}

/** The native content hash identifies the saved bytes. Only the published document supplies form data. */
function newsletter_save_choice(int $page,string $hash,string $key,string $target,
    bool $refresh=false,string $choice=''): bool {
    $owner=(int)get_current_user_id();
    if ($page<1 || !newsletter_instance($key) || !preg_match('/\A[a-f0-9]{32}\z/',$hash)
        || !preg_match('/\A[1-9][0-9]{0,17}:[a-f0-9]{64}\z/',$target)
        || ($refresh ? $choice!=='' : !newsletter_instance($choice))
        || !supports_theme() || !newsletter_peer() || !newsletter_approver($owner,$page)) return false;

    // newsletter_document reads only published, password-free pages and posts, never revisions or autosaves.
    $document=newsletter_document($page);
    $node=$document['nodes'][$key]??null;
    if (!$node || !$node['visible'] || !hash_equals($document['content_hash'],$hash)) return false;
    $props=$node['props'];
    if (($props['newsletter_mode']??'subscribe')!=='subscribe' || ($props['newsletter_target']??null)!==$target
        || (!$refresh && ($props['newsletter_choice']??null)!==$choice)) return false;
    return newsletter_activate_choice($document,$key,$target,$owner,$refresh);
}

/** An editor save never accepts a submitted layout, field mapping, owner or notice body. */
function newsletter_save_ajax(): void {
    if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || !wp_doing_ajax() || !is_admin()
        || (defined('REST_REQUEST') && REST_REQUEST) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        || !is_ssl() || is_multisite() || !is_user_logged_in() || post_string('action')!=='ytf_newsletter_save'
        || !wp_verify_nonce(post_string('nonce')??'','ytf_newsletter_save')) wp_send_json_error(null,403);

    $page=post_string('page')??'';
    $refresh=array_key_exists('refresh',$_POST);
    if (!empty($_FILES) || array_diff(array_keys($_POST),['action','nonce','page','hash','key','target',
        $refresh?'refresh':'choice']) || ($refresh && post_string('refresh')!=='1')
        || (int)$page<1 || (string)(int)$page!==$page) wp_send_json_error(null,400);

    try {
        $ok=newsletter_save_choice((int)$page,post_string('hash')??'',post_string('key')??'',
            post_string('target')??'',$refresh,post_string('choice')??'');
    } catch (\Throwable $e) { $ok=false; }
    if (!$ok) wp_send_json_error(null,409);
    wp_send_json_success();
}
add_action('wp_ajax_ytf_newsletter_save', __NAMESPACE__ . '\\newsletter_save_ajax');
