<?php

defined('BOOTSTRAP') or die('Access denied');

/** @var array $schema */

$schema['ip5_gte'] = [
    'templates' => 'addons/ip5_gte/blocks/ip5_gte.tpl',
    'appear_on' => [
        'products' => [
            'conditions' => [
                'dispatch' => ['products.view'],
            ],
        ],
    ],
    'wrappers' => 'blocks/wrappers',
    'cache' => [
        'request_handlers' => ['product_id'],
        'update_handlers'  => [
            'products',
            'product_descriptions',
            'product_prices',
            'images_links',
            'images',
            'ip5_gte',
            'ip5_gte_steps',
            'ip5_gte_items',
        ],
    ],
];

return $schema;
