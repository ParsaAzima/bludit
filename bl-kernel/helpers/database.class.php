<?php defined('BLUDIT') or die('Bludit CMS.');

/*
 * Bludit database connection and schema.
 *
 * By default Bludit uses a SQLite database at bl-content/databases/bludit.sqlite.
 * To use another server, create bl-content/databases/database.php returning the
 * Medoo connection options, for example MySQL:
 *
 * return array(
 *   'type' => 'mysql',
 *   'server' => '127.0.0.1',
 *   'database' => 'bludit',
 *   'username' => 'root',
 *   'password' => '',
 *   'charset' => 'utf8mb4'
 * );
 */
class Database
{
	private static $medoo = null;
	private static $config = null;
	private static $schemaReady = false;

	public static function config()
	{
		if (self::$config !== null) {
			return self::$config;
		}

		$config = array(
			'type' => 'sqlite',
			'database' => PATH_DATABASES . 'bludit.sqlite'
		);

		$configFile = PATH_DATABASES . 'database.php';
		if (file_exists($configFile)) {
			$custom = include($configFile);
			if (is_array($custom)) {
				$config = array_merge($config, $custom);

			}
		}

		self::$config = $config;
		return self::$config;
	}

	// Returns the Medoo instance, connects and creates the schema on first use
	public static function get()
	{
		if (self::$medoo !== null) {
			if (!self::$schemaReady) {
				self::createSchema();
			}
			return self::$medoo;
		}

		$options = self::config();
		if ($options['type'] === 'sqlite') {
			$dir = dirname($options['database']);
			if (!is_dir($dir)) {
				@mkdir($dir, DIR_PERMISSIONS, true);
			}
		}
		$options['error'] = PDO::ERRMODE_EXCEPTION;

		self::$medoo = new Medoo\Medoo($options);
		self::createSchema();

		return self::$medoo;
	}

	// Returns the PDO connection used by Medoo
	public static function pdo()
	{
		return self::get()->pdo;
	}

	// Returns the configured database driver: sqlite, mysql, pgsql, ...
	public static function driver()
	{
		$config = self::config();
		return isset($config['type']) ? $config['type'] : 'sqlite';
	}

	// Returns the name of the primary key column of a core table
	public static function primaryKey($table)
	{
		$primaryKeys = array(
			'site' => 'name', 'security' => 'name', 'media' => 'media_key',
			'plugins' => 'plugin', 'users' => 'username', 'pages' => 'page_key',
			'categories' => 'category_key', 'tags' => 'tag_key', 'syslog' => 'ord',
			'jobs' => 'id', 'cache' => 'cache_key'
		);
		return isset($primaryKeys[$table]) ? $primaryKeys[$table] : null;
	}

	// Runs a callback inside a transaction, rolls back on any exception
	public static function transaction(callable $callback)
	{
		$pdo = self::pdo();
		$pdo->beginTransaction();
		try {
			$result = $callback(self::get());
			$pdo->commit();
			return $result;
		} catch (Throwable $e) {
			if ($pdo->inTransaction()) {
				$pdo->rollBack();
			}
			throw $e;
		}
	}

	// Returns TRUE if the table exists in the current database
	public static function tableExists($table)
	{
		try {
			self::pdo()->query('SELECT 1 FROM ' . $table . ' WHERE 1=0');
			return true;
		} catch (Throwable $e) {
			return false;
		}
	}

	// Removes all rows from a core table (used by backup restore)
	public static function clearTable($table)
	{
		$tables = array('site', 'security', 'media', 'plugins', 'users', 'pages', 'categories', 'tags', 'syslog', 'jobs', 'cache');
		if (!in_array($table, $tables, true)) {
			return false;
		}
		self::pdo()->exec('DELETE FROM ' . $table);
		return true;
	}

	// Closes the connection, the next call to get() connects again
	public static function disconnect()
	{
		self::$medoo = null;
		self::$schemaReady = false;
	}

	// Inserts a row, or updates it when the primary key already exists
	public static function upsert($table, array $row)
	{
		$pkColumn = self::primaryKey($table);
		if ($pkColumn === null || !isset($row[$pkColumn])) {
			return false;
		}
		$db = self::get();
		$where = array($pkColumn => $row[$pkColumn]);
		if ($db->has($table, $where)) {
			$db->update($table, $row, $where);
		} else {
			$db->insert($table, $row);
		}
		return true;
	}

	// Returns TRUE when the CMS database exists and is ready
	public static function installed()
	{
		$config = self::config();
		if ($config['type'] === 'sqlite') {
			return file_exists($config['database']);
		}

		try {
			$db = self::get();
			return $db->has('site', array('name' => 'title'));
		} catch (Exception $e) {
			return false;
		}
	}

	private static function createSchema()
	{
		if (self::$schemaReady) {
			return;
		}

		$pdo = self::$medoo->pdo;
		$statements = array(
			'CREATE TABLE IF NOT EXISTS site (name VARCHAR(191) PRIMARY KEY, value LONGTEXT)',
			'CREATE TABLE IF NOT EXISTS security (name VARCHAR(191) PRIMARY KEY, value LONGTEXT)',
			'CREATE TABLE IF NOT EXISTS media (media_key VARCHAR(255) PRIMARY KEY, data LONGTEXT)',
			'CREATE TABLE IF NOT EXISTS plugins (plugin VARCHAR(191) PRIMARY KEY, data LONGTEXT)',
			'CREATE TABLE IF NOT EXISTS users (
				username VARCHAR(191) PRIMARY KEY,
				firstName TEXT, lastName TEXT, nickname TEXT, description TEXT,
				role TEXT, password TEXT, salt TEXT, email TEXT, registered TEXT,
				tokenRemember TEXT, tokenAuth TEXT, tokenAuthTTL TEXT,
				website TEXT, twitter TEXT, facebook TEXT, codepen TEXT,
				instagram TEXT, github TEXT, gitlab TEXT, linkedin TEXT, xing TEXT,
				telegram TEXT, mastodon TEXT, vk TEXT, youtube TEXT, bluesky TEXT,
				threads TEXT, tiktok TEXT, reddit TEXT, pinterest TEXT, twitch TEXT,
				ord INTEGER
			)',
			'CREATE TABLE IF NOT EXISTS pages (
				page_key VARCHAR(255) PRIMARY KEY,
				title TEXT, description TEXT, username TEXT, tags LONGTEXT,
				type TEXT, date TEXT, dateModified TEXT, position INTEGER,
				coverImage TEXT, category TEXT, md5file TEXT, uuid TEXT,
				allowComments INTEGER, template TEXT, noindex INTEGER,
				nofollow INTEGER, noarchive INTEGER, custom LONGTEXT,
				content LONGTEXT, post_type VARCHAR(64) DEFAULT \'post\', ord INTEGER
			)',
			'CREATE TABLE IF NOT EXISTS categories (
				category_key VARCHAR(255) PRIMARY KEY,
				name TEXT, template TEXT, description TEXT, list LONGTEXT, ord INTEGER
			)',
			'CREATE TABLE IF NOT EXISTS tags (
				tag_key VARCHAR(255) PRIMARY KEY,
				name TEXT, list LONGTEXT, ord INTEGER
			)',
			'CREATE TABLE IF NOT EXISTS syslog (
				ord INTEGER PRIMARY KEY, date TEXT, dictionaryKey TEXT,
				notes TEXT, username TEXT, idExecution TEXT, method TEXT
			)'
		);

		foreach ($statements as $sql) {
			$pdo->exec($sql);
		}
		self::$schemaReady = true;
	}
}
