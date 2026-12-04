<?php

$database = "content";
$table_name = "se_tags";

/**
 * Columns: SQL definition and field type (see app/functions/functions.fieldtypes.php).
 * The types take effect once the migration in $columns_since is recorded in
 * se_migrations; until then, writes pass through unchanged.
 */
$columns = array(
    "tag_id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    // tag_name: display value, exactly as typed by the editor (raw text).
    "tag_name" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    // tag_name_clean: lowercased/trimmed form, used for case-insensitive
    // dedup on save and as the filter value in tag links/URLs.
    "tag_name_clean" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'slug']
);
$columns_since = '2026_12_04_000002_raw_tags_labels';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
