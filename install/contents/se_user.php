<?php

/**
 * german tax informations:
 * ba_tax_id_number - VAT ID number (USt-IdNr), used by forms and the ACP
 * ba_tax_number - tax number (Steuernummer)
 *
 */

$database = "user";
$table_name = "se_user";

$columns = array(
    "user_id" => ['sql' => 'INTEGER(12) NOT NULL PRIMARY KEY AUTO_INCREMENT', 'type' => 'int'],
    "user_uuid" => ['sql' => "VARCHAR(36) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_class" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_nick" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_psw" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_psw_hash" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_failed_logins" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_failed_login_time" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_unlock_code" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_unlock_expires" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_locked_until" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_groups" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_avatar" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_mail" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_mail_temp" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_url" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_tel" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_fax" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_registerdate" => ['sql' => "VARCHAR(25) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_verified" => ['sql' => "VARCHAR(25) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_verified_by_admin" => ['sql' => "VARCHAR(25) NOT NULL DEFAULT ''", 'type' => 'raw'],
    /* deleted accounts - see app/functions/functions.user_delete.php */
    "user_deleted_at" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_deleted_nick" => ['sql' => "VARCHAR(64) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_drm" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_acp_settings" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_firstname" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_lastname" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_company" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_street" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_street_nbr" => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_zip" => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_city" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "user_activationkey" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_reset_psw" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_reset_psw_expires" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    /* two-factor authentication (backend) */
    "user_2fa_method" => ['sql' => "VARCHAR(10) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_2fa_secret" => ['sql' => "VARCHAR(255) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_2fa_last_step" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_2fa_mail_code" => ['sql' => "VARCHAR(64) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_2fa_mail_expires" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_2fa_mail_sent" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_2fa_recovery" => ['sql' => "VARCHAR(1000) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "user_2fa_since" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_2fa_failed" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_2fa_locked_until" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_2fa_mail_blocked" => ['sql' => 'INTEGER NOT NULL DEFAULT 0', 'type' => 'int'],
    "user_public_profile" => ['sql' => "VARCHAR(500) NOT NULL DEFAULT ''", 'type' => 'text_multiline'],
    "user_social_media" => ['sql' => "LONGTEXT NOT NULL DEFAULT ''", 'type' => 'raw'],
    /* billing address data */
    "ba_firstname" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_lastname" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_company" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_tax_id_number" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_tax_number" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_country" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_country_code" => ['sql' => "VARCHAR(2) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "ba_state" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_street" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_street_nbr" => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_zip" => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_city" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "ba_mail" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text'],
    /* shipping / delivery address */
    "sa_firstname" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "sa_lastname" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "sa_company" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "sa_country" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "sa_country_code" => ['sql' => "VARCHAR(2) NOT NULL DEFAULT ''", 'type' => 'raw'],
    "sa_state" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "sa_street" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "sa_street_nbr" => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],
    "sa_zip" => ['sql' => "VARCHAR(20) NOT NULL DEFAULT ''", 'type' => 'text'],
    "sa_city" => ['sql' => "VARCHAR(50) NOT NULL DEFAULT ''", 'type' => 'text'],
    "sa_mail" => ['sql' => "VARCHAR(100) NOT NULL DEFAULT ''", 'type' => 'text']
);
$columns_since = '2026_12_08_000002_raw_user';

// Legacy format (column => SQL) for code that still reads $cols - the ACP
// updater runs the previous version's code against these files. Plain PHP
// only here, no se_* functions. Remove once nothing reads $cols anymore (V3).
$cols = array_map(static fn(array $column): string => $column['sql'], $columns);
