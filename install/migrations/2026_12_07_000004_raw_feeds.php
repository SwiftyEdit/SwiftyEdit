<?php

/**
 * se_feeds: store title and link of the feed entries raw (TODO §18, raw data
 * storage) and fix the table on MySQL.
 *
 * The blog writer passed title and link html-encoded to add_feed(), because
 * public/rss.php printed them as they were. This decodes them once, so the
 * table holds them as they were typed; rss.php escapes them from now on. The
 * text (the teaser as HTML of the editor) stays as it is.
 *
 * MySQL only: feed_id had no AUTO_INCREMENT (a second entry failed with a
 * duplicate key) and feed_text was VARCHAR(255) (longer teasers were cut, in
 * the middle of the HTML). The ALTER runs first: it commits the open
 * transaction (implicit commit), so a new one is started for the data and
 * the se_migrations row - see 2026_12_07_000002_page_usergroup_length.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_feeds.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_feeds_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain queries on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $rows = $db_content->select('se_feeds', '*') ?: [];

    // backup of the table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_feeds_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_feeds' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    $pdo = $db_content->pdo;
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        // <table> and <column> are quoted by Medoo, the table with the prefix
        $db_content->query("ALTER TABLE <se_feeds> MODIFY <feed_id> INTEGER NOT NULL AUTO_INCREMENT");
        $db_content->query("ALTER TABLE <se_feeds> MODIFY <feed_text> LONGTEXT NOT NULL DEFAULT ''");
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
        }
    }

    $decode = static fn(string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    foreach ($rows as $row) {
        $data = [];
        foreach (['feed_title', 'feed_url'] as $column) {
            if (!isset($row[$column]) || !is_string($row[$column])) {
                continue;
            }
            $value = $decode($row[$column]);
            if ($value !== $row[$column]) {
                $data[$column] = $value;
            }
        }
        if (!empty($data)) {
            $db_content->update('se_feeds', $data, ['feed_id' => (int) $row['feed_id']]);
        }
    }
};
