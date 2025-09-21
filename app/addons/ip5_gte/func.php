<?php
use Tygh\Registry;

defined('BOOTSTRAP') or die('Access denied');

/**
 * Инсталлятор/миграции схем.
 */
function fn_ip5_gte_install()
{
    $prefix    = Registry::get('config.table_prefix');
    $tbl_steps = $prefix . 'ip5_gte_steps';
    $tbl_items = $prefix . 'ip5_gte_items';

    // steps: добавляем status и owner_product_id при необходимости
    $has_steps = (bool) db_get_field(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?s", $tbl_steps
    );
    if ($has_steps) {
        $has_status = (bool) db_get_field(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?s AND COLUMN_NAME = 'status'", $tbl_steps
        );
        if (!$has_status) {
            db_query("ALTER TABLE ?:ip5_gte_steps ADD COLUMN `status` CHAR(1) NOT NULL DEFAULT 'A' AFTER `position`");
            db_query("UPDATE ?:ip5_gte_steps SET status = 'A'");
        }
        $has_owner = (bool) db_get_field(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?s AND COLUMN_NAME = 'owner_product_id'", $tbl_steps
        );
        if (!$has_owner) {
            db_query("ALTER TABLE ?:ip5_gte_steps ADD COLUMN `owner_product_id` MEDIUMINT(8) UNSIGNED NOT NULL DEFAULT 0 AFTER `status`");
            db_query("ALTER TABLE ?:ip5_gte_steps ADD KEY `owner_product_id` (`owner_product_id`)");
        }
    }

    // items: если нет — создать; если есть — довести до актуальной схемы
    $has_items = (bool) db_get_field(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?s", $tbl_items
    );

    if (!$has_items) {
        db_query("
            CREATE TABLE IF NOT EXISTS ?:ip5_gte_items (
                step_id    MEDIUMINT(8)  UNSIGNED NOT NULL,
                product_id MEDIUMINT(8)  UNSIGNED NOT NULL,
                amount     SMALLINT(5)   UNSIGNED NOT NULL DEFAULT 1,
                priority   SMALLINT(5)   UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (step_id, product_id),
                KEY step_id (step_id),
                KEY priority (priority)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        return;
    }

    $cols = db_get_hash_array("SHOW COLUMNS FROM ?:ip5_gte_items", 'Field');
    $has_linked   = isset($cols['linked_product_id']);
    $has_amount   = isset($cols['amount']);
    $has_priority = isset($cols['priority']);

    if ($has_linked) {
        db_query("
            CREATE TABLE IF NOT EXISTS ?:ip5_gte_items__new (
                step_id    MEDIUMINT(8)  UNSIGNED NOT NULL,
                product_id MEDIUMINT(8)  UNSIGNED NOT NULL,
                amount     SMALLINT(5)   UNSIGNED NOT NULL DEFAULT 1,
                priority   SMALLINT(5)   UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (step_id, product_id),
                KEY step_id (step_id),
                KEY priority (priority)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        db_query("
            INSERT IGNORE INTO ?:ip5_gte_items__new (step_id, product_id, amount, priority)
            SELECT step_id, linked_product_id, 1, priority
            FROM ?:ip5_gte_items
        ");

        db_query("DROP TABLE ?:ip5_gte_items");
        db_query("RENAME TABLE ?:ip5_gte_items__new TO ?:ip5_gte_items");
        return;
    }

    if (!$has_amount) {
        db_query("ALTER TABLE ?:ip5_gte_items ADD COLUMN `amount` SMALLINT(5) UNSIGNED NOT NULL DEFAULT 1 AFTER product_id");
    }
    if (!$has_priority) {
        db_query("ALTER TABLE ?:ip5_gte_items ADD COLUMN `priority` SMALLINT(5) UNSIGNED NOT NULL DEFAULT 0");
    }

    // PK (step_id, product_id)
    $pk_ok = (bool) db_get_field("
        SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?s
          AND INDEX_NAME = 'PRIMARY'
          AND COLUMN_NAME IN ('step_id','product_id')
    ", $tbl_items);
    if (!$pk_ok) {
        db_query("ALTER TABLE ?:ip5_gte_items DROP PRIMARY KEY");
        db_query("ALTER TABLE ?:ip5_gte_items ADD PRIMARY KEY (`step_id`, `product_id`)");
    }
}

/**
 * Витрина: получить шаги с одним «лучшем» товаром (учёт требуемого кол-ва и остатка).
 */
function fn_ip5_gte_get_steps_with_products($product_id, $lang_code = CART_LANGUAGE)
{
    $product_id = (int) $product_id;
    if (!$product_id) {
        return [];
    }

    $has_gte = (bool) db_get_field(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?s",
        Registry::get('config.table_prefix') . 'ip5_gte'
    );
    if (!$has_gte) {
        return [];
    }

    $steps = db_get_array(
        "SELECT g.step_id, g.priority, s.step_name
         FROM ?:ip5_gte AS g
         INNER JOIN ?:ip5_gte_steps AS s ON s.step_id = g.step_id
         WHERE g.product_id = ?i AND s.status = 'A'
         ORDER BY g.priority ASC, s.position ASC, s.step_id ASC",
        $product_id
    );
    if (!$steps) {
        return [];
    }

    $step_ids = array_column($steps, 'step_id');

    $rows = db_get_array("
        SELECT i.step_id, i.product_id, i.priority, i.amount AS required, p.amount AS stock
        FROM ?:ip5_gte_items AS i
        INNER JOIN ?:products AS p ON p.product_id = i.product_id AND p.status = 'A'
        WHERE i.step_id IN (?n)
        ORDER BY i.step_id, i.priority ASC, i.product_id
    ", $step_ids);

    $candidates = [];
    foreach ($rows as $r) {
        $sid = (int) $r['step_id'];
        if (isset($candidates[$sid])) {
            continue;
        }
        $required = max(1, (int) $r['required']);
        $stock    = max(0, (int) $r['stock']);
        if ($stock >= $required) {
            $candidates[$sid] = [
                'product_id' => (int) $r['product_id'],
                'required'   => $required,
            ];
        }
    }

    // Выбрать, какой товар показывать на витрине (первый в наличии, иначе первый по приоритету)
    foreach ($steps as &$st) {
        $st['shown_product_id'] = fn_ip5_gte_pick_first_available_product($st['step_id']);
    }
    unset($st);

    foreach ($steps as &$s) {
        $s['selected_product'] = [];
    }
    unset($s);

    if (!$candidates) {
        return array_filter($steps, static function ($s) {
            return !empty($s['selected_product']);
        });
    }

    $pids = array_column($candidates, 'product_id');
    list($products,) = fn_get_products([
        'pid'                  => $pids,
        'area'                 => 'C',
        'status'               => 'A',
        'disable_searchanise'  => true,
        'sort_by'              => 'none',
    ], 0, $lang_code);

    fn_gather_additional_products_data($products, [
        'get_icon'                         => true,
        'get_detailed'                     => true,
        'get_additional'                   => true,
        'get_images'                       => true,
        'get_discounts'                    => true,
        'get_options'                      => false,
        'get_features'                     => true,
        'get_variation_features_variants'  => true,
        'get_discussion'                   => true,
    ]);

    $by_id = [];
    foreach ($products as $p) {
        $by_id[(int) $p['product_id']] = $p;
    }

    foreach ($steps as &$s) {
        $sid = (int) $s['step_id'];
        if (empty($candidates[$sid])) {
            continue;
        }
        $pid = (int) $candidates[$sid]['product_id'];
        if (empty($by_id[$pid])) {
            continue;
        }
        $p = $by_id[$pid];
        $p['ip5_gte_amount'] = (int) $candidates[$sid]['required'];
        $s['selected_product'] = $p;
    }
    unset($s);

    return array_filter($steps, static function ($s) {
        return !empty($s['selected_product']);
    });
}

/** Опциональная утилита отвязки шага от товара */
function fn_ip5_gte_unlink_step_from_product($product_id, $step_id)
{
    db_query("DELETE FROM ?:ip5_gte WHERE product_id = ?i AND step_id = ?i", (int) $product_id, (int) $step_id);
    $owner = (int) db_get_field("SELECT owner_product_id FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);
    if ($owner === (int) $product_id) {
        db_query("DELETE FROM ?:ip5_gte_items WHERE step_id = ?i", $step_id);
        db_query("DELETE FROM ?:ip5_gte_steps WHERE step_id = ?i", $step_id);
    } else {
        $links_left = (int) db_get_field("SELECT COUNT(*) FROM ?:ip5_gte WHERE step_id = ?i", $step_id);
        if ($links_left === 0) {
            // можно удалить глобальный шаг, если требуется
        }
    }
}

/**
 * Возвращает product_id, который нужно показать по шагу:
 * 1) первый с остатком > 0 и статусом A, по приоритету;
 * 2) иначе первый по приоритету.
 */
function fn_ip5_gte_pick_first_available_product($step_id)
{
    $pid = (int) db_get_field("
        SELECT i.product_id
        FROM ?:ip5_gte_items AS i
        INNER JOIN ?:products AS p ON p.product_id = i.product_id
        WHERE i.step_id = ?i
          AND p.status = 'A'
          AND p.amount > 0
        ORDER BY i.priority ASC, i.product_id ASC
        LIMIT 1
    ", $step_id);

    if ($pid) {
        return $pid;
    }

    return (int) db_get_field("
        SELECT i.product_id
        FROM ?:ip5_gte_items AS i
        WHERE i.step_id = ?i
        ORDER BY i.priority ASC, i.product_id ASC
        LIMIT 1
    ", $step_id);
}

