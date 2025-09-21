<?php

defined('BOOTSTRAP') or die('Access denied');

/** @var array $schema */
$schema['ip5_gte_steps'] = [
    'permissions' => [
        'GET'  => 'view_catalog',
        'POST' => 'manage_catalog',
    ],
    'modes' => [
        'delete' => [
            'permissions' => 'manage_catalog',
        ],
        'm_delete' => [
            'permissions' => 'manage_catalog',
        ],
        'm_update_statuses' => [
            'permissions' => 'manage_catalog',
        ],
        'm_update' => [
            'permissions' => 'manage_catalog',
        ],
    ],
];

// Смена статусов через инструменты
$schema['tools']['modes']['update_status']['param_permissions']['table']['ip5_gte_steps'] = 'manage_catalog';

/**
 * Вкладка товара
 */
$schema['ip5_gte_products'] = [
    'permissions' => [
        'GET'  => 'view_catalog',
        'POST' => 'manage_catalog',
    ],
    'modes' => [
        'update' => [
            'permissions' => 'manage_catalog',
        ],
        'delete' => [
            'permissions' => 'manage_catalog',
        ],
    ],
];

$schema['ip5_gte_steps']['modes']['m_update'] = [
    'permissions' => 'manage_catalog',
];

return $schema;
