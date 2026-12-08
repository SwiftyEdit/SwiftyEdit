<?php

/**
 * snippet_type    -> snippet_core, snippet or shortcode
 *                    -> post_feature, post_option (shop features and options)
 */

$database = "content";
$table_name = "se_snippets";

/**
 * Columns: SQL definition and field type (see app/functions/functions.fieldtypes.php).
 * The types take effect once the migration in $columns_since is recorded in
 * se_migrations; until then, writes pass through unchanged.
 */
$columns = array(
    "snippet_id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "snippet_uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'uuid'],
    // snippet, snippet_core, shortcode, post_feature, post_option - plugins may add their own
    "snippet_type" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_shortcode" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    // part of the cache file name, the writer cleans it (clean_filename)
    "snippet_name" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // HTML of the content editor, stored as it is - features: purified HTML,
    // options: the values as JSON
    "snippet_content" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "snippet_teaser" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "snippet_keywords" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_classes" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_permalink" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'url'],
    "snippet_permalink_name" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_permalink_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_permalink_classes" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // path<->path, a single image is stored as path<->
    "snippet_images" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'media_list'],
    "snippet_groups" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // label ids, comma separated
    "snippet_labels" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_template" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_theme" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_notes" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
    "snippet_lastedit" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'timestamp'],
    "snippet_lastedit_from" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_lang" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'lang'],
    "snippet_status" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "snippet_priority" => ['sql' => 'INTEGER(12)', 'type' => 'int']
);
$columns_since = '2026_12_05_000004_raw_snippets';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
