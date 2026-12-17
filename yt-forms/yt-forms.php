<?php
/**
 * Plugin Name: YT Forms
 * Description: Custom forms for the YOOtheme Pro 5.0.58 page builder.
 * Version: 0.2.1-beta.1
 * Requires at least: 6.1
 * Requires PHP: 7.4
 * Text Domain: yt-forms
 */
namespace YTForms;
if (!defined('ABSPATH')) exit;
require_once __DIR__ . '/includes/contact.php';
require_once __DIR__ . '/includes/forms.php';
require_once __DIR__ . '/includes/diagnostics.php';

const VERSION = '0.2.1-beta.1';
function supports_theme(): bool {
    $theme = wp_get_theme(get_template());
    return $theme->exists() && $theme->get('Name') === 'YOOtheme'
        && $theme->get('Version') === '5.0.58';
}
function setup(): void {
    if (!supports_theme() || !function_exists('YOOtheme\\app')) return;
    \YOOtheme\app()->load(__DIR__ . '/module.php');
}
add_action('after_setup_theme', __NAMESPACE__ . '\\setup', 1);

function editor_script(): void {
    if (!supports_theme()) return;
    printf('<script src="%s"></script>' . "\n", esc_url(add_query_arg('ver', VERSION, plugins_url('assets/editor.js', __FILE__))));
}
add_action('admin_head-yootheme-customizer', __NAMESPACE__ . '\\editor_script', 30);
function frontend_script(): void {
    if (!supports_theme()) return;
    wp_enqueue_script('ytf-contact', plugins_url('assets/contact.js', __FILE__), [], VERSION, true);
}
add_action('wp_enqueue_scripts', __NAMESPACE__ . '\\frontend_script');

function notice(): void {
    if (!current_user_can('manage_options')) return;
    if (!supports_theme() || !crypto_available()) {
        echo '<div class="notice notice-warning"><p>YT Forms beta requires YOOtheme Pro 5.0.58 and PHP OpenSSL with AES-256-GCM. Contact forms are unavailable if these requirements are not met.</p></div>';
    }
}
add_action('admin_notices', __NAMESPACE__ . '\\notice');
add_action('wp_ajax_ytf_contact', __NAMESPACE__ . '\\submit_contact');
add_action('wp_ajax_nopriv_ytf_contact', __NAMESPACE__ . '\\submit_contact');
add_action('wp_ajax_ytf_form', __NAMESPACE__ . '\\submit_form');
add_action('wp_ajax_nopriv_ytf_form', __NAMESPACE__ . '\\submit_form');
