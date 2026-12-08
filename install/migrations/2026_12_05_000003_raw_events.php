<?php

/**
 * se_events: store the texts raw (TODO §18, raw data storage).
 *
 * The event form stored every field html-encoded (htmlspecialchars), the
 * meta title and description with htmlentities - the editor HTML of teaser, text and price note
 * too (&lt;p&gt;). This decodes them once, so the table holds the text as it
 * was typed and the editor HTML as it is. Escaping happens on output from now
 * on; the frontend gets the encoded form through se_event_legacy_row() until V3.
 *
 * Slugs, category hashes, image lists and labels weren't encoded and stay as
 * they are. The editor HTML is not purified (field type html_editor), like
 * before.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_events.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_events_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_posts and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $columns = [
        'title',
        'teaser',
        'text',
        'tags',
        'author',
        'rss_url',
        'canonical_url',
        'template_values',
        'event_zip',
        'event_city',
        'event_street',
        'event_street_nbr',
        'event_price_note',
        'event_guestlist_limit',
        'meta_title',
        'meta_description'
    ];

    $rows = $db_posts->select('se_events', '*') ?: [];

    // backup of the table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_events_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_events' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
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
            $db_posts->update('se_events', $data, ['id' => (int) $row['id']]);
        }
    }
};
