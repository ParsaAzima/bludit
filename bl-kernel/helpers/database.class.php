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

	// Inserts a row, or updates it when the primary key already exists
	public static function upsert($table, array $row)
	{
		$primaryKeys = array(
			'site' => 'name', 'security' => 'name', 'media' => 'media_key',
			'plugins' => 'plugin', 'users' => 'username', 'pages' => 'page_key',
			'categories' => 'category_key', 'tags' => 'tag_key', 'syslog' => 'ord'
		);
		if (!isset($primaryKeys[$table]) || !isset($row[$primaryKeys[$table]])) {
			return false;
		}
		$db = self::get();
		$pkColumn = $primaryKeys[$table];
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
				content LONGTEXT, ord INTEGER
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
