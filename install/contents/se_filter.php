<?php

/**
 * filter for products
 * for example COLOR -> RED, GREEN, BLUE
 * filter_type - 1 -> group 2 -> value
 * filter_parent_id int if it's a value of a group (NULL for groups)
 * filter_input_type - 1 -> radio 2 -> checkbox 3 -> range
 * filter_categories -> csv string of category hashes or "all"
 */

$database = "content";
$table_name = "se_filter";

/**
 * Columns: SQL definition and field type (see app/functions/functions.fieldtypes.php).
 * The types take effect once the migration in $columns_since is recorded in
 * se_migrations; until then, writes pass through unchanged.
 */
$columns = array(
    "filter_id" => ['sql' => 'INTEGER(50) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "filter_parent_id" => ['sql' => "INTEGER(12)", 'type' => 'int'],
    "filter_hash" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'hash'],
    // the frontend builds the filter urls from the slugs
    "filter_slug" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'slug'],
    "filter_lang" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'lang'],
    // exactly as typed by the editor (raw text)
    "filter_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // purified html (tooltip in the frontend)
    "filter_description" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'html_full'],
    "filter_type" => ['sql' => "INTEGER(12)", 'type' => 'int'],
    "filter_input_type" => ['sql' => "INTEGER(12)", 'type' => 'int'],
    // not used so far
    "filter_input" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "filter_priority" => ['sql' => "INTEGER(12)", 'type' => 'int'],
    "filter_categories" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text']
);
$columns_since = '2026_12_05_000001_raw_filter';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
