<?php

/**
 * se_groups: store the names and descriptions of the user groups raw
 * (TODO §18, raw data storage).
 *
 * The group form stored the name with sanitizeUserInputs() (html-encoded)
 * and the description with htmlentities(). This decodes them once, so the
 * table holds the text as it was typed. Escaping happens on output from now
 * on; themes get the encoded form through se_usergroup_legacy_row() until V3.
 *
 * Pages reference groups by name (page_usergroup) and store it as typed since
 * the pages were converted - with this migration the names match again for
 * groups with &, quotes or the like in their name.
 *
 * Not converted: type and members (user ids) - they were never encoded.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_groups.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_groups_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_user and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $columns = ['group_name', 'group_description'];

    $decode = static fn(string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $rows = $db_user->select('se_groups', '*') ?: [];

    // backup of the table, there is no file to go back to like with SQLite
    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_groups_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_groups' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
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
            $db_user->update('se_groups', $data, ['group_id' => (int) $row['group_id']]);
        }
    }
};
