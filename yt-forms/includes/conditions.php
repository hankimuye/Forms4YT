<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

const CONDITION_TYPES = ['select','radio','checkbox','checkbox_group'];

function condition_valid($rule,array $sources): bool {
    if (!is_array($rule) || !is_string($rule['source']??null) || !isset($sources[$rule['source']])
        || !in_array($rule['operator']??null,['matches','not_matches'],true) || !is_string($rule['value']??null)) return false;
    $source=$sources[$rule['source']];
    if (!in_array($source['type'],CONDITION_TYPES,true)) return false;
    $options=$source['type']==='checkbox'?['Yes','No']:$source['options'];
    return in_array($rule['value'],$options,true);
}

/** An unanswered or hidden source never satisfies any condition. */
function condition_matches(array $rule,array $answers): bool {
    $values=$answers[$rule['source']]??[];
    if (!$values) return false;
    $matched=in_array($rule['value'],$values,true);
    return $rule['operator']==='matches'?$matched:!$matched;
}
