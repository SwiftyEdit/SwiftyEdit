<?php

$database = "content";
$table_name = "se_media";

$columns = array(
  "media_id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
  "media_uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'uuid'],
  "media_lang" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'lang'],
  "media_type" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  // "../images/..." or "../files/..." - paths, replaced by the update helpers as they are
  "media_file" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
  "media_file_hits" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
  "media_thumb" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
  "media_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_description" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_keywords" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_group" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_url" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'url'],
  "media_alt" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_classes" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  // a number, stored as text
  "media_priority" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_text" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
  "media_credit" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_license" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_version" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_meta" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_notes" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
  // label ids, comma separated
  "media_labels" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
  "media_filesize" => ['sql' => "INTEGER(12)", 'type' => 'int'],
  "media_lastedit" => ['sql' => "INTEGER(12)", 'type' => 'timestamp'],
  "media_upload_time" => ['sql' => "INTEGER(12)", 'type' => 'timestamp'],
  "media_upload_from" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text']
  );
$columns_since = '2026_12_05_000008_raw_media';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
