<?php

/**
 * se_comments: store the comments raw (TODO §18, raw data storage).
 *
 * Comments of pages, posts and products (comment_type p, b, c) were stored
 * with sanitizeUserInputs() - html-encoded name, mail and text - and the
 * frontend form added <br /> to the line breaks of the text (nl2br). This
 * decodes them once and removes those <br />, so the table holds the text as
 * it was typed. Escaping happens on output from now on; themes get the
 * encoded form with <br /> through se_comment_legacy_row() until V3.
 *
 * Not converted: votes (upv, dnv) and guest list confirmations (evc) - they
 * hold a user name as it was taken from the session, no text.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_comments.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_comments_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $decode = static fn(string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $rows = $db_content->select('se_comments', '*') ?: [];

    // backup of the table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_comments_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_comments' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    foreach ($rows as $row) {
        if (!in_array($row['comment_type'] ?? '', ['p', 'b', 'c'], true)) {
            continue;
        }

        $data = [];
        foreach (['comment_author', 'comment_author_mail'] as $column) {
            if (!isset($row[$column]) || !is_string($row[$column])) {
                continue;
            }
            $value = $decode($row[$column]);
            if ($value !== $row[$column]) {
                $data[$column] = $value;
            }
        }

        if (isset($row['comment_text']) && is_string($row['comment_text'])) {
            // the text went through strip_tags() before it was encoded, so a
            // <br /> in front of a line break can only come from nl2br()
            $value = (string) preg_replace('#<br />(?=\r\n|\n\r|\n|\r)#', '', $row['comment_text']);
            $value = $decode($value);
            if ($value !== $row['comment_text']) {
                $data['comment_text'] = $value;
            }
        }

        if (!empty($data)) {
            $db_content->update('se_comments', $data, ['comment_id' => (int) $row['comment_id']]);
        }
    }
};
