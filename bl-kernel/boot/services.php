<?php defined('BLUDIT') or die('Bludit CMS.');

/*
 * Core service container. The legacy global objects ($pages, $users, $site, ...)
 * stay available; new code can resolve the repositories, events, migrations,
 * backup, cache, jobs and RBAC through app('service.name') or app(Class::class).
 */
use Bludit\Core\Container;
use Bludit\Core\EventDispatcher;

$container = new Container();

$container->instance('events', EventDispatcher::instance());
$container->singleton('database', function () {
	return Database::get();
});
$container->singleton('migrator', function () {
	return new \Bludit\Database\Migrator();
});
$container->singleton('backup', function () {
	return new \Bludit\Database\Backup();
});
$container->singleton('cache', function () {
	return new \Bludit\Core\Cache();
});
$container->singleton('Bludit\\Core\\Cache', function () {
	return new \Bludit\Core\Cache();
});
$container->singleton('rbac', function () {
	return new \Bludit\Core\RBAC();
});
$container->singleton('Bludit\\Core\\RBAC', function () {
	return new \Bludit\Core\RBAC();
});
$container->singleton('jobs', function () {
	return new \Bludit\Core\JobQueue();
});
$container->singleton('Bludit\\Core\\JobQueue', function () {
	return new \Bludit\Core\JobQueue();
});
$container->singleton('revisions', function () {
	return new \Bludit\Content\RevisionHistory();
});
$container->singleton('Bludit\\Content\\RevisionHistory', function () {
	return new \Bludit\Content\RevisionHistory();
});
$container->singleton('customfields', function () {
	return new \Bludit\Content\CustomFields();
});
$container->singleton('Bludit\\Content\\CustomFields', function () {
	return new \Bludit\Content\CustomFields();
});
$container->singleton('posttypes', function () {
	return new \Bludit\Content\PostTypes();
});
$container->singleton('Bludit\\Content\\PostTypes', function () {
	return new \Bludit\Content\PostTypes();
});
$container->singleton('media', function () {
	return new \Bludit\Media\MediaLibrary();
});
$container->singleton('Bludit\\Media\\MediaLibrary', function () {
	return new \Bludit\Media\MediaLibrary();
});
$container->singleton('seo', function () {
	return new \Bludit\Seo\SeoEngine();
});
$container->singleton('Bludit\\Seo\\SeoEngine', function () {
	return new \Bludit\Seo\SeoEngine();
});
$container->singleton('languages', function () {
	return new \Bludit\I18n\LanguageManager();
});
$container->singleton('Bludit\\I18n\\LanguageManager', function () {
	return new \Bludit\I18n\LanguageManager();
});

$repositories = array(
	'repository.pages' => 'Bludit\\Repository\\PagesRepository',
	'repository.users' => 'Bludit\\Repository\\UsersRepository',
	'repository.site' => 'Bludit\\Repository\\SiteRepository',
	'repository.categories' => 'Bludit\\Repository\\CategoriesRepository',
	'repository.tags' => 'Bludit\\Repository\\TagsRepository',
	'repository.media' => 'Bludit\\Repository\\MediaRepository',
	'repository.plugins' => 'Bludit\\Repository\\PluginsRepository',
	'repository.syslog' => 'Bludit\\Repository\\SyslogRepository',
	'repository.security' => 'Bludit\\Repository\\SecurityRepository'
);
foreach ($repositories as $service => $class) {
	$container->singleton($service, function () use ($class) {
		return new $class();
	});
	$container->singleton($class, function () use ($class) {
		return new $class();
	});
}

// Legacy global objects, kept for plugins and themes
$globals = array(
	'pages' => isset($pages) ? $pages : null,
	'users' => isset($users) ? $users : null,
	'site' => isset($site) ? $site : null,
	'categories' => isset($categories) ? $categories : null,
	'tags' => isset($tags) ? $tags : null,
	'security' => isset($security) ? $security : null,
	'syslog' => isset($syslog) ? $syslog : null,
	'url' => isset($url) ? $url : null,
	'language' => isset($language) ? $language : null
);
foreach ($globals as $name => $object) {
	if ($object !== null) {
		$container->instance($name, $object);
	}
}

// Returns the container, or a service when an id is given
function app($id = null)
{
	global $container;
	if ($id === null) {
		return $container;
	}
	return $container->get($id);
}
