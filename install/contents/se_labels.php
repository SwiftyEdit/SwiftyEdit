<?php

$database = "content";
$table_name = "se_labels";

/**
 * Columns: SQL definition and field type (see app/functions/functions.fieldtypes.php).
 * The types take effect once the migration in $columns_since is recorded in
 * se_migrations; until then, writes pass through unchanged.
 */
$columns = array(
    "label_id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "label_custom_id" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'slug'],
    "label_color" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "label_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "label_description" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text']
);
$columns_since = '2026_12_04_000002_raw_tags_labels';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
