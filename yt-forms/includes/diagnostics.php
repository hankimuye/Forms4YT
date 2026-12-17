<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

function diagnostics_menu(): void {
    add_management_page('YT Forms','YT Forms','manage_options','yt-forms',__NAMESPACE__.'\\diagnostics_page');
}
add_action('admin_menu',__NAMESPACE__.'\\diagnostics_menu');

function diagnostics_page(): void {
    if (!current_user_can('manage_options')) return;
    $status = isset($_GET['ytf_test']) && is_string($_GET['ytf_test']) ? sanitize_key($_GET['ytf_test']) : '';
    ?>
    <div class="wrap">
        <h1 style="display:flex;align-items:center;gap:12px">
            <img src="<?= esc_url(plugins_url('assets/brand.svg', dirname(__DIR__).'/yt-forms.php')) ?>" alt="" aria-hidden="true" width="40" height="40">
            <?= esc_html(visitor_text('YT Forms – Mail test')) ?>
        </h1>
        <p><?= esc_html(visitor_text('Test WordPress email independently of any form. The test uses the same mail function as YT Forms.')) ?></p>
        <?php if ($status==='sent'): ?>
            <div class="notice notice-success"><p><?= esc_html(visitor_text('WordPress accepted the test email. Check your inbox and spam folder; acceptance does not guarantee delivery.')) ?></p></div>
        <?php elseif ($status==='failed'): ?>
            <div class="notice notice-error"><p><?= esc_html(visitor_text('WordPress could not send the test email. Check your hosting provider’s mail service or configure an SMTP plugin, then try again.')) ?></p></div>
        <?php elseif ($status==='rate'): ?>
            <div class="notice notice-warning"><p><?= esc_html(visitor_text('Wait a minute before sending another test email.')) ?></p></div>
        <?php endif; ?>
        <p><?= esc_html(visitor_text('Test recipient:')) ?> <strong><?= esc_html((string)get_option('admin_email')) ?></strong> <?= esc_html(visitor_text('(WordPress administration email)')) ?></p>
        <form action="<?= esc_url(admin_url('admin-post.php')) ?>" method="post">
            <input type="hidden" name="action" value="ytf_test_mail">
            <?php wp_nonce_field('ytf_test_mail'); ?>
            <?php submit_button(visitor_text('Send test email')); ?>
        </form>
        <?php turnstile_settings_fields(); ?>
        <h2><?= esc_html(visitor_text('Form submission errors')) ?></h2>
        <ul>
            <li><code>delivery</code>: <?= esc_html(visitor_text('WordPress did not accept the email. Run the mail test above.')) ?></li>
            <li><code>storage</code>: <?= esc_html(visitor_text('saving the submission failed; no email was sent. Check the WordPress database.')) ?></li>
            <li><code>partial</code>: <?= esc_html(visitor_text('submission was received, but one or more follow-up actions failed. Do not resend automatically.')) ?></li>
            <li><code>spam_expired</code> / <code>spam_answer</code> / <code>spam_wait</code>: <?= esc_html(visitor_text('verification expired, answer was incorrect or submission was too fast. Try a fresh verification.')) ?></li>
            <li><code>spam_unavailable</code>: <?= esc_html(visitor_text('WordPress could not issue a verification ticket. Check AJAX and transient cache support.')) ?></li>
            <li><code>turnstile_invalid</code> / <code>turnstile_unavailable</code>: <?= esc_html(visitor_text('Turnstile rejected the token or could not verify it. Check keys, allowed hostname and connectivity to Cloudflare.')) ?></li>
            <li><code>token</code>: <?= esc_html(visitor_text('reload the published page and clear its page cache.')) ?></li>
            <li><code>origin</code>: <?= esc_html(visitor_text('the page origin does not match the WordPress site URL.')) ?></li>
            <li><code>http_403</code>, <code>http_500</code> <?= esc_html(visitor_text('or other HTTP errors: check security plugins, firewall and server logs.')) ?></li>
            <li><code>network</code>: <?= esc_html(visitor_text('the browser could not reach the submission endpoint.')) ?></li>
        </ul>
        <p><?= esc_html(visitor_text('YT Forms saves message contents only when storage is enabled for a form. Administrators can view and delete saved messages under Tools → YT Forms Submissions. SMTP credentials are not stored by this plugin.')) ?></p>
    </div>
    <?php
}
function test_mail_action(): void {
    if (!current_user_can('manage_options') || ($_SERVER['REQUEST_METHOD']??'')!=='POST') wp_die(visitor_text('Not allowed.'), '', ['response'=>403]);
    check_admin_referer('ytf_test_mail');
    $rate_key='ytf_test_'.get_current_user_id();
    if (get_transient($rate_key)) $status='rate';
    else {
        set_transient($rate_key,1,MINUTE_IN_SECONDS);
        $status=send_mail((string)get_option('admin_email'),visitor_text('YT Forms test email'),visitor_text('This is a test of WordPress email delivery.'))?'sent':'failed';
    }
    wp_safe_redirect(add_query_arg(['page'=>'yt-forms','ytf_test'=>$status],admin_url('tools.php')));
    exit;
}
add_action('admin_post_ytf_test_mail',__NAMESPACE__.'\\test_mail_action');
