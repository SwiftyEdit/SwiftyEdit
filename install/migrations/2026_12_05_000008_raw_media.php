<?php

/**
 * se_media: store the texts of the media library raw (TODO §18, raw data
 * storage).
 *
 * The media form stored title, alt text, caption, keywords, link, credits,
 * license, version and notes with htmlentities (se_return_clean_value). This
 * decodes them once, so the table holds the text as it was typed. Escaping
 * happens on output from now on; themes get the encoded form through
 * se_media_legacy_row() until V3.
 *
 * Not converted: the paths of file and thumbnail, type, language, uploader
 * and the numbers - they were never encoded.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_media.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_media_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    // the fields of the media form (se_write_media_data()) - the other text
    // columns were written unencoded (uploader) or are not used
    $columns = [
        'media_title',
        'media_keywords',
        'media_url',
        'media_alt',
        'media_text',
        'media_credit',
        'media_license',
        'media_version',
        'media_notes'
    ];

    $decode = static fn(string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $rows = $db_content->select('se_media', '*') ?: [];

    // backup of the table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_media_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_media' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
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
            $db_content->update('se_media', $data, ['media_id' => (int) $row['media_id']]);
        }
    }
};
