<?php

/**
 * se_categories: store plain text raw (TODO §18, raw data storage pilot).
 *
 * Up to now, name, title, description, keywords, language and theme were
 * stored html-encoded (sanitizeUserInputs(): htmlspecialchars, older data
 * also htmlentities), the values of the theme fields (cat_template_values,
 * JSON) with htmlentities(). This decodes them once, so the table holds the
 * text as it was typed. Escaping happens on output from now on.
 * Teaser and text are HTML and stay unchanged.
 *
 * With this migration recorded, the field types of se_categories take
 * effect (install/contents/se_categories.php, $columns_since) and the
 * category writer stores raw text.
 *
 * Before anything is changed, all rows are written to
 * data/backups/migration_raw_categories_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $rows = $db_content->select('se_categories', '*');
    if (empty($rows)) {
        return;
    }

    // backup of the whole table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_categories_' . date('Y-m-d_His') . '.json';
    $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    $decode = static fn($value): string => html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text_columns = ['cat_name', 'cat_title', 'cat_description', 'cat_keywords', 'cat_lang', 'cat_template'];

    foreach ($rows as $row) {

        $data = [];
        foreach ($text_columns as $column) {
            $value = $decode($row[$column] ?? '');
            if ($value !== (string) ($row[$column] ?? '')) {
                $data[$column] = $value;
            }
        }

        // theme fields: JSON object with htmlentities() encoded strings
        $values = json_decode((string) ($row['cat_template_values'] ?? ''), true);
        if (is_array($values)) {
            foreach ($values as $key => $value) {
                if (is_string($value)) {
                    $values[$key] = $decode($value);
                }
            }
            $encoded = json_encode($values, JSON_UNESCAPED_UNICODE);
            if ($encoded !== false && $encoded !== $row['cat_template_values']) {
                $data['cat_template_values'] = $encoded;
            }
        }

        if (!empty($data)) {
            $db_content->update('se_categories', $data, ['cat_id' => (int) $row['cat_id']]);
        }
    }

    // the cache file still holds the encoded values - se_get_categories()
    // reads the database until a category is saved again
    $cache_file = SE_CONTENT . '/cache/categories/categories.json';
    if (is_file($cache_file)) {
        @unlink($cache_file);
    }
};
