<?php

$database = "posts";
$table_name = "se_mailbox";

$columns = array(
    "id" => ['sql' => 'INTEGER(50) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    // not used yet
    "uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "time_created" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    "time_lastedit" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    "time_send" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    // copy of the nick of the author (se_user), stored as it comes from the session
    "autor" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "subject" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // cleaned with HTMLPurifier
    "content" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_full'],
    // 'all' or the id of a user group
    "recipients" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'raw'],
    // status, time and recipient of every sent mail
    "log" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json']
);
$columns_since = '2026_12_07_000003_raw_mailbox';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
