<?php

/**
 * database used for
 *
 * comment_type - p -> comments on pages
 *              - b -> comments on blog posts
 *				- upv -> upvote on blog posts
 *				- dnv -> downvote on blog posts
 *				- evc -> Event confirmation
 *
 * comment_status - 1 -> public
 *                - 2 -> wait for approval
 *
 * comment_relation_type - b -> blog
 *                       - e -> event
 *                       - p -> product
 *                       - p -> page
 * comment_relation_id -> id of the blog post
 * comment_parent_id -> if it's an answer
 *
 */

$database = "content";
$table_name = "se_comments";

$columns = array(
  "comment_id"  => ['sql' => 'INTEGER(50) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
  "comment_uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'uuid'],
  // NULL = no answer
  "comment_parent_id"  => ['sql' => "INTEGER(12)", 'type' => 'int'],
  "comment_relation_type"  => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],
  "comment_relation_id"  => ['sql' => "INTEGER(12)", 'type' => 'int'],
  "comment_type"  => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],
  "comment_status"  => ['sql' => "INTEGER(12)", 'type' => 'int'],
  "comment_time"  => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'timestamp'],
  // name of a comment, the user name of a vote or guest list confirmation
  "comment_author"  => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
  "comment_author_mail"  => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'email'],
  // user id - raw: '' (or NULL) means a visitor without account, readers compare with ''
  "comment_author_id"  => ['sql' => "INTEGER(12)", 'type' => 'raw'],
  // plain text, line breaks as \n (before raw data storage: html-encoded with <br />)
  "comment_text" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
  "comment_lastedit"  => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'timestamp'],
  "comment_lastedit_from"  => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text']
);
$columns_since = '2026_12_05_000007_raw_comments';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
