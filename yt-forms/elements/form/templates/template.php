<?php
use function YTForms\{text, field_schema, form_config, make_token, input_fields, condition_matches};
$preview = (bool) \YOOtheme\app(\YOOtheme\Config::class)->get('app.isCustomizer', false);
$error = null;
$fields = field_schema((array) ($children ?? []),$error);
$has_inputs = $fields && input_fields($fields);
$has_uploads = $fields && in_array('file',array_column($fields,'type'),true);
$isNewsletter = isset($ytfSubscriptionRenderer) && $ytfSubscriptionRenderer instanceof \Closure;
if ($isNewsletter) {
    $newsletter = $has_inputs ? $ytfSubscriptionRenderer($props,$fields,$preview,$error) : null;
    $config = $newsletter['config']??null;
    $notice = $newsletter['notice']??null;
    $mode = $newsletter['mode']??'subscribe';
    if (!in_array($mode,['subscribe','mixed'],true) || (!$notice && $mode==='subscribe')) $config=null;
} else {
    $config = $has_inputs ? form_config($props,$fields,$error) : null;
}
if ($config && \YTForms\spam_mode($config)==='turnstile' && !\YTForms\turnstile_keys()) { $error=\YTForms\visitor_text('Configure Cloudflare Turnstile keys in WordPress Tools → YT Forms.'); $config=null; }
$token = (!$preview && $config) ? ($isNewsletter ? ($newsletter['token']??'') : make_token($config)) : '';
// Change presentation only. The saved field IDs and the signed plan stay identical.
$basicSignup = $isNewsletter && $fields && array_column($fields,'type')===['email','checkbox']
    && $fields[0]['required'] && $fields[1]['required'];
$signup = $isNewsletter && $mode==='subscribe' && (
    ($config && $notice) || ($preview && $basicSignup && ($props['newsletter_mode']??'subscribe')==='subscribe')
);
$inlineSignup = $signup && $basicSignup && empty($props['button_fullwidth'])
    && !in_array($config['actions']['spam_mode']??'standard',['question','turnstile'],true);
$id = wp_unique_id('ytf-');
$size = in_array($props['form_size']??'', ['small','large'], true) ? ' uk-form-' . $props['form_size'] : '';
$gap = in_array($props['grid_gap']??'',['small','medium','large'],true)?'uk-grid-'.$props['grid_gap']:((($props['grid_gap']??'small')==='default')?'':'uk-grid-small');
$el = $this->el('div',['class'=>['el-element']]);
?>
<?= $el($props, $attrs) ?>
<?php if ($isNewsletter && !$preview && !$token) : ?>
    <p role="status"><?= esc_html(\YTForms\visitor_text('This form is temporarily unavailable.')) ?></p>
<?php elseif (!$fields || (!$preview && !$has_inputs)) : ?>
    <?php if ($preview) : ?><p class="uk-text-meta"><?= esc_html($fields===null?($error??\YTForms\visitor_text('Check the field types, labels and choices (maximum 20 input fields, 10 headings/descriptions and 12 unique choices per field).')):\YTForms\visitor_text('Add fields in the Content tab to build your form.')) ?></p>
    <?php else : ?><p><?= esc_html(\YTForms\visitor_text('This form is unavailable.')) ?></p><?php endif; ?>
