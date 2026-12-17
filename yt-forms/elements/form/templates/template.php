<?php
use function YTForms\{text, field_schema, form_config, make_token, input_fields, condition_matches};
$preview = (bool) \YOOtheme\app(\YOOtheme\Config::class)->get('app.isCustomizer', false);
$error = null;
$fields = field_schema((array) ($children ?? []),$error);
$has_inputs = $fields && input_fields($fields);
$has_uploads = $fields && in_array('file',array_column($fields,'type'),true);
$config = $has_inputs ? form_config($props,$fields,$error) : null;
if ($config && \YTForms\spam_mode($config)==='turnstile' && !\YTForms\turnstile_keys()) { $error='Configure Cloudflare Turnstile keys in WordPress Tools → YT Forms.'; $config=null; }
$token = (!$preview && $config) ? make_token($config) : '';
$id = wp_unique_id('ytf-');
$size = in_array($props['form_size']??'', ['small','large'], true) ? ' uk-form-' . $props['form_size'] : '';
$style = in_array($props['button_style']??'', ['primary','secondary','default','danger'], true) ? $props['button_style'] : 'primary';
$gap = in_array($props['grid_gap']??'',['small','medium','large'],true)?'uk-grid-'.$props['grid_gap']:((($props['grid_gap']??'small')==='default')?'':'uk-grid-small');
$el = $this->el('div',['class'=>['el-element']]);
?>
<?= $el($props, $attrs) ?>
<?php if (!$fields || (!$preview && !$has_inputs)) : ?>
    <?php if ($preview) : ?><p class="uk-text-meta"><?= esc_html($fields===null?($error??'Check the field types, labels and choices (maximum 20 input fields, 10 headings/descriptions and 12 unique choices per field).'):'Add fields in the Content tab to build your form.') ?></p>
    <?php else : ?><p>This form is unavailable.</p><?php endif; ?>
