<?php
return [
    'extend' => [
        \YOOtheme\Builder::class => static function (\YOOtheme\Builder $builder) {
            $builder->addType('ytf_contact', __DIR__ . '/elements/contact/element.php');
        },
    ],
];
