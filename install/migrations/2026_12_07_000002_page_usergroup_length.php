<?php

/**
 * se_pages, se_pages_cache: widen page_usergroup from VARCHAR(50) to
 * VARCHAR(1000).
 *
 * The column holds the comma separated names of the user groups a page is
 * restricted to. Group names have up to 50 characters, so a page with two or
 * more groups could not be stored completely: MySQL cut or refused the value,
 * and the field types cut it to the declared length. A cut name may even
 * match another, shorter group.
 *
 * MySQL only - SQLite does not enforce the length of a VARCHAR, there the new
 * length in install/contents/ is all that is needed.
 *
 * ALTER TABLE commits the open transaction on MySQL (implicit commit). The
 * migration runner commits after the migration and would fail with "no
 * active transaction" - so a new transaction is started afterwards for the
 * se_migrations row. Running the ALTER again is harmless.
 *
 * Self-contained (runs with the previous version's code in the ACP updater):
 * plain queries on $db_content and PHP functions only.
 */

return function ($db_content, $db_user, $db_posts) {

    $pdo = $db_content->pdo;
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
        return;
    }

    foreach (['se_pages', 'se_pages_cache'] as $table) {
        // <table> and <column> are quoted by Medoo, the table with the prefix
        $statement = $db_content->query("ALTER TABLE <$table> MODIFY <page_usergroup> VARCHAR(1000) NOT NULL DEFAULT ''");
        if ($statement === null || $statement === false) {
            throw new RuntimeException("Could not widen $table.page_usergroup: " . ($db_content->error ?? ''));
        }
    }

    if (!$pdo->inTransaction()) {
        $pdo->beginTransaction();
    }
};
