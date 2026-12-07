<?php

/**
 * entries of the RSS/Atom feed (public/rss.php), written by add_feed() when
 * a blog post is saved with RSS switched on - one entry per post (feed_subid)
 */

$database = "content";
$table_name = "se_feeds";

$columns = array(
    "feed_id" => ['sql' => 'INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    // "post_<id>"
    "feed_subid" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "feed_name" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "feed_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // the teaser of the post (HTML of the editor)
    "feed_text" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "feed_time" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'timestamp'],
    "feed_url" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'url']
);
$columns_since = '2026_12_07_000004_raw_feeds';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
