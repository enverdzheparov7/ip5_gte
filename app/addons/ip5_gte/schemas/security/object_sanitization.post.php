<?php

use Tygh\Tools\SecurityHelper;

defined('BOOTSTRAP') or die('Access denied');

/** @var array $schema */
$schema['ip5_gte_step'][SecurityHelper::SCHEMA_SECTION_FIELD_RULES] = [
    'step_name' => SecurityHelper::ACTION_REMOVE_HTML,
];

return $schema;
