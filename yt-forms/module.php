<?php
return [
    'extend' => [
        \YOOtheme\Builder::class => static function (\YOOtheme\Builder $builder) {
            $builder->addType('ytf_contact', __DIR__ . '/elements/contact/element.php');
            $builder->addType('ytf_form', __DIR__ . '/elements/form/element.php');
            $builder->addType('ytf_subscription', __DIR__ . '/elements/subscription/element.php');
            $builder->addType('ytf_field', __DIR__ . '/elements/field/element.php');
        },
    ],
];
