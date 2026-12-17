<?php
use function YTForms\{text, field_schema, form_config, make_token};
$preview = (bool) \YOOtheme\app(\YOOtheme\Config::class)->get('app.isCustomizer', false);
$fields = field_schema((array) ($children ?? []));
$config = $fields ? form_config($props,$fields) : null;
$token = (!$preview && $config) ? make_token($config) : '';
$id = wp_unique_id('ytf-');
$size = in_array($props['form_size']??'', ['small','large'], true) ? ' uk-form-' . $props['form_size'] : '';
$style = in_array($props['button_style']??'', ['primary','secondary','default','danger'], true) ? $props['button_style'] : 'primary';
$el = $this->el('div',['class'=>['el-element']]);
?>
<?= $el($props, $attrs) ?>
<?php if (!$fields) : ?>
    <?php if ($preview) : ?><p class="uk-text-meta"><?= $fields===null?'Check the field types, labels and choices (maximum 20 fields, 12 unique choices per field).':'Add fields in the Content tab to build your form.' ?></p>
    <?php else : ?><p>This form is unavailable.</p><?php endif; ?>
<?php else : ?>
<form class="uk-form-stacked ytf-contact" method="post" action="<?= esc_url(admin_url('admin-ajax.php','relative')) ?>"
    data-ytf-contact="<?= $token!==''?'live':'disabled' ?>"
    data-success="<?= esc_attr(text($props['success_message']??'','Thank you. Your message has been sent.')) ?>"
    data-error="<?= esc_attr(text($props['error_message']??'','Your message could not be sent. Please try again later.')) ?>">
    <div class="uk-grid-small uk-child-width-1-1" uk-grid>
    <?php foreach ($fields as $f) :
        $fid=$id.'-'.$f['id']; $name='ytf_fields['.$f['id'].']';
        $required=$f['required']?' required':''; $star=$f['required']?' *':'';
        $description=$f['help']!==''?' aria-describedby="'.esc_attr($fid.'-help').'"':'';
        $width='uk-width-'.$f['width'].'@s';
        $label=esc_html($f['label']).$star;
    ?>
        <div class="<?= esc_attr($width) ?>">
            <?php if ($f['type']==='radio'): ?>
                <fieldset class="uk-fieldset"<?= $description ?>>
                    <legend class="uk-form-label"><?= $label ?></legend>
                    <?php foreach ($f['options'] as $i=>$option): ?>
                        <div class="uk-margin-small-top"><label><input class="uk-radio" type="radio" name="<?= esc_attr($name) ?>" value="<?= esc_attr($option) ?>"<?= $required ?>> <?= esc_html($option) ?></label></div>
                    <?php endforeach; ?>
                </fieldset>
            <?php elseif ($f['type']==='checkbox'): ?>
                <label for="<?= esc_attr($fid) ?>"><input id="<?= esc_attr($fid) ?>" class="uk-checkbox" type="checkbox" name="<?= esc_attr($name) ?>" value="1"<?= $required.$description ?>> <?= $label ?></label>
            <?php else: ?>
                <label class="uk-form-label" for="<?= esc_attr($fid) ?>"><?= $label ?></label>
                <?php if ($f['type']==='textarea'): ?>
                    <textarea id="<?= esc_attr($fid) ?>" name="<?= esc_attr($name) ?>" rows="<?= (int)$f['rows'] ?>" class="<?= esc_attr('el-input uk-textarea'.$size) ?>" maxlength="5000" placeholder="<?= esc_attr($f['placeholder']) ?>"<?= $required.$description ?>></textarea>
                <?php elseif ($f['type']==='select'): ?>
                    <select id="<?= esc_attr($fid) ?>" name="<?= esc_attr($name) ?>" class="<?= esc_attr('el-input uk-select'.$size) ?>"<?= $required.$description ?>>
                        <option value=""><?= esc_html($f['placeholder']!==''?$f['placeholder']:'Select an option') ?></option>
                        <?php foreach ($f['options'] as $option): ?><option value="<?= esc_attr($option) ?>"><?= esc_html($option) ?></option><?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input id="<?= esc_attr($fid) ?>" name="<?= esc_attr($name) ?>" type="<?= esc_attr($f['type']) ?>" class="<?= esc_attr('el-input uk-input'.$size) ?>"
                        <?= in_array($f['type'],['text','email','tel'],true)?'maxlength="'.($f['type']==='email'?254:100).'"':'' ?>
                        <?= $f['type']==='number'?'step="any"':'' ?> placeholder="<?= esc_attr($f['placeholder']) ?>"<?= $required.$description ?>>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($f['help']!==''): ?><div id="<?= esc_attr($fid.'-help') ?>" class="uk-text-meta uk-margin-small-top"><?= esc_html($f['help']) ?></div><?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div>
    <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">
        <label>Leave this field empty <input name="website" type="text" tabindex="-1" autocomplete="off"></label>
    </div>
    <input type="hidden" name="action" value="ytf_form">
    <input type="hidden" name="token" value="<?= esc_attr($token) ?>">
    <div class="uk-margin">
        <button class="<?= esc_attr('el-button uk-button uk-button-'.$style.(!empty($props['button_fullwidth'])?' uk-width-1-1':'')) ?>" type="submit" disabled><?= esc_html(text($props['button_label']??'','Send message')) ?></button>
        <div class="uk-margin-small-top ytf-status" role="status" aria-live="polite"></div>
    </div>
    <?php if ($preview): ?><p class="uk-text-meta"><?= $config?'Preview only. Publish the page to enable sending.':'Check the recipient email and subject.' ?></p>
    <?php elseif (!$token): ?><p class="uk-text-meta">This form is temporarily unavailable.</p><?php endif; ?>
    <noscript><p>JavaScript is required to send this form.</p></noscript>
</form>
<?php endif; ?>
<?= $el->end() ?>
