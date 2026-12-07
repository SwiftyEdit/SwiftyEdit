<?php

/**
 * se_mailbox: store the subject of the messages raw (TODO §18, raw data
 * storage).
 *
 * The mail form (/admin/inbox/mail/) stored the subject with
 * sanitizeUserInputs() (html-encoded). This decodes it once, so the table
 * holds the subject as it was typed. Escaping happens on output from now on.
 * The mailbox is only shown in the backend, there is no legacy view for
 * themes.
 *
 * Not converted: the content (HTML cleaned with HTMLPurifier, not encoded),
 * author, recipients, log and the times.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_mailbox.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_mailbox_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_posts and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $decode = static fn(string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $rows = $db_posts->select('se_mailbox', '*') ?: [];

    // backup of the table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_mailbox_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_mailbox' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    foreach ($rows as $row) {
        if (!isset($row['subject']) || !is_string($row['subject'])) {
            continue;
        }
        $subject = $decode($row['subject']);
        if ($subject !== $row['subject']) {
            $db_posts->update('se_mailbox', ['subject' => $subject], ['id' => (int) $row['id']]);
        }
    }
};
