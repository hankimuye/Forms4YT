<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

/**
 * Render an ordinary submit button with an optional decorative UIkit icon.
 * Accept icon identifiers only, never SVG markup or arbitrary uk-icon options.
 */
function button_icon_name($value): string {
    return is_string($value) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,127}$/D',$value)===1 ? $value : '';
}
function render_submit_button(array $props): string {
    $style=in_array($props['button_style']??'', ['primary','secondary','default','danger'],true)?$props['button_style']:'primary';
    $classes='el-button uk-button uk-button-'.$style.(!empty($props['button_fullwidth'])?' uk-width-1-1':'');
    $label=esc_html(text($props['button_label']??'',visitor_text('Send message')));
    $icon=button_icon_name($props['button_icon']??'');
    if ($icon!=='') {
        $right=($props['button_icon_align']??'left')==='right';
        $classes.=' uk-flex-inline uk-flex-center uk-flex-middle';
        $markup='<span aria-hidden="true" class="'.($right?'uk-margin-xsmall-left':'uk-margin-xsmall-right').'" uk-icon="icon: '.esc_attr($icon).'"></span>';
        $label=$right?$label.$markup:$markup.$label;
    }
    return '<button class="'.esc_attr($classes).'" type="submit" disabled>'.$label.'</button>';
}