<?php else : ?>
<form class="uk-form-stacked ytf-contact<?= $signup?' ytf-signup':'' ?>" method="post" action="<?= esc_url(admin_url('admin-ajax.php','relative')) ?>"
    <?php if ($isNewsletter): ?>data-ytf-subscription="<?= esc_attr($mode) ?>"<?php endif; ?>
    <?= $has_uploads?'enctype="multipart/form-data" data-ytf-uploads="1"':'' ?>
    data-ytf-messages="<?= \YTForms\visitor_messages_attribute() ?>"
    data-ytf-spam="<?= esc_attr($config['actions']['spam_mode']??'standard') ?>"
    data-ytf-contact="<?= $token!==''?'live':'disabled' ?>"
    data-success="<?= esc_attr($isNewsletter && $mode==='subscribe' ? \YTForms\visitor_text('If your request is eligible, follow the confirmation instructions in your email.') : text($props['success_message']??'',\YTForms\visitor_text('Thank you. Your message has been sent.'))) ?>"
    data-error="<?= esc_attr($isNewsletter ? \YTForms\visitor_text('We could not confirm the outcome of this request. Please check before submitting again.') : text($props['error_message']??'',\YTForms\visitor_text('Your message could not be sent. Please try again later.'))) ?>">
    <?php if (!$signup && (in_array(true,array_column($fields,'required'),true) || (($config['actions']['spam_mode']??'standard')==='question'))): ?><p class="uk-text-meta"><?= esc_html(\YTForms\visitor_text('Fields marked * are required.')) ?></p><?php endif; ?>
    <?php if ($inlineSignup): ?>
    <div class="ytf-signup-grid" data-spacing="<?= esc_attr($gap) ?>">
    <?php else: ?>
    <div class="<?= esc_attr(trim($gap.' uk-child-width-1-1')) ?>" uk-grid>
    <?php endif; ?>
    <?php $initialAnswers=[]; foreach ($fields as $f) :
        $isConsent = $isNewsletter && $f['type']==='checkbox' && $f['id']===($newsletter['consent']??'');
        if ($isConsent && !$notice && $mode==='mixed') {
            $initialAnswers[$f['id']]=['No'];
            echo '<div role="status">'.esc_html(\YTForms\visitor_text('Newsletter signup is unavailable. You can still send a contact message.')).'</div>';
            continue;
        }
        $fid=$id.'-'.$f['id']; $name='ytf_fields['.$f['id'].']';
        $required=$f['required']?' required':''; $star=$f['required'] && !$signup?' *':'';
        $described=[]; if ($f['help']!=='') $described[]=$fid.'-help';
        if ($isConsent && $notice) $described[]=$fid.'-notice';
        if ($f['type']==='file') $described[]=$fid.'-limits';
        if ($f['type']==='checkbox_group' && $f['required']) $described[]=$fid.'-required';
        $description=$described?' aria-describedby="'.esc_attr(implode(' ',$described)).'"':'';
        $width=$inlineSignup?'ytf-signup-field':'uk-width-'.$f['width'].'@s';
        $label=esc_html($f['label']).$star;
        $condition=$f['condition']??null;
        $initialVisible=!$condition || condition_matches($condition,$initialAnswers);
        if ($initialVisible && $f['type']==='checkbox') $initialAnswers[$f['id']]=['No'];
        $hidden=!$preview && !$initialVisible;
    ?>
        <div class="<?= esc_attr($width.($hidden?' uk-hidden':'')) ?>" data-ytf-field="<?= esc_attr($f['id']) ?>" data-ytf-type="<?= esc_attr($f['type']) ?>"<?= $hidden?' hidden':'' ?>
            <?php if ($condition): ?> data-ytf-source="<?= esc_attr($condition['source']) ?>" data-ytf-operator="<?= esc_attr($condition['operator']) ?>" data-ytf-choice="<?= esc_attr($condition['value']) ?>"<?php endif; ?>>
            <?php if ($f['type']==='heading'): ?>
                <<?= $f['heading_level'] ?> class="uk-margin-remove"><?= esc_html($f['label']) ?></<?= $f['heading_level'] ?>>
            <?php elseif ($f['type']==='description'): ?>
                <p class="uk-margin-remove"><?= nl2br(esc_html($f['content'])) ?></p>
            <?php elseif (in_array($f['type'],['radio','checkbox_group'],true)): ?>
                <?php $group=$f['type']==='checkbox_group'; $inline=$f['choice_layout']==='inline'; ?>
                <fieldset class="uk-fieldset"<?= $description ?><?= $group && $f['required']?' data-ytf-required-group="1"':'' ?>>
                    <legend class="uk-form-label"><?= $label ?></legend>
                    <?php if ($group && $f['required']): ?><p id="<?= esc_attr($fid.'-required') ?>" class="uk-text-meta uk-margin-remove"><?= esc_html(\YTForms\visitor_text('Select at least one option.')) ?></p><?php endif; ?>
                    <?php if ($inline): ?><div class="uk-flex uk-flex-wrap"><?php endif; ?>
                    <?php foreach ($f['options'] as $i=>$option): ?>
                        <div class="<?= $inline?'uk-margin-small-top uk-margin-right':'uk-margin-small-top' ?>"><label><input class="<?= $group?'uk-checkbox':'uk-radio' ?>" type="<?= $group?'checkbox':'radio' ?>" name="<?= esc_attr($name.($group?'[]':'')) ?>" value="<?= esc_attr($option) ?>"<?= $group?'':$required ?>> <?= esc_html($option) ?></label></div>
                    <?php endforeach; ?>
                    <?php if ($inline): ?></div><?php endif; ?>
                </fieldset>
            <?php elseif ($f['type']==='checkbox'): ?>
                <?php if ($signup): ?>
                <div class="ytf-signup-consent">
                <?php elseif ($isConsent && $notice): ?>
                    <?php require __DIR__.'/notice.php'; ?>
                <?php endif; ?>
                <label for="<?= esc_attr($fid) ?>"><input id="<?= esc_attr($fid) ?>" class="uk-checkbox" type="checkbox" name="<?= esc_attr($name) ?>" value="1"<?= $required.$description ?>> <?= $signup?'<span>'.$label.'</span>':$label ?></label>
                <?php if ($signup): ?>
                    <?php if ($isConsent && $notice): ?>
                    <details>
                        <summary><?= esc_html(\YTForms\visitor_text('Details & privacy')) ?></summary>
                        <?php require __DIR__.'/notice.php'; ?>
                    </details>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <label class="<?= $signup?'ytf-signup-label':'uk-form-label' ?>" for="<?= esc_attr($fid) ?>"><?= $label ?></label>
                <?php if ($f['type']==='textarea'): ?>
                    <textarea id="<?= esc_attr($fid) ?>" name="<?= esc_attr($name) ?>" rows="<?= (int)$f['rows'] ?>" class="<?= esc_attr('el-input uk-textarea'.$size) ?>" maxlength="5000" placeholder="<?= esc_attr($f['placeholder']) ?>"<?= $required.$description ?>></textarea>
                <?php elseif ($f['type']==='file'): ?>
                    <?php $extensions=array_keys(\YTForms\UPLOAD_PROFILES[$f['upload_profile']]); $accept='.'.implode(',.',$extensions); ?>
                    <input type="file" id="<?= esc_attr($fid) ?>" name="<?= esc_attr('ytf_files['.$f['id'].']') ?>" class="uk-input" accept="<?= esc_attr($accept) ?>" data-ytf-max-bytes="<?= $f['upload_mb']*1024*1024 ?>"<?= $required.$description ?>>
                    <div id="<?= esc_attr($fid.'-limits') ?>" class="uk-text-meta uk-margin-small-top"><?= esc_html(strtoupper(implode(', ',$extensions)).' · '.sprintf(\YTForms\visitor_text('Max %d MB'),$f['upload_mb'])) ?></div>
                <?php elseif ($f['type']==='select'): ?>
                    <select id="<?= esc_attr($fid) ?>" name="<?= esc_attr($name) ?>" class="<?= esc_attr('el-input uk-select'.$size) ?>"<?= $required.$description ?>>
                        <option value=""><?= esc_html($f['placeholder']!==''?$f['placeholder']:\YTForms\visitor_text('Select an option')) ?></option>
                        <?php foreach ($f['options'] as $option): ?><option value="<?= esc_attr($option) ?>"><?= esc_html($option) ?></option><?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input id="<?= esc_attr($fid) ?>" name="<?= esc_attr($name) ?>" type="<?= esc_attr($f['type']) ?>" class="<?= esc_attr('el-input uk-input'.$size) ?>"
                        <?= in_array($f['type'],['text','email','tel','url'],true)?'maxlength="'.($f['type']==='email'?254:($f['type']==='url'?2048:100)).'"':'' ?>
                        <?= $signup?'autocomplete="email"':($f['type']==='number'?'step="any"':($f['type']==='time'?'step="60"':'')) ?> placeholder="<?= esc_attr($signup && $f['placeholder']===''?$f['label']:$f['placeholder']) ?>"<?= $required.$description ?>>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($preview && $condition): ?><div class="uk-text-meta uk-margin-small-top"><?= esc_html(\YTForms\visitor_text('Conditional field (always visible in editor)')) ?></div><?php endif; ?>
            <?php if (!in_array($f['type'],['heading','description'],true) && $f['help']!==''): ?><div id="<?= esc_attr($fid.'-help') ?>" class="uk-text-meta uk-margin-small-top"><?= esc_html($f['help']) ?></div><?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php if ($inlineSignup): ?><?= \YTForms\render_submit_button($props,$signup && $preview,$inlineSignup) ?><?php endif; ?>
    </div>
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
    <input type="hidden" name="action" value="<?= $isNewsletter?'ytf_subscription':'ytf_form' ?>">
    <input type="hidden" name="token" value="<?= esc_attr($token) ?>">
    <div<?= $inlineSignup?'':' class="uk-margin"' ?>>
        <?php if (!$inlineSignup): ?><?= \YTForms\render_submit_button($props,$signup && $preview,$inlineSignup) ?><?php endif; ?>
        <div class="uk-margin-small-top ytf-status" role="status" aria-live="polite"></div>
    </div>
    <?php if ($preview && $isNewsletter && (!$signup || !$config || $error)): ?>
        <p class="uk-text-meta"><?= esc_html($error ?: ($mode==='mixed'
            ? \YTForms\visitor_text('For contact forms, review the recipient and consent settings under Settings → Newsletter forms after publishing.')
            : \YTForms\visitor_text('Choose a mailing list and save this published page to connect the form.'))) ?></p>
    <?php elseif ($preview && !$isNewsletter): ?><p class="uk-text-meta"><?= esc_html($config?\YTForms\visitor_text('Preview only. Publish the page to enable sending.'):(!$has_inputs?\YTForms\visitor_text('Add at least one input field to enable sending.'):($error??\YTForms\visitor_text('Check the form settings.')))) ?></p>
    <?php elseif (!$preview && !$token): ?><p class="uk-text-meta"><?= esc_html(\YTForms\visitor_text('This form is temporarily unavailable.')) ?></p><?php endif; ?>
    <noscript><p><?= esc_html(\YTForms\visitor_text('JavaScript is required to send this form.')) ?></p></noscript>
</form>
<?php endif; ?>
<?= $el->end() ?>
