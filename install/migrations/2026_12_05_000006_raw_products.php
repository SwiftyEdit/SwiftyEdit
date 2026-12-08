<?php

/**
 * se_products: store the texts raw (TODO §18, raw data storage).
 *
 * The product form stored all text fields with htmlspecialchars (the HTML of
 * the content editors too), meta title and description with htmlentities.
 * This decodes them once, so the table holds the text as it was typed and
 * the editor HTML as the editor sent it. Escaping happens on output from now
 * on; the frontend gets the encoded form through se_product_legacy_row()
 * until V3.
 *
 * Not converted: the URL fields that belong to routing (slug,
 * main_catalog_slug, translation_urls) - they stay as they are until routing
 * is converted. Prices, JSON fields (options, features, filter, related
 * products, ...), images and numbers were never encoded.
 *
 * The cache files of the products (data/cache/products/<range>/<id>-<lang>.json)
 * hold the encoded rows - they are deleted, the frontend reads the database
 * until they are written again (saving a product, "update cache"). The slug
 * maps stay, slugs are not changed.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_products.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_products_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_posts and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $columns = [
        'lastedit_from',
        'linked_ids',
        'link_name',
        'link_classes',
        'title',
        'teaser',
        'text',
        'text_label',
        'text_additional1',
        'text_additional1_label',
        'text_additional2',
        'text_additional2_label',
        'text_additional3',
        'text_additional3_label',
        'text_additional4',
        'text_additional4_label',
        'text_additional5',
        'text_additional5_label',
        'text_scope_of_delivery',
        'tags',
        'author',
        'rss_url',
        'product_canonical_url',
        'labels',
        'attachments',
        'template_values',
        'notes',
        'meta_title',
        'meta_description',
        'product_number',
        'product_manufacturer',
        'product_supplier',
        'product_ean',
        'product_mpn',
        'product_guarantee_label',
        'product_url',
        'product_price_group',
        'product_features_label',
        'product_options_comment_label',
        'product_variant_title',
        'product_variant_description',
        'product_variant_color',
        'product_price_label',
        'product_textlib_price',
        'product_textlib_content',
        'product_currency',
        'product_unit',
        'product_unit_content',
        'product_amount',
        'product_related_label',
        'product_accessories_label',
        'product_addons_label',
        'product_requires_label',
        'file_attachment',
        'file_attachment_external',
        'file_attachment_as'
    ];

    $decode = static fn(string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $rows = $db_posts->select('se_products', '*') ?: [];

    // backup of the table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_products_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_products' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    foreach ($rows as $row) {
        $data = [];
        foreach ($columns as $column) {
            if (!isset($row[$column]) || !is_string($row[$column])) {
                continue;
            }
            $value = $decode($row[$column]);
            if ($value !== $row[$column]) {
                $data[$column] = $value;
            }
        }
        if (!empty($data)) {
            $db_posts->update('se_products', $data, ['id' => (int) $row['id']]);
        }
    }

    // cache files with the encoded rows - not the slug maps
    foreach (glob(SE_CONTENT . '/cache/products/*/*.json') ?: [] as $file) {
        @unlink($file);
    }
};
