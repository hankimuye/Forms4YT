<?php
if (!defined('ABSPATH')) exit;
$privacy = function_exists('get_privacy_policy_url') ? get_privacy_policy_url() : '';
?>
<div id="<?= esc_attr($fid.'-notice') ?>" class="<?= $signup?'ytf-signup-notice':'uk-margin-small-bottom' ?>">
    <div lang="<?= esc_attr(str_replace('_','-',$notice['locale'])) ?>">
        <strong><?= esc_html($notice['title']) ?></strong> · <?= esc_html($notice['controller']) ?>
        <p class="uk-margin-small"><?= nl2br(esc_html($notice['notice'])) ?></p>
    </div>
    <?php if ($preview && !$signup): ?><p class="uk-text-meta"><?= esc_html(sprintf(\YTForms\visitor_text('Consent notice version %d'),(int)$notice['version'])) ?></p><?php endif; ?>
    <?= esc_html($signup
        ? \YTForms\visitor_text('You must confirm your subscription by email.')
        : \YTForms\visitor_text('Tick this box to request this newsletter. You must also confirm by email.')) ?>
    <?php if ($privacy): ?><a href="<?= esc_url($privacy) ?>"><?= esc_html(\YTForms\visitor_text('Privacy policy')) ?></a><?php endif; ?>
</div>
