<?php

/**
 * database for wishlist items (child rows of se_wishlists)
 *
 * normalized rather than a JSON blob so a single product delete is a
 * plain DELETE WHERE product_id=X, and item ordering can use a
 * SortableJS-driven position column
 */

$database = "content";
$table_name = "se_wishlist_items";

$columns = array(
    "id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "wishlist_id" => ['sql' => 'INTEGER(12) NOT NULL', 'type' => 'int'],
    "product_id" => ['sql' => 'INTEGER(12) NOT NULL', 'type' => 'int'],
    "position" => ['sql' => 'INTEGER(12) NOT NULL DEFAULT 0', 'type' => 'int'],
    // product url, html-encoded like cart_product_slug - stays as it is until
    // routing is converted (like the url fields of pages and products)
    "item_product_href" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "added_at" => ['sql' => 'INTEGER(12) NOT NULL DEFAULT 0', 'type' => 'int']
);
// no text to convert - types active right away
$columns_since = '';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
