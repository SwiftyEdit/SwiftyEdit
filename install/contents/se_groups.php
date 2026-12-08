<?php

/**
 * group_type -> p = user can decide for himself if he wants to belong to this group
 * group_type -> null or h = hidden group, only administartors can add users to this group
 */

$database = "user";
$table_name = "se_groups";

$columns = array(
    "group_id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    // anything else than p is stored as h (hidden)
    "group_type" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'enum:h,p'],
    // pages reference the group by its name (page_usergroup)
    "group_name" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "group_description" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
    // space separated user ids
    "group_user" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw']
);
$columns_since = '2026_12_07_000001_raw_groups';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
