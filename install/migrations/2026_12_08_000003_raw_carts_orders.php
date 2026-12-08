<?php

/**
 * se_carts + se_orders: store the texts raw (TODO §18, raw data storage).
 * Both tables are converted together, a cart line ends up in the order.
 *
 * se_carts: title, product number and options comment were stored
 * html-encoded (copied from the legacy product view, the comment through
 * clean_visitors_input()) - decoded once.
 *
 * se_orders:
 * - invoice and shipping address were stored as html: the encoded address
 *   fields joined with <br>. Now plain text, one line per address line.
 * - order_products (JSON of the cart items): title, product number, options
 *   comment and its label decoded. The options stay html - built by
 *   se_build_cart_option_string() from the allowed values.
 * - customer comment, admin comment and invoice mail decoded.
 *
 * Escaping happens on output from now on; themes, mails and payment plugins
 * get the old format through se_cart_legacy_row() / se_order_legacy_row()
 * until V3.
 *
 * Not converted: product urls (slug), they stay as they are until routing
 * is converted (like the url fields of pages and products).
 *
 * With this migration recorded, the field types of both tables take effect
 * (install/contents/se_carts.php, se_orders.php - $columns_since).
 *
 * Before anything is changed, both tables are written to
 * data/backups/migration_raw_carts_orders_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $decode = static fn(string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $carts = $db_content->select('se_carts', '*') ?: [];
    $orders = $db_content->select('se_orders', '*') ?: [];

    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_carts_orders_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_carts' => $carts, 'se_orders' => $orders], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    foreach ($carts as $row) {
        $data = [];
        foreach (['cart_product_title', 'cart_product_number', 'cart_product_options_comment'] as $column) {
            if (!isset($row[$column]) || !is_string($row[$column])) {
                continue;
            }
            $value = $decode($row[$column]);
            if ($value !== $row[$column]) {
                $data[$column] = $value;
            }
        }
        if (!empty($data)) {
            $db_content->update('se_carts', $data, ['cart_id' => (int) $row['cart_id']]);
        }
    }

    foreach ($orders as $row) {
        $data = [];

        // address html -> one plain text line per address line
        foreach (['order_invoice_address', 'order_shipping_address'] as $column) {
            if (!isset($row[$column]) || !is_string($row[$column])) {
                continue;
            }
            $lines = preg_split('/<br\s*\/?>/i', $row[$column]) ?: [];
            $value = implode("\n", array_map(static fn($line) => trim($decode(strip_tags($line))), $lines));
            if ($value !== $row[$column]) {
                $data[$column] = $value;
            }
        }

        foreach (['order_user_comment', 'order_admin_comment', 'order_invoice_mail'] as $column) {
            if (!isset($row[$column]) || !is_string($row[$column])) {
                continue;
            }
            $value = $decode($row[$column]);
            if ($value !== $row[$column]) {
                $data[$column] = $value;
            }
        }

        // text fields of the ordered products, the JSON is only rewritten if one changed
        $items = is_string($row['order_products'] ?? null) ? json_decode($row['order_products'], true) : null;
        if (is_array($items)) {
            $changed = $items;
            foreach ($changed as $key => $item) {
                if (!is_array($item)) {
                    continue;
                }
                foreach (['title', 'product_number', 'options_comment', 'options_comment_label'] as $field) {
                    if (isset($item[$field]) && is_string($item[$field])) {
                        $changed[$key][$field] = $decode($item[$field]);
                    }
                }
            }
            if ($changed !== $items) {
                $encoded = json_encode($changed, JSON_FORCE_OBJECT);
                if ($encoded !== false) {
                    $data['order_products'] = $encoded;
                }
            }
        }

        if (!empty($data)) {
            $db_content->update('se_orders', $data, ['id' => (int) $row['id']]);
        }
    }
};
