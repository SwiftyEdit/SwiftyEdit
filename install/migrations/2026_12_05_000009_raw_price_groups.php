<?php

/**
 * se_prices: store the texts of the price groups raw (TODO §18, raw data
 * storage).
 *
 * The price group form stored title, unit and unit content with
 * sanitizeUserInputs() (html-encoded). This decodes them once, so the table
 * holds the text as it was typed. Escaping happens on output from now on;
 * themes get the encoded form through se_price_group_legacy_row() until V3.
 *
 * Not converted: hash, amount, tax, net price and volume discount - they were
 * never encoded.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_price_groups.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_price_groups_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_posts and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $columns = ['title', 'unit', 'unit_content'];

    $decode = static fn(string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $rows = $db_posts->select('se_prices', '*') ?: [];

    // backup of the table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_price_groups_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_prices' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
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
            $db_posts->update('se_prices', $data, ['id' => (int) $row['id']]);
        }
    }
};
