<?php

use Tygh\Registry;

defined('BOOTSTRAP') or die('Access denied');

/**
 * POST
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // DnD: сохранение порядка шагов у товара
    if ($mode === 'reorder'
        && !empty($_REQUEST['step_ids'])
        && is_array($_REQUEST['step_ids'])
    ) {
        $product_id = (int) $_REQUEST['product_id'];

        $pos = 10;
        foreach ((array) $_REQUEST['step_ids'] as $sid) {
            $sid = (int) $sid;
            db_query("UPDATE ?:ip5_gte_steps SET position = ?i WHERE step_id = ?i", $pos, $sid);
            $pos += 10;
        }

        // перерисовать список
        $rows = db_get_array(
            "SELECT g.step_id, g.priority, s.step_name, s.status
         FROM ?:ip5_gte AS g
         INNER JOIN ?:ip5_gte_steps AS s ON s.step_id = g.step_id
         WHERE g.product_id = ?i
         ORDER BY g.priority, s.position, s.step_id",
            $product_id
        );

        $view = Tygh::$app['view'];
        $view->assign('product_data', ['product_id' => $product_id]);
        $view->assign('ip5_gte_product_steps', $rows);

        Tygh::$app['ajax']->assignHtml(
            'update_ip5_gte_list',
            $view->fetch('addons/ip5_gte/views/ip5_gte_products/components/product_steps_list.tpl')
        );

        return [CONTROLLER_STATUS_NO_CONTENT];
    }


    // Создание/обновление шага
    if ($mode === 'update') {
        $step_data = (array) ($_REQUEST['step_data'] ?? []);

        if (!empty($_REQUEST['step_id'])) {
            $step_id = (int) $_REQUEST['step_id'];
            db_query("UPDATE ?:ip5_gte_steps SET ?u WHERE step_id = ?i", $step_data, $step_id);
        } else {
            // В manage создаём только ГЛОБАЛЬНЫЕ шаги
            $step_data['owner_product_id'] = 0;
            db_query("INSERT INTO ?:ip5_gte_steps ?e", $step_data);
        }

        if (defined('AJAX_REQUEST')) {
            $steps = db_get_array(
                "SELECT s.*,
                        IF(s.owner_product_id = 0, '', pd.product) AS owner_product
                 FROM ?:ip5_gte_steps AS s
                 LEFT JOIN ?:product_descriptions AS pd
                    ON pd.product_id = s.owner_product_id
                   AND pd.lang_code = ?s
                 ORDER BY s.position, s.step_id",
                DESCR_SL
            );

            Tygh::$app['view']->assign('steps', $steps);
            $html = Tygh::$app['view']->fetch('addons/ip5_gte/views/ip5_gte_steps/components/steps_table.tpl');
            Tygh::$app['ajax']->assignHtml('update_ip5_gte_steps_list', $html);

            return [CONTROLLER_STATUS_NO_CONTENT];
        }

        return [CONTROLLER_STATUS_OK, 'ip5_gte_steps.manage'];
    }

    // Удаление одного
    if ($mode === 'delete' && !empty($_REQUEST['step_id'])) {
        $step_id = (int) $_REQUEST['step_id'];
        db_query("DELETE FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);
        db_query("DELETE FROM ?:ip5_gte WHERE step_id = ?i", $step_id);
        db_query("DELETE FROM ?:ip5_gte_items WHERE step_id = ?i", $step_id);

        return [CONTROLLER_STATUS_OK, 'ip5_gte_steps.manage'];
    }

    return [CONTROLLER_STATUS_OK];
}











/**
 * GET
 */
if ($mode === 'manage') {
    $steps = db_get_array(
        "SELECT s.*,
                IF(s.owner_product_id = 0, '', pd.product) AS owner_product
         FROM ?:ip5_gte_steps AS s
         LEFT JOIN ?:product_descriptions AS pd
            ON pd.product_id = s.owner_product_id
           AND pd.lang_code = ?s
         ORDER BY s.position, s.step_id",
        DESCR_SL
    );
    $max_position = (int)db_get_field("SELECT position FROM ?:ip5_gte_steps");
    $max_position = $max_position + 10;
    Registry::get('view')->assign('steps', $steps);
    Registry::get('view')->assign('max_position', $max_position);
}

// Редактирование шага
if ($mode === 'update') {
    if (!empty($_REQUEST['step_id'])) {
        $step_id = (int) $_REQUEST['step_id'];
        $step = db_get_row("SELECT * FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);
        Registry::get('view')->assign('step', $step);
    }
}
