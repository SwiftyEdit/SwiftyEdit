<?php

/**
 * database for price groups
 */

$database = "posts";
$table_name = "se_prices";

$columns = array(
    "id" => ['sql' => 'INTEGER(50) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    // products reference the group by this hash (product_price_group)
    "hash" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'hash'],
    "title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "unit" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "unit_content" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "amount" => ['sql' => 'INTEGER(100)', 'type' => 'int'],
    "tax" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    // decimal comma like "21,84873950"
    "price_net" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'price'],
    "price_volume_discount" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json']
);
$columns_since = '2026_12_05_000009_raw_price_groups';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
