<?php

/**
 * database used for delivery areas
 * status - 1 = active 2 = inactive
 * tax - 1 = active 2 = inactive
 */

$database = "content";
$table_name = "se_delivery_areas";

$columns = [
    "id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "status" => ['sql' => "BOOLEAN NOT NULL DEFAULT 1", 'type' => 'enum:1,2'],
    // ISO 3166 alpha-2, checked against the country list by the writer
    "code" => ['sql' => "VARCHAR(2) NOT NULL DEFAULT ''", 'type' => 'text'],
    // English name from the country list
    "name" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "tax" => ['sql' => "BOOLEAN NOT NULL DEFAULT 1", 'type' => 'enum:1,2']
];
$columns_since = '2026_12_08_000001_raw_delivery_areas';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
