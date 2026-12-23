<?php
// Select the handler here, never from a form property or input supplied by a visitor.
$ytfSubscriptionRenderer=static function(array $props,array $fields,bool $preview,?string &$error): ?array {
    return function_exists('YTForms\\newsletter_render')
        ? \YTForms\newsletter_render($props,$fields,$preview,$error) : null;
};
require __DIR__.'/../../form/templates/template.php';
unset($ytfSubscriptionRenderer);
