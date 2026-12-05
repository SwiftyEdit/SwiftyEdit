<?php

/**
 * se_filter: store the titles raw (TODO §18, raw data storage).
 *
 * Titles of filter groups and values were stored html-encoded
 * (se_return_clean_value()). This decodes them once, so the table holds the
 * text as it was typed. Escaping happens on output from now on.
 *
 * The descriptions are purified html and stay as they are. The slugs stay
 * too, so the filter urls don't change - the ACP keeps a slug as long as
 * the title isn't changed.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_filter.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_filter_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $rows = $db_content->select('se_filter', '*') ?: [];

    // backup of the table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_filter_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_filter' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    foreach ($rows as $row) {
        $stored = (string) ($row['filter_title'] ?? '');
        $value = html_entity_decode($stored, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($value !== $stored) {
            $db_content->update('se_filter', ['filter_title' => $value], ['filter_id' => (int) $row['filter_id']]);
        }
    }
};
