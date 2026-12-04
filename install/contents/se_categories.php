<?php

$database = "content";
$table_name = "se_categories";

/**
 * Columns: SQL definition and field type (see app/functions/functions.fieldtypes.php).
 * The types take effect once the migration in $columns_since is recorded in
 * se_migrations; until then, writes pass through unchanged.
 */
$columns = array(
    "cat_id" => ['sql' => 'INTEGER(50) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'uuid'],
    "cat_lang" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'lang'],
    "cat_name" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "cat_name_clean" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'slug'],
    "cat_hash" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'hash'],
    "cat_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "cat_teaser" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_full'],
    "cat_description" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "cat_keywords" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "cat_text" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_full'],
    "cat_thumbnail" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'media_list'],
    "cat_sort" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'int'],
    "cat_counter" => ['sql' => 'INTEGER(50)', 'type' => 'int'],
    "cat_template" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'slug'],
    "cat_template_values" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json_text']
);
$columns_since = '2026_12_04_000001_raw_categories';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
