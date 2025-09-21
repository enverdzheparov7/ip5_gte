<?php

use Tygh\Http;
use Tygh\Registry;

defined('BOOTSTRAP') or die('Access denied');

if ($mode === 'update' && !empty($_REQUEST['product_id'])) {

    if (!fn_check_view_permissions('ip5_gte_steps.manage', Http::GET)) {
        return [CONTROLLER_STATUS_OK];
    }

    Registry::set('navigation.tabs.ip5_gte', [
        'title' => __('ip5_gte.tab_title'),
        'js'    => true,
    ]);

    $product_id = (int) $_REQUEST['product_id'];
    // Удаляем запись из ip5_gte_items, если есть совпадение product_id
    if (!empty($product_id)) {
        db_query("DELETE FROM ?:ip5_gte_items WHERE product_id = ?i", $product_id);
    }

    $steps_global = db_get_array(
        "SELECT step_id, step_name
           FROM ?:ip5_gte_steps
          WHERE status = 'A'
            AND owner_product_id = 0
       ORDER BY position, step_id"
    );

    $ip5_gte_product_steps = db_get_array(
        "SELECT g.step_id, g.priority, s.step_name, s.status
           FROM ?:ip5_gte AS g
           INNER JOIN ?:ip5_gte_steps AS s ON s.step_id = g.step_id
          WHERE g.product_id = ?i
       ORDER BY g.priority, s.position, s.step_id",
        $product_id
    );

    $used_step_ids = array_map(static function ($row) {
        return (int) $row['step_id'];
    }, $ip5_gte_product_steps);

    Tygh::$app['view']->assign([
        'steps_global'                       => $steps_global,
        'ip5_gte_used_steps'                 => $used_step_ids,
        'ip5_gte_product_steps'              => $ip5_gte_product_steps,
        'is_allowed_to_create_ip5_gte_steps' => fn_check_view_permissions('ip5_gte_steps.update', Http::POST),
    ]);
}
