<?php

/**
 * database for wishlists
 *
 * one row per named list, owned by a logged-in user (no guest ownership)
 * slug is a random uuid, generated once, independent of is_public
 */

$database = "content";
$table_name = "se_wishlists";

$columns = array(
    "id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "user_id" => ['sql' => 'INTEGER(12) NOT NULL', 'type' => 'int'],
    // plain text, stored raw from the start - escaped on output
    "name" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "description" => ['sql' => "TEXT NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
    "is_public" => ['sql' => "BOOLEAN NOT NULL DEFAULT 0", 'type' => 'enum:0,1'],
    "slug" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "created_at" => ['sql' => 'INTEGER(12) NOT NULL DEFAULT 0', 'type' => 'int']
);
// the texts were always stored raw, nothing to convert - types active right away
$columns_since = '';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
