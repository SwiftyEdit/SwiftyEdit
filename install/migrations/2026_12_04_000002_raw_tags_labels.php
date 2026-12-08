<?php

/**
 * se_tags and se_labels: store plain text raw (TODO §18, raw data storage).
 *
 * Tag names, label titles and label descriptions were stored html-encoded
 * (sanitizeUserInputs()). This decodes them once, so the tables hold the
 * text as it was typed. Escaping happens on output from now on.
 *
 * The slugs (tag_name_clean, label_custom_id) stay as they are, so tag URLs
 * don't change. Tags from before have a slug made from the encoded name
 * (tom_amp_jerry), se_find_tag_id() also matches the name for them.
 *
 * With this migration recorded, the field types of both tables take effect
 * (install/contents/se_tags.php, se_labels.php - $columns_since).
 *
 * Before anything is changed, both tables are written to
 * data/backups/migration_raw_tags_labels_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $tables = [
        'se_tags' => ['id' => 'tag_id', 'columns' => ['tag_name']],
        'se_labels' => ['id' => 'label_id', 'columns' => ['label_title', 'label_description']]
    ];

    $rows = [];
    foreach ($tables as $table => $config) {
        $rows[$table] = $db_content->select($table, '*') ?: [];
    }

    // backup of both tables, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_tags_labels_' . date('Y-m-d_His') . '.json';
    $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    foreach ($tables as $table => $config) {
        foreach ($rows[$table] as $row) {
            $data = [];
            foreach ($config['columns'] as $column) {
                $stored = (string) ($row[$column] ?? '');
                $value = html_entity_decode($stored, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($value !== $stored) {
                    $data[$column] = $value;
                }
            }
            if (!empty($data)) {
                $db_content->update($table, $data, [$config['id'] => (int) $row[$config['id']]]);
            }
        }
    }

    // the cache file still holds the encoded names - se_get_tags() reads
    // the database until tags are saved again
    $cache_file = SE_CONTENT . '/cache/tags/tags.json';
    if (is_file($cache_file)) {
        @unlink($cache_file);
    }
};
