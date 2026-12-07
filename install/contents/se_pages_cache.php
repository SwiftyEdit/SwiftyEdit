<?php

/**
 * must be a duplicate of se_pages.php
 * except $table_name and columns 'page_id_original', 'page_cache_type'
 */

$database = "content";
$table_name = "se_pages_cache";

/**
 * Columns: SQL definition and field type (see app/functions/functions.fieldtypes.php).
 * The types take effect once the migration in $columns_since is recorded in
 * se_migrations; until then, writes pass through unchanged.
 */
$columns = array(
	"page_id" => ['sql' => 'INTEGER(50) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],

	"page_id_original" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	"page_cache_type" => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],

	"page_parent_id" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	"position" => ['sql' => 'INTEGER(12) NOT NULL DEFAULT 0', 'type' => 'int'],
    "page_custom_id" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "page_custom_classes" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "page_hits" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	"page_priority" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	"page_language" => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_linkname" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_permalink" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
	"page_permalink_short" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'raw'],
	"page_permalink_short_cnt" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "page_canonical_url" => ['sql' => "VARCHAR(500) NOT NULL DEFAULT ''", 'type' => 'url'],
    "page_translation_urls" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'raw'],
	"page_target" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_type_of_use" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_redirect" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
	"page_redirect_code" => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_funnel_uri" => ['sql' => "VARCHAR(500) NOT NULL DEFAULT ''", 'type' => 'raw'],
	"page_classes" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_hash" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_psw" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
	"page_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_status" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	// comma separated names of user groups (se_groups.group_name, up to 50 characters each)
	"page_usergroup" => ['sql' => "VARCHAR(1000) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_content" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
	"page_content_source" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'raw'],
	"page_sort" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_lastedit" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'timestamp'],
	"page_lastedit_from" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_meta_author" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_schema_type" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_meta_date" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'timestamp'],
	"page_meta_keywords" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_meta_description" => ['sql' => "VARCHAR(500) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_meta_robots" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_thumbnail" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_favicon" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_template" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_template_layout" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_template_stylesheet" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_template_values" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json_text'],
	"page_modul" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_modul_query" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	"addon_string" => ['sql' => "VARCHAR(500) NOT NULL DEFAULT ''", 'type' => 'json'],
	"page_posts_categories" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
	"page_posts_types" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_authorized_users" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	"page_version" => ['sql' => 'INTEGER(50)', 'type' => 'int'],
	"page_version_date" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'timestamp'],
  "page_labels" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
  "page_categories" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "page_categories_mode" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
  "page_comments" => ['sql' => 'INTEGER(12)', 'type' => 'int']
	
  );
$columns_since = '2026_12_05_000005_raw_pages';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);