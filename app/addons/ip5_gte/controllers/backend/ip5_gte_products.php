<?php

use Tygh\Registry;

defined('BOOTSTRAP') or die('Access denied');



/**
 * POST
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Сохранение порядка шагов перетаскиванием
    if ($mode === 'update_step_position') {
        $product_id = (int) ($_REQUEST['product_id'] ?? 0);
        $steps      = (array) ($_REQUEST['steps'] ?? []);

        if (!$product_id || empty($steps)) {
            fn_set_notification('E', __('error'), __('error_no_data'));
            return [CONTROLLER_STATUS_NO_CONTENT];
        }

        foreach ($steps as $index => $step) {
            $step_id  = (int) ($step['step_id'] ?? 0);
            $priority = ($index + 1) * 10;

            if ($step_id > 0) {
                db_query(
                    "UPDATE ?:ip5_gte SET priority = ?i WHERE product_id = ?i AND step_id = ?i",
                    $priority, $product_id, $step_id
                );
            }
        }

        fn_set_notification('N', __('notice'), __('text_changes_saved'));
        return [CONTROLLER_STATUS_REDIRECT, "products.update?product_id={$product_id}&selected_section=ip5_gte"];
    }

    fn_trusted_vars('ip5_gte_items', 'ip5_gte_items_add', 'ip5_gte_step');

    // Пересортировка (резерв, если используете старый endpoint)
    if (
        $mode === 'reorder'
        && !empty($_REQUEST['product_id'])
        && !empty($_REQUEST['steps'])
        && is_array($_REQUEST['steps'])
    ) {
        $product_id = (int) $_REQUEST['product_id'];

        foreach ((array) $_REQUEST['steps'] as $step) {
            $sid      = (int) ($step['step_id'] ?? 0);
            $priority = (int) ($step['priority'] ?? 0);
            if ($sid > 0 && $priority > 0) {
                db_query(
                    "UPDATE ?:ip5_gte SET priority = ?i WHERE product_id = ?i AND step_id = ?i",
                    $priority, $product_id, $sid
                );
            }
        }

        // Перерисовать список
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

    // Создание/обновление привязки шага к товару + состав товаров шага
    if ($mode === 'update') {
        $product_id    = (int) ($_REQUEST['product_id'] ?? 0);
        $step_ctrl     = (array) ($_REQUEST['ip5_gte_step'] ?? []);
        $items_add_all = (array) ($_REQUEST['ip5_gte_items_add'] ?? []);
        $items_all     = (array) ($_REQUEST['ip5_gte_items'] ?? []);
        $step_id_old   = (int)   ($_REQUEST['step_id_old'] ?? 0);

        if (!$product_id) {
            return [CONTROLLER_STATUS_NO_CONTENT];
        }

        // приоритет для связи товар↔шаг
        $max_priority_gte = (int) db_get_field(
            "SELECT MAX(priority) FROM ?:ip5_gte WHERE product_id = ?i", $product_id
        );
        $priority = $max_priority_gte + 10;

        if ($step_id_old) {
            // если редактируем существующую связь — берём текущий приоритет
            $priority_db = (int) db_get_field(
                "SELECT priority FROM ?:ip5_gte WHERE product_id = ?i AND step_id = ?i",
                $product_id, $step_id_old
            );
            if ($priority_db > 0) {
                $priority = $priority_db;
            }
            if (isset($step_ctrl['priority']) && (int) $step_ctrl['priority'] > 0) {
                $priority = (int) $step_ctrl['priority'];
            }
        }

        $step_id = 0;

        // === 1) Привязка товара к шагу (создать/выбрать) ===
        if ($step_id_old) {
            $step_id = $step_id_old;

            // гарантированно есть строка связи
            db_query("REPLACE INTO ?:ip5_gte ?e", [
                'product_id' => $product_id,
                'step_id'    => $step_id,
                'priority'   => $priority,
            ]);
        } else {
            // создаём новую привязку
            $mode_sel = (string) ($step_ctrl['mode'] ?? 'new');

            if ($mode_sel === 'new') {
                $owner_product_id = !empty($step_ctrl['only_this_product']) ? $product_id : 0;
                $step_name        = trim((string) ($step_ctrl['new_step_name'] ?? ''));

                if ($step_name === '') {
                    fn_set_notification('E', __('error'), __('error_validator_required', ['[field]' => __('ip5_gte.step_name')]));
                    return [CONTROLLER_STATUS_NO_CONTENT];
                }

                $max_position = (int) db_get_field("SELECT MAX(position) FROM ?:ip5_gte_steps");
                $new_position = $max_position ? $max_position + 10 : 10;

                $step_id = (int) db_query("INSERT INTO ?:ip5_gte_steps ?e", [
                    'step_name'        => $step_name,
                    'status'           => 'A',
                    'position'         => $new_position,
                    'owner_product_id' => $owner_product_id,
                ]);
            } else {
                $step_id = (int) ($step_ctrl['step_id'] ?? 0);
            }

            if ($step_id) {
                db_query("REPLACE INTO ?:ip5_gte ?e", [
                    'product_id' => $product_id,
                    'step_id'    => $step_id,
                    'priority'   => $priority,
                ]);
            }
        }

        // === 2) Если пытаемся менять состав товаров в ГЛОБАЛЬНОМ/РАЗДЕЛЯЕМОМ шаге — форкаем его ===
        // считаем, что есть попытка менять состав, если пришли товары из пикера или изменения строк
        $has_add   = ($step_id > 0 && !empty($items_add_all[$step_id])) || (!$step_id_old && !empty($items_add_all[0]));
        $has_edit  = ($step_id > 0 && isset($items_all[$step_id]) && is_array($items_all[$step_id]));
        $need_fork = false;

        if ($step_id > 0 && ($has_add || $has_edit)) {
            $owner_id     = (int) db_get_field("SELECT owner_product_id FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);
            $links_count  = (int) db_get_field("SELECT COUNT(*) FROM ?:ip5_gte WHERE step_id = ?i", $step_id);

            // форкаем если шаг глобальный (owner=0) ИЛИ шаг разделяется несколькими товарами
            if ($owner_id === 0 || $links_count > 1) {
                $need_fork = true;
            }
        }

        if ($need_fork) {
            // 2.1) Создаём копию шага под текущий товар
            $src = db_get_row("SELECT step_name, status, position FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);

            $max_position = (int) db_get_field("SELECT MAX(position) FROM ?:ip5_gte_steps");
            $new_position = $max_position ? $max_position + 10 : 10;

            $new_step_id = (int) db_query("INSERT INTO ?:ip5_gte_steps ?e", [
                'step_name'        => $src['step_name'],
                'status'           => $src['status'],
                'position'         => $new_position,
                'owner_product_id' => $product_id,
            ]);

            // 2.2) Копируем товары шага
            db_query("
                INSERT INTO ?:ip5_gte_items (step_id, product_id, amount, priority)
                SELECT ?i, product_id, amount, priority
                FROM ?:ip5_gte_items
                WHERE step_id = ?i
            ", $new_step_id, $step_id);

            // 2.3) Переключаем связь только у текущего товара
            db_query("UPDATE ?:ip5_gte SET step_id = ?i WHERE product_id = ?i AND step_id = ?i", $new_step_id, $product_id, $step_id);

            $step_id = $new_step_id; // дальше работаем уже с копией
        }

        // === 3) Добавление товаров из пикера (только для ТЕКУЩЕГО шага) ===
        $added_ids = [];
        if ($step_id > 0 && isset($items_add_all[$step_id])) {
            $added_ids = (array) $items_add_all[$step_id];
        } elseif (!$step_id_old && isset($items_add_all[0])) {
            $added_ids = (array) $items_add_all[0];
        }
        $added_ids = array_unique(array_map('intval', $added_ids));

        if (!empty($added_ids) && $step_id > 0) {
            // исключаем то, что уже есть в текущем шаге
            $existing_items = db_get_fields(
                "SELECT product_id FROM ?:ip5_gte_items WHERE step_id = ?i AND product_id IN (?n)",
                $step_id, $added_ids
            );

            // не даём дублировать товар в других шагах ЭТОГО же товара
            $forbidden_ids = db_get_fields(
                "SELECT i.product_id
                 FROM ?:ip5_gte_items AS i
                 INNER JOIN ?:ip5_gte AS g ON g.step_id = i.step_id
                 WHERE g.product_id = ?i AND i.step_id <> ?i",
                $product_id, $step_id
            );

            $added_ids = array_diff($added_ids, $existing_items, $forbidden_ids);

            if (!empty($forbidden_ids)) {
                fn_set_notification('W', __('warning'), __('text_products_skipped'));
            }

            $max_priority = (int) db_get_field(
                "SELECT COALESCE(MAX(priority), 0) FROM ?:ip5_gte_items WHERE step_id = ?i",
                $step_id
            );
            $current_priority = $max_priority;

            foreach ($added_ids as $pid) {
                db_query("REPLACE INTO ?:ip5_gte_items ?e", [
                    'step_id'    => $step_id,
                    'product_id' => $pid,
                    'amount'     => 1,           // <-- новое поле (по умолчанию 1)
                    'priority'   => 0,
                ]);
            }
        }

        // === 4) Обновление/удаление существующих строк ТОЛЬКО текущего шага ===
        if ($step_id > 0 && isset($items_all[$step_id]) && is_array($items_all[$step_id])) {
            foreach ($items_all[$step_id] as $pid => $row) {
                $pid = (int) $pid;

                if (!empty($row['_delete'])) {
                    db_query("DELETE FROM ?:ip5_gte_items WHERE step_id = ?i AND product_id = ?i", $step_id, $pid);
                } else {
                    $p = isset($row['priority']) ? (int) $row['priority'] : 0;
                    $a = isset($row['amount'])   ? (int) $row['amount']   : 1;
                    if ($a < 1) { $a = 1; }

                    db_query("REPLACE INTO ?:ip5_gte_items ?e", [
                        'step_id'    => $step_id,
                        'product_id' => $pid,
                        'amount'     => $a,      // <-- сохраняем количество
                        'priority'   => $p,
                    ]);
                }
            }
        }

        // === 5) Перерисовать список шагов товара
        if (defined('AJAX_REQUEST')) {
            $ip5_gte_product_steps = db_get_array(
                "SELECT g.step_id, g.priority, s.step_name, s.status
                 FROM ?:ip5_gte AS g
                 INNER JOIN ?:ip5_gte_steps AS s ON s.step_id = g.step_id
                 WHERE g.product_id = ?i
                 ORDER BY g.priority, s.position, s.step_id",
                $product_id
            );

            Tygh::$app['view']->assign('product_data', ['product_id' => $product_id]);
            Tygh::$app['view']->assign('ip5_gte_product_steps', $ip5_gte_product_steps);

            Tygh::$app['ajax']->assignHtml(
                'update_ip5_gte_list',
                Tygh::$app['view']->fetch('addons/ip5_gte/views/ip5_gte_products/components/product_steps_list.tpl')
            );

            fn_set_notification('N', __('notice'), __('text_changes_saved'));
            return [CONTROLLER_STATUS_NO_CONTENT];
        }

        return [CONTROLLER_STATUS_OK];
    }

    // Удаление привязки шага к товару + безопасная зачистка
    if ($mode === 'delete' && !empty($_REQUEST['product_id']) && !empty($_REQUEST['step_id'])) {
        $product_id = (int) $_REQUEST['product_id'];
        $step_id    = (int) $_REQUEST['step_id'];

        db_query("DELETE FROM ?:ip5_gte WHERE product_id = ?i AND step_id = ?i", $product_id, $step_id);

        $owner = (int) db_get_field("SELECT owner_product_id FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);
        if ($owner === $product_id) {
            db_query("DELETE FROM ?:ip5_gte_items WHERE step_id = ?i", $step_id);
            db_query("DELETE FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);
        } else {
            // если глобальный шаг больше нигде не используется — можно (опционально) удалить
            $links_left = (int) db_get_field("SELECT COUNT(*) FROM ?:ip5_gte WHERE step_id = ?i", $step_id);
            if ($links_left === 0) {
                // оставить «в библиотеке» — ничего не делаем
                // либо полностью удалить:
                // db_query("DELETE FROM ?:ip5_gte_items WHERE step_id = ?i", $step_id);
                // db_query("DELETE FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);
            }
        }

        if (defined('AJAX_REQUEST')) {
            $rows = db_get_array(
                "SELECT g.step_id, g.priority, s.step_name, s.status
                 FROM ?:ip5_gte AS g
                 INNER JOIN ?:ip5_gte_steps AS s ON s.step_id = g.step_id
                 WHERE g.product_id = ?i
                 ORDER BY g.priority, s.position, s.step_id",
                $product_id
            );

            Tygh::$app['view']->assign('product_data', ['product_id' => $product_id]);
            Tygh::$app['view']->assign('ip5_gte_product_steps', $rows);

            Tygh::$app['ajax']->assignHtml(
                'update_ip5_gte_list',
                Tygh::$app['view']->fetch('addons/ip5_gte/views/ip5_gte_products/components/product_steps_list.tpl')
            );

            return [CONTROLLER_STATUS_NO_CONTENT];
        }

        $return_url = $_REQUEST['return_url'] ?? ("products.update?product_id={$product_id}&selected_section=ip5_gte");
        return [CONTROLLER_STATUS_OK, $return_url];
    }

    return [CONTROLLER_STATUS_OK];
}













/**
 * GET
 */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // Попап «Добавить/Редактировать шаг у товара»
    if ($mode === 'update') {
        $product_id = (int) ($_REQUEST['product_id'] ?? 0);
        $step_id    = (int) ($_REQUEST['step_id'] ?? 0);

        if (!$product_id) {
            return [CONTROLLER_STATUS_NO_CONTENT];
        }

        $steps_global = db_get_array(
            "SELECT step_id, step_name
             FROM ?:ip5_gte_steps
             WHERE status = 'A' AND owner_product_id = 0
             ORDER BY position, step_id"
        );
        $used = db_get_fields("SELECT step_id FROM ?:ip5_gte WHERE product_id = ?i", $product_id);

        $used_names = db_get_fields(
            "SELECT DISTINCT s.step_name
             FROM ?:ip5_gte_steps AS s
             INNER JOIN ?:ip5_gte AS g ON g.step_id = s.step_id
             WHERE g.product_id = ?i",
            $product_id
        );

        $item = [
            'product_id' => $product_id,
            'step_id'    => $step_id,
            'priority'   => 0,
        ];

        if ($step_id) {
            $item['priority']  = (int) db_get_field(
                "SELECT priority FROM ?:ip5_gte WHERE product_id = ?i AND step_id = ?i",
                $product_id, $step_id
            );
            $item['step_name'] = (string) db_get_field("SELECT step_name FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);

            // Товары шага -> product_id => (priority, amount)
            $rows = db_get_array(
                "SELECT product_id, priority, amount
                   FROM ?:ip5_gte_items
                  WHERE step_id = ?i
               ORDER BY priority, product_id",
                $step_id
            );
            $items = [];
            foreach ($rows as $r) {
                $items[(int) $r['product_id']] = [
                    'priority' => (int) $r['priority'],
                    'amount'   => (int) $r['amount'],
                ];
            }
            Tygh::$app['view']->assign('ip5_gte_items', [$step_id => $items]);

            // --- Остатки по товарам шага (для отображения в попапе) ---
            $stock_by_pid = [];
            if (!empty($items)) {
                $pids = array_keys($items);
                $stock_by_pid = db_get_hash_single_array(
                    "SELECT product_id, amount FROM ?:products WHERE product_id IN (?n)",
                    ['product_id', 'amount'],
                    $pids
                );
            }
            Tygh::$app['view']->assign('ip5_gte_stock', $stock_by_pid);

        }

        // список ID, которые уже используются в других шагах текущего товара (прятать в пикере)
        $exclude_ids = db_get_fields("
            SELECT DISTINCT i.product_id
            FROM ?:ip5_gte_items AS i
            INNER JOIN ?:ip5_gte AS g ON g.step_id = i.step_id
            WHERE g.product_id = ?i ?p",
            $product_id,
            $step_id ? db_quote("AND i.step_id <> ?i", $step_id) : ""
        );
        Tygh::$app['view']->assign('ip5_gte_exclude_ids', $exclude_ids);

        $dialog_suffix = uniqid('gte_');

        Tygh::$app['view']->assign([
            'product_id'                 => $product_id,
            'item'                       => $item,
            'steps_global'               => $steps_global,
            'ip5_gte_used_steps'         => $used,
            'ip5_gte_used_step_names'    => $used_names,
            'ip5_gte_dialog_suffix'      => $dialog_suffix,
        ]);

        return [CONTROLLER_STATUS_OK];
    }

    // Удаление через GET (AJAX)
    if ($mode === 'delete' && !empty($_REQUEST['product_id']) && !empty($_REQUEST['step_id'])) {
        $product_id = (int) $_REQUEST['product_id'];
        $step_id    = (int) $_REQUEST['step_id'];

        db_query("DELETE FROM ?:ip5_gte WHERE product_id = ?i AND step_id = ?i", $product_id, $step_id);

        $owner = (int) db_get_field("SELECT owner_product_id FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);
        if ($owner === $product_id) {
            db_query("DELETE FROM ?:ip5_gte_items WHERE step_id = ?i", $step_id);
            db_query("DELETE FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);
        }

        $return_url = $_REQUEST['return_url'] ?? ("products.update?product_id={$product_id}&selected_section=ip5_gte");

        if (defined('AJAX_REQUEST')) {
            $rows = db_get_array(
                "SELECT g.step_id, g.priority, s.step_name, s.status
                 FROM ?:ip5_gte AS g
                 INNER JOIN ?:ip5_gte_steps AS s ON s.step_id = g.step_id
                 WHERE g.product_id = ?i
                 ORDER BY g.priority, s.position, s.step_id",
                $product_id
            );

            $view = Registry::get('view');
            $view->assign('product_data', ['product_id' => $product_id]);
            $view->assign('ip5_gte_product_steps', $rows);

            Tygh::$app['ajax']->assignHtml(
                'update_ip5_gte_list',
                $view->fetch('addons/ip5_gte/views/ip5_gte_products/components/product_steps_list.tpl')
            );

            return [CONTROLLER_STATUS_NO_CONTENT];
        }

        return [CONTROLLER_STATUS_OK, $return_url];
    }
}
