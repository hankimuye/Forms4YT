<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

const TURNSTILE_ACTION='ytf_submit';
const TURNSTILE_URL='https://challenges.cloudflare.com/turnstile/v0/siteverify';

function turnstile_key_valid($value): bool {
    return is_string($value) && preg_match('/^[A-Za-z0-9_-]{10,256}$/D',$value)===1;
}
function turnstile_keys(): ?array {
    $keys=get_option('ytf_turnstile_keys',[]);
    if (!is_array($keys) || !turnstile_key_valid($keys['site']??null) || !turnstile_key_valid($keys['secret']??null)) return null;
    // Cloudflare dummy keys must never be accepted on a production installation.
    if (preg_match('/^[123]x0{15,}/',$keys['site']) || preg_match('/^[123]x0{15,}/',$keys['secret'])) return null;
    return ['site'=>$keys['site'],'secret'=>$keys['secret']];
}
function turnstile_binding(string $token): string {
    return hash('sha256',$token);
}
function turnstile_verify(string $form_token,$response): string {
    if (!is_string($response) || $response==='' || strlen($response)>2048 || preg_match('/[\x00-\x20\x7f]/',$response)) return 'turnstile_invalid';
    $keys=turnstile_keys();
    if (!$keys) return 'turnstile_unavailable';
    $result=wp_remote_post(TURNSTILE_URL,[
        'timeout'=>8,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>16384,
        'body'=>['secret'=>$keys['secret'],'response'=>$response],
    ]);
    if (is_wp_error($result) || wp_remote_retrieve_response_code($result)!==200) return 'turnstile_unavailable';
    $data=json_decode(wp_remote_retrieve_body($result),true);
    if (!is_array($data) || !is_bool($data['success']??null)) return 'turnstile_unavailable';
    if (!$data['success']) return 'turnstile_invalid';
    $host=wp_parse_url(home_url(),PHP_URL_HOST);
    if (!is_string($host) || !is_string($data['hostname']??null) || strtolower($data['hostname'])!==strtolower($host)
        || ($data['action']??null)!==TURNSTILE_ACTION || !is_string($data['cdata']??null)
        || !hash_equals(turnstile_binding($form_token),$data['cdata'])) return 'turnstile_invalid';
    return 'ok';
}
function enforce_turnstile(string $token): void {
    $ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');
    if (limited('turnstile-ip:'.$ip,20) || limited('turnstile-site',300)) wp_send_json_error(['code'=>'rate'],429);
    $code=turnstile_verify($token,post_string('ytf_turnstile'));
    if ($code!=='ok') wp_send_json_error(['code'=>$code],$code==='turnstile_unavailable'?503:400);
}
function turnstile_markup(array $config,string $token,bool $preview): void {
    if (spam_mode($config)!=='turnstile') return;
    if ($preview) {
        echo '<p class="uk-text-meta">'.esc_html(visitor_text('Cloudflare Turnstile — verification is available on the published page.')).'</p>';
        return;
    }
    $keys=turnstile_keys();
    if (!$keys || $token==='') return;
    printf('<div class="uk-margin" data-ytf-turnstile="%s" data-ytf-cdata="%s"></div><p class="uk-text-meta" data-ytf-turnstile-status role="status" aria-live="polite">%s</p>',
        esc_attr($keys['site']),esc_attr(turnstile_binding($token)),esc_html(visitor_text('Loading spam protection…')));
}
function turnstile_settings_fields(): void {
    $keys=turnstile_keys();
    $status=isset($_GET['ytf_turnstile']) && is_string($_GET['ytf_turnstile']) ? sanitize_key($_GET['ytf_turnstile']) : '';
    ?>
    <h2>Cloudflare Turnstile</h2>
    <p><?= sprintf(esc_html(visitor_text('Optional spam protection. Configure a widget in the %s, then choose Cloudflare Turnstile in a form\'s Actions → Spam protection. Use real keys registered for this website\'s hostname.')), '<a href="https://dash.cloudflare.com/" target="_blank" rel="noopener noreferrer">'.esc_html(visitor_text('Cloudflare dashboard')).'</a>') ?></p>
    <?php if ($status==='saved'): ?><p class="notice notice-success"><?= esc_html(visitor_text('Turnstile settings saved. Clear cached form pages.')) ?></p>
    <?php elseif ($status==='removed'): ?><p class="notice notice-warning"><?= esc_html(visitor_text('Keys removed. Forms using Turnstile cannot be submitted until keys are restored or the mode is changed.')) ?></p>
    <?php elseif ($status==='invalid'): ?><p class="notice notice-error"><?= esc_html(visitor_text('Enter a valid production site key and secret key; existing settings were not changed.')) ?></p><?php endif; ?>
    <form action="<?= esc_url(admin_url('admin-post.php')) ?>" method="post">
        <input type="hidden" name="action" value="ytf_save_turnstile">
        <?php wp_nonce_field('ytf_save_turnstile'); ?>
        <p><label for="ytf-site"><?= esc_html(visitor_text('Site key')) ?></label><br><input id="ytf-site" class="regular-text" name="site" type="text" autocomplete="off" value="<?= esc_attr($keys['site']??'') ?>"></p>
        <p><label for="ytf-secret"><?= esc_html(visitor_text('Secret key')) ?></label><br><input id="ytf-secret" class="regular-text" name="secret" type="password" autocomplete="new-password" value=""><br><?= esc_html(visitor_text($keys?'Secret stored; leave blank to keep it.':'No secret stored.')) ?></p>
        <p><label><input type="checkbox" name="remove" value="1"> <?= esc_html(visitor_text('Remove both keys (disables submission of Turnstile-protected forms)')) ?></label></p>
        <?php submit_button(visitor_text('Save Turnstile settings')); ?>
    </form>
    <p><?= esc_html(visitor_text('Only forms using this mode load Cloudflare\'s widget. The secret is stored in the WordPress database and never sent to visitors. Cloudflare receives the verification token and runs its browser checks; update your privacy information accordingly.')) ?></p>
    <?php
}
function turnstile_save_settings(): void {
    if (!current_user_can('manage_options') || ($_SERVER['REQUEST_METHOD']??'')!=='POST') wp_die(visitor_text('Not allowed.'),'',['response'=>403]);
    check_admin_referer('ytf_save_turnstile');
    if (post_string('remove')==='1') {
        delete_option('ytf_turnstile_keys'); $status='removed';
    } else {
        $site=trim(post_string('site')??'');
        $secret=trim(post_string('secret')??'');
        $old=turnstile_keys();
        if ($secret==='' && $old && $old['site']===$site) $secret=$old['secret'];
        if (!turnstile_key_valid($site) || !turnstile_key_valid($secret) ||
            preg_match('/^[123]x0{15,}/',$site) || preg_match('/^[123]x0{15,}/',$secret)) $status='invalid';
        else {
            $pair=['site'=>$site,'secret'=>$secret];
            update_option('ytf_turnstile_keys',$pair,false);
            $status=turnstile_keys()===$pair?'saved':'invalid';
        }
    }
    wp_safe_redirect(add_query_arg(['page'=>'yt-forms','ytf_turnstile'=>$status],admin_url('tools.php')));
    exit;
}
