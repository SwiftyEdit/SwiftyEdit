<?php
	
/**
 * database for orders
 *
 * user_id - user id of the client
 * order_time timestring
 * order_status [1 = order is processing] [2 = order is completed] [3 = order is canceled]
 * order_status_payment [1 = payment is not done] [2 = payment is done]
 * order_status_shipping [1 = shipping is not done] [2 = shipping is done]
 *
 * order_products JSON String from products id, title, amount, price_net, tax
 * order_withdrawal_requested unix timestamp of the customer's withdrawal request, empty/0 if none
 *
 */
 
$database = 'content';
$table_name = 'se_orders';

$columns = array(
    "id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'raw'],
    // NULL for guest orders
    "user_id" => ['sql' => 'INTEGER(12)', 'type' => 'raw'],
    "order_nbr" => ['sql' => "VARCHAR(25) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "order_time" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    // plain text, one address line per row (see se_order_legacy_row())
    "order_shipping_address" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
    "order_invoice_address" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
    "order_invoice_mail" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "order_status" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "order_status_shipping" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "order_status_payment" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "order_currency" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "order_price_total" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    // JSON of the cart items - title, product number, options comment and its
    // label are raw text, options stay html (see se_order_products_map())
    "order_products" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'raw'],
    "order_shipping_type" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "order_shipping_costs" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "order_payment_type" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "order_payment_costs" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "order_user_comment" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
    "order_admin_comment" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
    // NULL or 0 if there is no withdrawal request
    "order_withdrawal_requested" => ['sql' => 'INTEGER(12)', 'type' => 'raw']
);
$columns_since = '2026_12_08_000003_raw_carts_orders';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
