<?php

/**
 * database connections (Medoo): $db_content, $db_user, $db_posts
 *
 * mysql - from config_database.php
 * @var string $database_name
 * @var string $database_host
 * @var string $database_user
 * @var string $database_psw
 * @var int|string $database_port
 *
 * sqlite - from config.php
 * @var string $se_db_file
 * @var string $se_db_content
 * @var string $se_db_user
 * @var string $se_db_posts
 *
 * SQLite uses one file ($se_db_file) since 2.4, the three handles are aliases
 * of the same connection - like with MySQL. Up to 2.3 there were three files,
 * they are merged on the first request (see functions.database.php). Until that
 * worked, the three old files are used. $se_db_state tells which case it is.
 */

if(!defined('SE_SECTION')) {
	die("PERMISSION DENIED!");
}

// Medoo with field types for insert()/update(), see app/functions/functions.fieldtypes.php
require_once SE_ROOT.'/app/classes/SeMedoo.php';
require_once SE_ROOT.'/app/functions/functions.fieldtypes.php';

if(is_file(SE_ROOT.'/config_database.php')) {
	include SE_ROOT.'/config_database.php';
	
	$db_type = 'mysql';
	 
	$database = new SeMedoo([
		'type' => 'mysql',
		'database' => "$database_name",
		'host' => "$database_host",
		'username' => "$database_user",
		'password' => "$database_psw",
		'charset' => 'utf8',
		'port' => $database_port,
		'prefix' => DB_PREFIX
	]);
	
	$db_content = $database;
	$db_user = $database;
	$db_posts = $database;
	
} else {
	
	$db_type = 'sqlite';

	require_once SE_ROOT.'/app/functions/functions.database.php';

	$se_db_legacy_files = [
		'content' => $se_db_content,
		'user' => $se_db_user,
		'posts' => $se_db_posts
	];
	$se_db_state = se_db_prepare_sqlite($se_db_file, $se_db_legacy_files);

	if($se_db_state['mode'] === 'legacy') {
		// merge failed - keep using the old files, the dashboard shows the error
		define("CONTENT_DB", "$se_db_content");
		define("USER_DB", "$se_db_user");
		define("POSTS_DB", "$se_db_posts");

		$db_content = new SeMedoo(['type' => 'sqlite', 'database' => CONTENT_DB]);
		$db_user = new SeMedoo(['type' => 'sqlite', 'database' => USER_DB]);
		$db_posts = new SeMedoo(['type' => 'sqlite', 'database' => POSTS_DB]);
	} else {
		// CONTENT_DB, USER_DB and POSTS_DB are deprecated, all point to the one file
		define("CONTENT_DB", "$se_db_file");
		define("USER_DB", "$se_db_file");
		define("POSTS_DB", "$se_db_file");

		$db_content = new SeMedoo(['type' => 'sqlite', 'database' => $se_db_file]);
		$db_user = $db_content;
		$db_posts = $db_content;
	}

	// Per-connection tuning. journal_mode itself is persisted in the database
	// file (toggled from ACP settings > Database) and doesn't need to be set
	// here - but synchronous/busy_timeout reset with every new connection, so
	// they need to be applied on every request.
	// (unique connections only - in single file mode all three are the same)
	$se_db_connections = [];
	foreach ([$db_content, $db_user, $db_posts] as $se_db_conn) {
		$se_db_connections[spl_object_id($se_db_conn)] = $se_db_conn;
	}
	foreach ($se_db_connections as $se_db_conn) {
		// avoid "database is locked" errors under concurrent access instead
		// of failing immediately
		$se_db_conn->pdo->exec('PRAGMA busy_timeout = 5000');

		// NORMAL is the recommended, safe synchronous level when journal_mode
		// is WAL (unlike with the default DELETE/rollback journal, where it
		// would be a durability trade-off) - only apply it when WAL is
		// actually active
		if (strtolower((string) $se_db_conn->pdo->query('PRAGMA journal_mode')->fetchColumn()) === 'wal') {
			$se_db_conn->pdo->exec('PRAGMA synchronous = NORMAL');
		}
	}
	unset($se_db_conn, $se_db_connections);

}

require_once SE_ROOT . '/app/functions.php';
require_once SE_ROOT . '/app/functions/functions.php';