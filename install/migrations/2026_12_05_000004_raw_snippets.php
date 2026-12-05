<?php

/**
 * se_snippets: store the texts raw (TODO §18, raw data storage).
 *
 * The snippet form stored title, keywords, label, classes and the link
 * fields html-encoded (htmlspecialchars), the shop features and options their
 * title with htmlentities. This decodes them once, so the table holds the
 * text as it was typed. Escaping happens on output from now on; the frontend
 * gets the encoded form through se_snippet_legacy_row() until V3.
 *
 * The content stays as it is: snippets hold the editor HTML (not purified,
 * field type html_editor, like before), features purified HTML and options
 * their values as JSON - none of it was encoded.
 *
 * The snippet cache (data/cache/snippets/*.json) holds copies of the encoded
 * rows, so it is emptied - snippets are read from the database until they
 * are saved again (or the cache is rebuilt in the dashboard).
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_snippets.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_snippets_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $columns = [
        'snippet_title',
        'snippet_keywords',
        'snippet_label',
        'snippet_classes',
        'snippet_permalink',
        'snippet_permalink_name',
        'snippet_permalink_title',
        'snippet_permalink_classes'
    ];

    $rows = $db_content->select('se_snippets', '*') ?: [];

    // backup of the table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_snippets_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_snippets' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    foreach ($rows as $row) {
        $data = [];
        foreach ($columns as $column) {
            if (!isset($row[$column]) || !is_string($row[$column])) {
                continue;
            }
            $value = html_entity_decode($row[$column], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($value !== $row[$column]) {
                $data[$column] = $value;
            }
        }
        if (!empty($data)) {
            $db_content->update('se_snippets', $data, ['snippet_id' => (int) $row['snippet_id']]);
        }
    }

    // the cached rows are still encoded
    foreach (glob(SE_CONTENT . '/cache/snippets/*.json') ?: [] as $cache_file) {
        @unlink($cache_file);
    }
};
