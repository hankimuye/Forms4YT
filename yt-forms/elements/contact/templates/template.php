<?php
use function YTForms\{text, mail_config, make_token};
$preview = (bool) \YOOtheme\app(\YOOtheme\Config::class)->get('app.isCustomizer', false);
$error = null;
$config = mail_config($props,$error);
if ($config && \YTForms\spam_mode($config)==='turnstile' && !\YTForms\turnstile_keys()) { $error=\YTForms\visitor_text('Configure Cloudflare Turnstile keys in WordPress Tools → YT Forms.'); $config=null; }
$token = (!$preview && $config) ? make_token($config) : '';
$id = wp_unique_id('ytf-');
$size = in_array($props['form_size'], ['small','large'], true) ? ' uk-form-' . $props['form_size'] : '';
$style = in_array($props['button_style'], ['primary','secondary','default','danger'], true) ? $props['button_style'] : 'primary';
$rows = in_array((string) $props['message_rows'], ['4','6','8','10'], true) ? (int) $props['message_rows'] : 6;
$el = $this->el('div', ['class' => ['el-element']]);
$label = static function ($key, $fallback) use ($props) { return esc_html(text($props[$key] ?? '', $fallback)); };
$input_class = 'el-input uk-input' . $size;
$required = !empty($props['name_required']);
$columns = $props['layout'] === 'columns';
?>
<?= $el($props, $attrs) ?>
<form class="uk-form-stacked ytf-contact" method="post" action="<?= esc_url(admin_url('admin-ajax.php', 'relative')) ?>"
    data-ytf-messages="<?= \YTForms\visitor_messages_attribute() ?>"
    data-ytf-spam="<?= esc_attr($config['actions']['spam_mode']??'standard') ?>"
    data-ytf-contact="<?= $token !== '' ? 'live' : 'disabled' ?>"
    data-success="<?= esc_attr(text($props['success_message'] ?? '', \YTForms\visitor_text('Thank you. Your message has been sent.'))) ?>"
    data-error="<?= esc_attr(text($props['error_message'] ?? '', \YTForms\visitor_text('Your message could not be sent. Please try again later.'))) ?>">
    <p class="uk-text-meta"><?= esc_html(\YTForms\visitor_text('Fields marked * are required.')) ?></p>
    <div<?= $columns ? ' class="uk-grid-small uk-child-width-1-2@s" uk-grid' : '' ?>>
        <div class="<?= $columns ? '' : 'uk-margin' ?>">
            <label class="uk-form-label" for="<?= esc_attr($id . '-name') ?>"><?= $label('name_label', \YTForms\visitor_text('Name')) ?><?= $required ? ' *' : '' ?></label>
            <input id="<?= esc_attr($id . '-name') ?>" type="text" name="name" class="<?= esc_attr($input_class) ?>" autocomplete="name" maxlength="100"<?= $required ? ' required' : '' ?>>
        </div>
        <div class="<?= $columns ? '' : 'uk-margin' ?>">
            <label class="uk-form-label" for="<?= esc_attr($id . '-email') ?>"><?= $label('email_label', \YTForms\visitor_text('Email address')) ?> *</label>
            <input id="<?= esc_attr($id . '-email') ?>" type="email" name="email" class="<?= esc_attr($input_class) ?>" autocomplete="email" maxlength="254" required>
        </div>
    </div>
    <?php if (!empty($props['show_subject'])) : ?>
        <div class="uk-margin">
            <label class="uk-form-label" for="<?= esc_attr($id . '-subject') ?>"><?= $label('subject_label', \YTForms\visitor_text('Subject')) ?></label>
            <input id="<?= esc_attr($id . '-subject') ?>" type="text" name="subject" class="<?= esc_attr($input_class) ?>" maxlength="100">
        </div>
    <?php endif; ?>
    <div class="uk-margin">
        <label class="uk-form-label" for="<?= esc_attr($id . '-message') ?>"><?= $label('message_label', \YTForms\visitor_text('Message')) ?> *</label>
        <textarea id="<?= esc_attr($id . '-message') ?>" name="message" rows="<?= $rows ?>" class="<?= esc_attr('el-input uk-textarea' . $size) ?>" maxlength="5000" required></textarea>
    </div>
    <?php if (!empty($props['show_consent'])) : ?>
        <div class="uk-margin">
            <label><input class="uk-checkbox" type="checkbox" name="consent" value="1" required> <?= $label('consent_text', \YTForms\visitor_text('I agree to the processing of my information to respond to my message.')) ?> *</label>
        </div>
    <?php endif; ?>
    <?php if (($config['actions']['spam_mode']??'standard')==='question'): ?>
    <div class="uk-margin">
        <label class="uk-form-label" for="<?= esc_attr($id.'-security') ?>"><span data-ytf-question aria-live="polite"><?= esc_html(\YTForms\visitor_text($preview?'Security question — available on the published page':'Security question — focus the form to load')) ?></span> *</label>
        <input id="<?= esc_attr($id.'-security') ?>" class="uk-input uk-form-width-small" name="ytf_answer" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2" autocomplete="off" required>
    </div>
    <?php endif; ?>
    <?php if ($config) \YTForms\turnstile_markup($config,$token,$preview); ?>
    <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">
        <label><?= esc_html(\YTForms\visitor_text('Leave this field empty')) ?> <input name="website" type="text" tabindex="-1" autocomplete="off"></label>
    </div>
    <input type="hidden" name="action" value="ytf_contact">
    <input type="hidden" name="token" value="<?= esc_attr($token) ?>">
    <button class="<?= esc_attr('el-button uk-button uk-button-' . $style . (!empty($props['button_fullwidth']) ? ' uk-width-1-1' : '')) ?>" type="submit" disabled><?= $label('button_label', \YTForms\visitor_text('Send message')) ?></button>
    <div class="uk-margin-small-top ytf-status" role="status" aria-live="polite"></div>
    <?php if ($preview) : ?><p class="uk-text-meta"><?= esc_html($config ? \YTForms\visitor_text('Preview only. Publish the page to enable sending.') : ($error??\YTForms\visitor_text('Check the form settings.'))) ?></p>
    <?php elseif (!$token) : ?><p class="uk-text-meta"><?= esc_html(\YTForms\visitor_text('This contact form is temporarily unavailable.')) ?></p><?php endif; ?>
    <noscript><p><?= esc_html(\YTForms\visitor_text('JavaScript is required to send this form.')) ?></p></noscript>
</form>
<?= $el->end() ?>
