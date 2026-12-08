<?php

/**
 * database for shopping carts
 *
 * user_id for registered users
 * user_hash for visitors (we use $_SESSION['visitor_csrf_token'])
 *
 */

$database = 'content';
$table_name = 'se_carts';

$columns = array(
    "cart_id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "cart_time" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "cart_user_hash" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    // empty for visitors
    "cart_user_id" => ['sql' => 'INTEGER(12)', 'type' => 'raw'],
    "cart_parent_id" => ['sql' => 'INTEGER(12) NOT NULL DEFAULT 0', 'type' => 'int'],
    "cart_product_id" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "cart_product_uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'raw'],
    // product url, html-encoded - stays as it is until routing is converted
    "cart_product_slug" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "cart_product_amount" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "cart_product_tax" => ['sql' => 'INTEGER(12)', 'type' => 'raw'],
    "cart_product_price_net" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "cart_product_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // html built by se_build_cart_option_string() from the allowed values, escaped there
    "cart_product_options" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "cart_product_options_comment" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
    "cart_product_number" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "cart_status" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'raw']
);
$columns_since = '2026_12_08_000003_raw_carts_orders';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
