<?php

/**
 * post_type -> m = message, i = image, f = file, g = gallery, v = video, l = link
 * post_status -> 1 = public, 2 = draft
 * post_rss -> on, off
 * post_fixed -> 1 = yes, 2 = no
 * post_votings -> 1 = no, 2 = yes for registered useres, 3 = yes for everybody
 */

$database = "posts";
$table_name = "se_posts";

/**
 * Columns: SQL definition and field type (see app/functions/functions.fieldtypes.php).
 * The types take effect once the migration in $columns_since is recorded in
 * se_migrations; until then, writes pass through unchanged.
 */
$columns = array(
	"post_id" => ['sql' => 'INTEGER(50) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
	"post_uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'uuid'],
	"post_type" => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'enum:m,i,f,g,v,l'],
	"post_date" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
	"post_releasedate" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
	"post_lastedit" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
	"post_lastedit_from" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	"post_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	// HTML of the content editor, stored as it is
	"post_teaser" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
	"post_text" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
	// <->path<->path<->
	"post_images" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'media_list'],
	// old tag column, tags are in se_tags_relations
	"post_tags" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	"post_link" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'url'],
	"post_link_text" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	"post_link_hits" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	"post_video_url" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'url'],
	// category hashes, joined with <-> - raw: not cut to the VARCHAR(100),
	// three hashes are already longer (SQLite doesn't enforce the length)
	"post_categories" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
	"post_comments" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	"post_author" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
	"post_source" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
	"post_status" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	// "on" or "off" (the column was meant for 1/2)
	"post_rss" => ['sql' => 'INTEGER(12)', 'type' => 'enum:off,on'],
	"post_rss_url" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'url'],
	"post_lang" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'lang'],
	"post_slug" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'slug'],
	"post_canonical_url" => ['sql' => "VARCHAR(500) NOT NULL DEFAULT ''", 'type' => 'url'],
	"post_hide_detail_page" => ['sql' => 'INTEGER(1)', 'type' => 'int'],
	"main_category_slug" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'slug'],
	"post_priority" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	"post_fixed" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	"post_hits" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	"post_votings" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	// label ids, comma separated
	"post_labels" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
	// not used so far
	"post_attachments" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	"post_template_values" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json_text'],
	/* plugin addon fields, see acp/core/functions_addons.php:se_render_record_addons() */
	"addon_string" => ['sql' => "VARCHAR(500) NOT NULL DEFAULT ''", 'type' => 'json'],
	/* meta data */
	"post_meta_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	"post_meta_description" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
	/* files */
	"post_file_attachment" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
	"post_file_attachment_hits" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
	"post_file_attachment_external" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'url'],
	"post_file_license" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
	"post_file_version" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text']
);
$columns_since = '2026_12_05_000002_raw_posts';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
