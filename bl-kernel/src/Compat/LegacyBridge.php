<?php

namespace Bludit\Compat;

defined('BLUDIT') or die('Bludit CMS.');

/*
 * Compatibility bridge between the v2 repositories and the legacy API used by
 * plugins and themes: global objects, old array shapes, dbJSON files and the
 * DB_* path constants. Existing plugins and themes keep working unchanged.
 */
class LegacyBridge
{
	// Returns the repositories keyed by their legacy database name
	public static function repositories()
	{
		return array(
			'pages' => new \Bludit\Repository\PagesRepository(),
			'users' => new \Bludit\Repository\UsersRepository(),
			'site' => new \Bludit\Repository\SiteRepository(),
			'categories' => new \Bludit\Repository\CategoriesRepository(),
			'tags' => new \Bludit\Repository\TagsRepository(),
			'media' => new \Bludit\Repository\MediaRepository(),
			'plugins' => new \Bludit\Repository\PluginsRepository(),
			'syslog' => new \Bludit\Repository\SyslogRepository(),
			'security' => new \Bludit\Repository\SecurityRepository()
		);
	}

	// Returns the legacy array format: key => fields, the shape of the old JSON files
	public static function legacyDB($name)
	{
		$repositories = self::repositories();
		if (!isset($repositories[$name])) {
			return null;
		}
		switch ($name) {
			case 'pages':
				$result = array();
				foreach ($repositories['pages']->all() as $key => $page) {
					$result[$key] = $page;
					$result[$key]['content'] = $repositories['pages']->getContent($key);
				}
				return $result;
			case 'syslog':
				return $repositories['syslog']->recent(1000);
			default:
				return $repositories[$name]->all();
		}
	}

	// Reads a legacy dbJSON file and returns its array
	public static function readLegacyFile($file, $firstLine = true)
	{
		if (!is_file($file)) {
			return null;
		}
		$data = file_get_contents($file);
		if ($data === false) {
			return null;
		}
		if ($firstLine) {
			$newlinePos = strpos($data, "\n");
			if ($newlinePos !== false && strpos(substr($data, 0, $newlinePos), '<?php') !== false) {
				$data = substr($data, $newlinePos + 1);
			}
		}
		$array = json_decode($data, true);
		return is_array($array) ? $array : null;
	}

	// Verifies that the public API used by plugins and themes is still present.
	// Returns array of errors, an empty array means full compatibility.
	public static function check()
	{
		$errors = array();

		$classes = array(
			'dbJSON', 'dbMedoo', 'dbList', 'Plugin', 'Theme',
			'Pages', 'Page', 'Users', 'User', 'Site',
			'Categories', 'Category', 'Tags', 'Tag', 'Syslog', 'Security'
		);
		foreach ($classes as $class) {
			if (!class_exists($class)) {
				$errors[] = 'Missing class: ' . $class;
			}
		}

		$methods = array(
			'Pages' => array('getDB', 'getPageDB', 'getContent', 'exists', 'add', 'edit', 'delete', 'getList', 'count', 'generateKey'),
			'Page' => array('content', 'contentRaw', 'contentBreak', 'title', 'permalink', 'tags', 'category'),
			'Users' => array('exists', 'getUserDB', 'add', 'set', 'delete', 'keys', 'setPassword'),
			'User' => array('username', 'role', 'nickname', 'enabled'),
			'Site' => array('getField', 'set', 'get', 'title', 'theme', 'language'),
			'Categories' => array('keys', 'add', 'remove', 'edit', 'getList', 'getKeyNameArray'),
			'Tags' => array('keys', 'add', 'remove', 'edit', 'getList', 'getKeyNameArray'),
			'Plugin' => array('save', 'getValue', 'setField', 'setPosition', 'install', 'uninstall', 'installed'),
			'Theme' => array('plugins', 'pluginsVeto', 'title', 'description', 'siteUrl', 'adminUrl'),
			'dbJSON' => array('save', 'getField', 'getDB', 'truncate')
		);
		foreach ($methods as $class => $required) {
			if (!class_exists($class)) {
				continue;
			}
			foreach ($required as $method) {
				if (!method_exists($class, $method)) {
					$errors[] = 'Missing method: ' . $class . '::' . $method . '()';
				}
			}
		}

		$constants = array('DB_PAGES', 'DB_SITE', 'DB_CATEGORIES', 'DB_TAGS', 'DB_SYSLOG', 'DB_USERS', 'DB_SECURITY');
		foreach ($constants as $constant) {
			if (!defined($constant)) {
				$errors[] = 'Missing constant: ' . $constant;
			}
		}

		return $errors;
	}
}