<?php else : ?>
<form class="uk-form-stacked ytf-contact" method="post" action="<?= esc_url(admin_url('admin-ajax.php','relative')) ?>"
    <?= $has_uploads?'enctype="multipart/form-data" data-ytf-uploads="1"':'' ?>
    data-ytf-spam="<?= esc_attr($config['actions']['spam_mode']??'standard') ?>"
    data-ytf-contact="<?= $token!==''?'live':'disabled' ?>"
    data-success="<?= esc_attr(text($props['success_message']??'','Thank you. Your message has been sent.')) ?>"
    data-error="<?= esc_attr(text($props['error_message']??'','Your message could not be sent. Please try again later.')) ?>">
    <div class="<?= esc_attr(trim($gap.' uk-child-width-1-1')) ?>" uk-grid>
    <?php $initialAnswers=[]; foreach ($fields as $f) :
        $fid=$id.'-'.$f['id']; $name='ytf_fields['.$f['id'].']';
        $required=$f['required']?' required':''; $star=$f['required']?' *':'';
        $description=$f['help']!==''?' aria-describedby="'.esc_attr($fid.'-help').'"':'';
        $width='uk-width-'.$f['width'].'@s';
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
                    <?php if ($inline): ?><div class="uk-flex uk-flex-wrap"><?php endif; ?>
                    <?php foreach ($f['options'] as $i=>$option): ?>
                        <div class="<?= $inline?'uk-margin-small-top uk-margin-right':'uk-margin-small-top' ?>"><label><input class="<?= $group?'uk-checkbox':'uk-radio' ?>" type="<?= $group?'checkbox':'radio' ?>" name="<?= esc_attr($name.($group?'[]':'')) ?>" value="<?= esc_attr($option) ?>"<?= $group?'':$required ?>> <?= esc_html($option) ?></label></div>
                    <?php endforeach; ?>
                    <?php if ($inline): ?></div><?php endif; ?>
                </fieldset>
            <?php elseif ($f['type']==='checkbox'): ?>
                <label for="<?= esc_attr($fid) ?>"><input id="<?= esc_attr($fid) ?>" class="uk-checkbox" type="checkbox" name="<?= esc_attr($name) ?>" value="1"<?= $required.$description ?>> <?= $label ?></label>
            <?php else: ?>
                <label class="uk-form-label" for="<?= esc_attr($fid) ?>"><?= $label ?></label>
                <?php if ($f['type']==='textarea'): ?>
                    <textarea id="<?= esc_attr($fid) ?>" name="<?= esc_attr($name) ?>" rows="<?= (int)$f['rows'] ?>" class="<?= esc_attr('el-input uk-textarea'.$size) ?>" maxlength="5000" placeholder="<?= esc_attr($f['placeholder']) ?>"<?= $required.$description ?>></textarea>
                <?php elseif ($f['type']==='file'): ?>
                    <?php $extensions=array_keys(\YTForms\UPLOAD_PROFILES[$f['upload_profile']]); $accept='.'.implode(',.',$extensions); ?>
                    <input type="file" id="<?= esc_attr($fid) ?>" name="<?= esc_attr('ytf_files['.$f['id'].']') ?>" class="uk-input" accept="<?= esc_attr($accept) ?>" data-ytf-max-bytes="<?= $f['upload_mb']*1024*1024 ?>"<?= $required.$description ?>>
                    <div class="uk-text-meta uk-margin-small-top"><?= esc_html(strtoupper(implode(', ',$extensions)).' · Max '.$f['upload_mb'].' MB') ?></div>
                <?php elseif ($f['type']==='select'): ?>
                    <select id="<?= esc_attr($fid) ?>" name="<?= esc_attr($name) ?>" class="<?= esc_attr('el-input uk-select'.$size) ?>"<?= $required.$description ?>>
                        <option value=""><?= esc_html($f['placeholder']!==''?$f['placeholder']:'Select an option') ?></option>
                        <?php foreach ($f['options'] as $option): ?><option value="<?= esc_attr($option) ?>"><?= esc_html($option) ?></option><?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input id="<?= esc_attr($fid) ?>" name="<?= esc_attr($name) ?>" type="<?= esc_attr($f['type']) ?>" class="<?= esc_attr('el-input uk-input'.$size) ?>"
                        <?= in_array($f['type'],['text','email','tel','url'],true)?'maxlength="'.($f['type']==='email'?254:($f['type']==='url'?2048:100)).'"':'' ?>
                        <?= $f['type']==='number'?'step="any"':($f['type']==='time'?'step="60"':'') ?> placeholder="<?= esc_attr($f['placeholder']) ?>"<?= $required.$description ?>>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($preview && $condition): ?><div class="uk-text-meta uk-margin-small-top">Conditional field (always visible in editor)</div><?php endif; ?>
            <?php if (!in_array($f['type'],['heading','description'],true) && $f['help']!==''): ?><div id="<?= esc_attr($fid.'-help') ?>" class="uk-text-meta uk-margin-small-top"><?= esc_html($f['help']) ?></div><?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div>
    <?php if (($config['actions']['spam_mode']??'standard')==='question'): ?>
    <div class="uk-margin">
        <label class="uk-form-label" data-ytf-question aria-live="polite" for="<?= esc_attr($id.'-security') ?>">Security question — <?= $preview?'available on the published page':'focus the form to load' ?></label>
        <input id="<?= esc_attr($id.'-security') ?>" class="uk-input uk-form-width-small" name="ytf_answer" inputmode="numeric" pattern="[0-9]{1,2}" maxlength="2" autocomplete="off" required>
    </div>
    <?php endif; ?>
    <?php if ($config) \YTForms\turnstile_markup($config,$token,$preview); ?>
    <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">
        <label>Leave this field empty <input name="website" type="text" tabindex="-1" autocomplete="off"></label>
    </div>
    <input type="hidden" name="action" value="ytf_form">
    <input type="hidden" name="token" value="<?= esc_attr($token) ?>">
    <div class="uk-margin">
        <button class="<?= esc_attr('el-button uk-button uk-button-'.$style.(!empty($props['button_fullwidth'])?' uk-width-1-1':'')) ?>" type="submit" disabled><?= esc_html(text($props['button_label']??'','Send message')) ?></button>
        <div class="uk-margin-small-top ytf-status" role="status" aria-live="polite"></div>
    </div>
    <?php if ($preview): ?><p class="uk-text-meta"><?= esc_html($config?'Preview only. Publish the page to enable sending.':(!$has_inputs?'Add at least one input field to enable sending.':($error??'Check the form settings.'))) ?></p>
    <?php elseif (!$token): ?><p class="uk-text-meta">This form is temporarily unavailable.</p><?php endif; ?>
    <noscript><p>JavaScript is required to send this form.</p></noscript>
</form>
<?php endif; ?>
<?= $el->end() ?>
