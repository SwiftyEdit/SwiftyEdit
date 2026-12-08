<?php

/**
 * type -> p = product v = variant
 * linked_ids -> ids from variant products
 * parent_id -> if it's a variant store here the parent id
 *
 * status -> 1 = public, 2 = draft
 * comments -> 1 = yes, 2 = no
 * rss -> 1 = yes, 2 = no
 * fixed -> 1 = yes, 2 = no
 * votings -> 1 = no, 2 = yes for registered useres, 3 = yes for everybody
 * product_cart_mode -> empty || null || 1 = on, 2 = deactivated
 * product_pricetag_mode -> empty || null || 1 = on, 2 = deactivated
 *
 * product_price_net_purchasing -> purchasing price
 * product_price_addition -> how much would you like to add to the purchase price (in %)
 * product_price_volume_discount -> json for volume discounts
 *
 * product_options -> json for options
 * product_options_comment_label -> if we need customer instruction or feedback for this product
 *
 * file_attachment_user -> 1 || empty || null = no, 2 = yes
 *
 */

$database = "posts";
$table_name = "se_products";

$columns = array(
    "id" => ['sql' => 'INTEGER(50) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'uuid'],
    "type" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'enum:p,v'],
    "linked_ids" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "parent_id" => ['sql' => 'INTEGER(50)', 'type' => 'int'],
    "date" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    "releasedate" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    "lastedit" => ['sql' => 'INTEGER(12)', 'type' => 'timestamp'],
    "lastedit_from" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "link_name" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "link_classes" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // HTML of the content editor, stored as it is (also text, text_additional1-5, text_scope_of_delivery)
    "teaser" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "text" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "text_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],

    /* additional sections for content */
    "text_additional1" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "text_additional1_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "text_additional2" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "text_additional2_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "text_additional3" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "text_additional3_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "text_additional4" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "text_additional4_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "text_additional5" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],
    "text_additional5_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "text_scope_of_delivery" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'html_editor'],

    // <->path<->path<->
    "images" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'media_list'],
    // meta keywords, the tags are in se_tags_relations
    "tags" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    // category hashes, joined with <-> - raw: not cut to the VARCHAR(100)
    "categories" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "filter" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'json'],
    "author" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "status" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "comments" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    // "on" or "off" (the column was meant for 1/2)
    "rss" => ['sql' => 'INTEGER(12)', 'type' => 'enum:off,on'],
    "rss_url" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'url'],
    "product_lang" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'lang'],
    // URL fields stay as they are until routing is converted (raw data storage, TODO §18)
    "slug" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "main_catalog_slug" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "product_canonical_url" => ['sql' => "VARCHAR(500) NOT NULL DEFAULT ''", 'type' => 'url'],
    "translation_urls" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'raw'],
    "priority" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "fixed" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "hits" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "votings" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    // label ids, comma separated
    "labels" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "attachments" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "template_values" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json_text'],
    "notes" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
    /* meta data */
    "meta_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "meta_description" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],

    /* product data */
    "product_number" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_manufacturer" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_supplier" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_ean" => ['sql' => "VARCHAR(13) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_mpn" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    /* EU label of a commercial durability guarantee, an image of the media library ("/images/...") */
    "product_guarantee_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_url" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'url'],
    "product_tax" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    // decimal comma strings like "21,84873950"
    "product_price_manufacturer" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'price'],
    "product_price_net_purchasing" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'price'],
    "product_price_net" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'price'],
    "product_price_volume_discount" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json'],
    "product_price_group" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_order_quantity_min" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_order_quantity_max" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_features_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_features" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json'],
    "product_features_values" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json_text'],
    "product_options" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'json'],
    "product_options_comment_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_variant_title" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_variant_description" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_variant_color" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_variant_type" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_shipping_mode" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_shipping_cat" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_cnt_sales" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_nbr_stock" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_stock_mode" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_cart_mode" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_pricetag_mode" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_price_label" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_textlib_price" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_textlib_content" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    // snippet id, 0 = no specification
    "product_delivery_time" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "product_currency" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_unit" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_unit_content" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_amount" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_related_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_related" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'json'],
    "product_accessories_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_accessories" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'json'],
    "product_addons_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_addons" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'json'],
    /* products this one needs to be operated/used (e.g. charger, battery) -
       shown on the product page and as a hint in the cart while missing */
    "product_requires_label" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "product_requires" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'json'],
    /* 1 = product can only be booked as an addon, not on its own; 2 = normal */
    "product_addon_only" => ['sql' => "INTEGER(1) NOT NULL DEFAULT 2", 'type' => 'int'],
    /* plugin addon fields, see acp/core/functions_addons.php:se_render_record_addons() */
    "addon_string" => ['sql' => "VARCHAR(500) NOT NULL DEFAULT ''", 'type' => 'json'],
    /* files */
    "file_attachment" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "file_attachment_hits" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    "file_attachment_external" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'url'],
    /* customer can upload */
    "file_attachment_user" => ['sql' => 'INTEGER(12)', 'type' => 'int'],
    /* files after sale - only for users who have purchased the item */
    "file_attachment_as" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "file_attachment_as_hits" => ['sql' => 'INTEGER(12)', 'type' => 'int']

);
$columns_since = '2026_12_05_000006_raw_products';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
