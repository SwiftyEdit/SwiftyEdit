<?php

/**
 * se_delivery_areas: field types for the delivery areas (TODO §18, raw data
 * storage).
 *
 * The country name comes from the ISO 3166 list and is already stored raw by
 * the current writer. Installations from before the country codes may still
 * hold an encoded name (e.g. "Côte d&#039;Ivoire"), so the names are decoded
 * once. Only the ACP reads the name (Twig escapes it), the frontend uses code
 * and tax only - no legacy view needed.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_delivery_areas.php - $columns_since).
 *
 * Before anything is changed, the table is written to
 * data/backups/migration_raw_delivery_areas_<time>.json - if that fails, the
 * migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $rows = $db_content->select('se_delivery_areas', '*') ?: [];

    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_delivery_areas_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_delivery_areas' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    foreach ($rows as $row) {
        if (!isset($row['name']) || !is_string($row['name'])) {
            continue;
        }
        $name = html_entity_decode($row['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($name !== $row['name']) {
            $db_content->update('se_delivery_areas', ['name' => $name], ['id' => (int) $row['id']]);
        }
    }
};
