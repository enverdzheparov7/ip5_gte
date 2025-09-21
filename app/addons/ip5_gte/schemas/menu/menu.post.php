<?php

defined('BOOTSTRAP') or die('Access denied');

/** @var array $schema */
$schema['central']['products']['items']['ip5_gte'] = [
    'attrs'    => [
        'class' => 'is-addon'
    ],
    'href'     => 'ip5_gte_steps.manage',
    'position' => 550,
    'alt'      => 'ip5_gte_steps.update',
    'name'     => [
        'template' => __('ip5_gte.menu'),
    ],
];

return $schema;