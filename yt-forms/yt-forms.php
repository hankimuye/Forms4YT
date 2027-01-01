<?php
/**
 * Plugin Name: YT Forms
 * Description: Custom forms for the YOOtheme Pro 5.0.58 or newer page builder.
 * Version: 1.1.1
 * Requires at least: 6.1
 * Requires PHP: 7.4
 * License: GPL-3.0
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Plugin URI: https://github.com/hankimuye/Forms4YT
 * Text Domain: yt-forms
 * Domain Path: /languages
 */
namespace YTForms;
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/includes/contact.php';
require_once __DIR__ . '/includes/forms.php';
require_once __DIR__ . '/includes/newsletter.php';
require_once __DIR__ . '/includes/newsletter-admin.php';
require_once __DIR__ . '/includes/newsletter-save.php';
require_once __DIR__ . '/includes/newsletter-submit.php';
require_once __DIR__ . '/includes/diagnostics.php';
require_once __DIR__ . '/includes/storage.php';
require_once __DIR__ . '/includes/export.php';
add_action('admin_post_ytf_export_submissions', __NAMESPACE__ . '\\export_submissions_action');
add_action('admin_menu', __NAMESPACE__ . '\\storage_menu');
add_action('admin_init', __NAMESPACE__ . '\\storage_admin_init');
add_action('ytf_cleanup_submissions', __NAMESPACE__ . '\\cleanup_submissions');
add_action('admin_post_ytf_delete_submission', __NAMESPACE__ . '\\delete_submission_action');

const VERSION = '1.1.1';
const MIN_THEME_VERSION = '5.0.58';
function load_translations(): void { load_plugin_textdomain('yt-forms',false,dirname(plugin_basename(__FILE__)).'/languages'); }
add_action('init',__NAMESPACE__.'\\load_translations',0);
add_filter('load_textdomain_mofile',__NAMESPACE__.'\\regional_catalog',10,2);
// Keep navigation shortcuts in the native Plugins list, without adding a top-level menu.
function plugin_action_links(array $links): array {
    if (!current_user_can('manage_options')) return $links;
    return [
        'ytf_settings'=>'<a href="'.esc_url(admin_url('tools.php?page=yt-forms')).'">'.esc_html(visitor_text('Settings')).'</a>',
        'ytf_submissions'=>'<a href="'.esc_url(admin_url('tools.php?page=ytf-submissions')).'">'.esc_html(visitor_text('Submissions')).'</a>',
    ] + $links;
}
add_filter('plugin_action_links_'.plugin_basename(__FILE__), __NAMESPACE__.'\\plugin_action_links');

function supports_theme(): bool {
    $theme = wp_get_theme(get_template());
    return $theme->exists() && $theme->get('Name') === 'YOOtheme'
        && version_compare((string)$theme->get('Version'), MIN_THEME_VERSION, '>=');
}
function setup(): void {
    if (!supports_theme() || !function_exists('YOOtheme\\app')) return;
    \YOOtheme\app()->load(__DIR__ . '/module.php');
    if (class_exists('YOOtheme\\Event')) \YOOtheme\Event::on('builder.type',__NAMESPACE__.'\\builder_locale_type');
}
add_action('after_setup_theme', __NAMESPACE__ . '\\setup', 1);

function editor_script(): void {
    if (!supports_theme()) return;
    newsletter_editor_config();
    // JSON_HEX_TAG keeps translated text out of executable markup.
    printf('<script type="application/json" id="ytf-editor-locale">%s</script>' . "\n",
        wp_json_encode(editor_locale_messages(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT));
    printf('<script src="%s"></script>' . "\n", esc_url(add_query_arg('ver', VERSION, plugins_url('assets/editor.js', __FILE__))));
}
add_action('admin_head-yootheme-customizer', __NAMESPACE__ . '\\editor_script', 30);
function frontend_script(): void {
    if (!supports_theme()) return;
    wp_enqueue_style('ytf-signup', plugins_url('assets/signup.css', __FILE__), [], VERSION);
    wp_enqueue_script('ytf-contact', plugins_url('assets/contact.js', __FILE__), [], VERSION, true);
}
add_action('wp_enqueue_scripts', __NAMESPACE__ . '\\frontend_script');

function notice(): void {
    if (!current_user_can('manage_options')) return;
    if (!supports_theme() || !crypto_available()) {
        echo '<div class="notice notice-warning"><p>'.esc_html(visitor_text('YT Forms requires YOOtheme Pro 5.0.58 or newer, and PHP OpenSSL with AES-256-GCM. Contact forms are unavailable if these requirements are not met.')).'</p></div>';
    }
}
add_action('admin_notices', __NAMESPACE__ . '\\notice');
add_action('wp_ajax_ytf_contact', __NAMESPACE__ . '\\submit_contact');
add_action('wp_ajax_nopriv_ytf_contact', __NAMESPACE__ . '\\submit_contact');
add_action('wp_ajax_ytf_form', __NAMESPACE__ . '\\submit_form');
add_action('wp_ajax_nopriv_ytf_form', __NAMESPACE__ . '\\submit_form');

add_action('wp_ajax_ytf_challenge', __NAMESPACE__ . '\\challenge_endpoint');
add_action('wp_ajax_nopriv_ytf_challenge', __NAMESPACE__ . '\\challenge_endpoint');

add_action('admin_post_ytf_save_turnstile', __NAMESPACE__ . '\\turnstile_save_settings');

add_action('admin_menu', __NAMESPACE__ . '\\newsletter_menu');
add_action('admin_post_ytf_newsletter_change', __NAMESPACE__ . '\\newsletter_change');
add_action('wp_ajax_ytf_subscription', __NAMESPACE__ . '\\submit_newsletter');
add_action('wp_ajax_nopriv_ytf_subscription', __NAMESPACE__ . '\\submit_newsletter');
add_action('wp_ajax_ytf_subscription_challenge', __NAMESPACE__ . '\\newsletter_challenge');
add_action('wp_ajax_nopriv_ytf_subscription_challenge', __NAMESPACE__ . '\\newsletter_challenge');
