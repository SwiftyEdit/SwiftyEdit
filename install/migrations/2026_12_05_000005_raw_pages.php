<?php

/**
 * se_pages and se_pages_cache: store the texts raw (TODO §18, raw data storage).
 *
 * The page form stored title, link name, meta data, classes and the other
 * text fields with htmlentities (se_return_clean_value), the values of the
 * theme fields (page_template_values, JSON) too. This decodes them once, so
 * the tables hold the text as it was typed and the theme fields as they were
 * entered (e.g. the HTML of a teaser editor). Escaping happens on output from
 * now on; the frontend gets the encoded form through se_page_legacy_row()
 * until V3.
 *
 * Not converted: page_content (editor HTML, stored as it is - field type
 * html_editor, not purified, like before), page_content_source (JSON of the
 * content editor plugins) and the URL fields (permalinks, short link,
 * redirect, funnel URIs, translation URLs) - they stay as they are until
 * routing is converted.
 *
 * se_pages_cache holds the versions of the pages, it is converted the same
 * way - restoring an older version must not bring encoded data back.
 *
 * With this migration recorded, the field types of both tables take effect
 * (install/contents/se_pages.php, se_pages_cache.php - $columns_since).
 *
 * Before anything is changed, both tables are written to
 * data/backups/migration_raw_pages_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $columns = [
        'page_title',
        'page_linkname',
        'page_custom_id',
        'page_classes',
        'page_custom_classes',
        'page_meta_keywords',
        'page_meta_author',
        'page_meta_description',
        'page_modul',
        'page_language',
        'page_status',
        'page_type_of_use',
        'page_target',
        'page_template_stylesheet',
        'page_canonical_url',
        'page_thumbnail'
    ];

    $decode = static fn(string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $tables = [];
    foreach (['se_pages', 'se_pages_cache'] as $table) {
        $tables[$table] = $db_content->select($table, '*') ?: [];
    }

    // backup of the tables, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_pages_' . date('Y-m-d_His') . '.json';
    $json = json_encode($tables, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    foreach ($tables as $table => $rows) {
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

            // theme fields: JSON, the values were encoded one by one
            $template_values = json_decode((string) ($row['page_template_values'] ?? ''), true);
            if (is_array($template_values)) {
                foreach ($template_values as $key => $value) {
                    if (is_string($value)) {
                        $template_values[$key] = $decode($value);
                    }
                }
                $value = json_encode($template_values, JSON_UNESCAPED_UNICODE);
                if ($value !== false && $value !== $row['page_template_values']) {
                    $data['page_template_values'] = $value;
                }
            }

            if (!empty($data)) {
                $db_content->update($table, $data, ['page_id' => (int) $row['page_id']]);
            }
        }
    }
};
