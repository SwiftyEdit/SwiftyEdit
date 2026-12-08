<?php

/**
 * votings -> 1 = no, 2 = yes for registered useres, 3 = yes for everybody
 *
 * event_guestlist -> 1 = deactivated, 2 = for registered users, 3 = everybody can confirm
 * event_guestlist_public_nbr -> 1 = hide, 2 = show
 * event_guestlist_limit -> empty = no limit, number = limit of guests
 * rss -> on, off
 *
 */

$database = "posts";
$table_name = "se_events";

/**
 * Columns: SQL definition and field type (see app/functions/functions.fieldtypes.php).
 * The types take effect once the migration in $columns_since is recorded in
 * se_migrations; until then, writes pass through unchanged.
 */
$columns = array(
    "id" => ['sql' => 'INTEGER(50) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'uuid'],
    "date" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    "releasedate" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    "lastedit" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    "lastedit_from" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // HTML of the content editor, stored as it is
    "teaser" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "text" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    // <->path<->path<->
    "images" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'media_list'],
    // meta keywords, the tags are in se_tags_relations
    "tags" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // category hashes, joined with <-> - raw: not cut to the VARCHAR(100),
    // three hashes are already longer (SQLite doesn't enforce the length)
    "categories" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "comments" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "author" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "status" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    // "on" or "off" (the column was meant for 1/2)
    "rss" => ['sql' => 'INTEGER(12)', 'type' => 'enum:off,on'],
    "rss_url" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'url'],
    "event_lang" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'lang'],
    "slug" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'slug'],
    "main_category_slug" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'slug'],
    "canonical_url" => ['sql' => "VARCHAR(500) NOT NULL DEFAULT ''", 'type' => 'url'],
    "priority" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "fixed" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "hits" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "votings" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    // label ids, comma separated
    "labels" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "template_values" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json_text'],
    /* meta data */
    "meta_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "meta_description" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    /* events */
    "event_startdate" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    "event_enddate" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    "event_zip" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "event_city" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "event_street" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "event_street_nbr" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    // HTML of the content editor, stored as it is
    "event_price_note" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "event_guestlist" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "event_guestlist_public_nbr" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    // empty = no limit
    "event_guestlist_limit" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text']
);
$columns_since = '2026_12_05_000003_raw_events';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
