<?php

/**
 * se_user: store names, addresses and contact data raw (TODO §18, raw data
 * storage).
 *
 * The stored data was mixed: the registration and the ACP user form stored
 * the text as typed, the profile forms (address, billing and shipping
 * address) and the e-mail change html-encoded it (sanitizeUserInputs). This
 * decodes the text columns once, so the table holds the text as it was
 * typed. Escaping happens on output from now on; themes and the checkout get
 * the encoded form through se_user_legacy_row() until V3.
 *
 * Text that was typed raw and looks like an entity ("&amp;" in a name) is
 * decoded as well - can't be told apart from an encoded value.
 *
 * Not converted: user name, passwords, hashes, codes, status, rights,
 * settings and the 2FA columns - they were never encoded.
 *
 * With this migration recorded, the field types of the table take effect
 * (install/contents/se_user.php - $columns_since).
 *
 * Before anything is changed, the text columns of all accounts are written to
 * data/backups/migration_raw_user_<time>.json (no password hashes or 2FA
 * secrets in it) - if that fails, the migration stops and stays pending.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain select/update on $db_user and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $columns = [
        'user_mail', 'user_mail_temp', 'user_url', 'user_tel', 'user_fax',
        'user_firstname', 'user_lastname', 'user_company', 'user_street',
        'user_street_nbr', 'user_zip', 'user_city', 'user_public_profile',
        'ba_firstname', 'ba_lastname', 'ba_company', 'ba_tax_id_number',
        'ba_tax_number', 'ba_country', 'ba_state', 'ba_street', 'ba_street_nbr',
        'ba_zip', 'ba_city', 'ba_mail',
        'sa_firstname', 'sa_lastname', 'sa_company', 'sa_country', 'sa_state',
        'sa_street', 'sa_street_nbr', 'sa_zip', 'sa_city', 'sa_mail'
    ];

    $decode = static fn(string $value): string => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    // only columns this installation has (older tables may lack some)
    $rows = $db_user->select('se_user', '*') ?: [];
    $columns = array_values(array_filter($columns, static fn($column) => !empty($rows) && array_key_exists($column, $rows[0])));

    $backup_rows = [];
    foreach ($rows as $row) {
        $backup_rows[] = ['user_id' => $row['user_id']] + array_intersect_key($row, array_flip($columns));
    }

    $backup_dir = SE_CONTENT . '/backups';
    if (!is_dir($backup_dir)) {
        @mkdir($backup_dir, 0755, true);
    }
    $backup_file = $backup_dir . '/migration_raw_user_' . date('Y-m-d_His') . '.json';
    $json = json_encode(['se_user' => $backup_rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || @file_put_contents($backup_file, $json) === false) {
        throw new RuntimeException('Could not write the backup ' . $backup_file);
    }

    foreach ($rows as $row) {
        $data = [];
        foreach ($columns as $column) {
            if (!is_string($row[$column])) {
                continue;
            }
            $value = $decode($row[$column]);
            if ($value !== $row[$column]) {
                $data[$column] = $value;
            }
        }
        if (!empty($data)) {
            $db_user->update('se_user', $data, ['user_id' => (int) $row['user_id']]);
        }
    }
};
