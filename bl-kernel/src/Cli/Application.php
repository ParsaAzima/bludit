<?php

namespace Bludit\Cli;

defined('BLUDIT') or die('Bludit CMS.');

use Throwable;

/*
 * Command line application for Bludit maintenance: migrations, backups,
 * cache, background jobs, users, RBAC and compatibility checks.
 */
class Application
{
	protected $commands = array();

	public function __construct()
	{
		$this->registerDefaults();
	}

	protected function out($message = '')
	{
		echo $message . PHP_EOL;
	}

	protected function table(array $headers, array $rows)
	{
		$widths = array();
		foreach ($headers as $index => $header) {
			$widths[$index] = strlen((string) $header);
		}
		foreach ($rows as $row) {
			foreach (array_values($row) as $index => $value) {
				if (isset($widths[$index])) {
					$widths[$index] = max($widths[$index], strlen((string) $value));
				}
			}
		}
		$line = '';
		foreach ($headers as $index => $header) {
			$line .= str_pad((string) $header, $widths[$index] + 2);
		}
		$this->out(rtrim($line));
		foreach ($rows as $row) {
			$line = '';
			foreach (array_values($row) as $index => $value) {
				if (isset($widths[$index])) {
					$line .= str_pad((string) $value, $widths[$index] + 2);
				}
			}
			$this->out(rtrim($line));
		}
	}

	public function command($name, $description, callable $handler)
	{
		$this->commands[$name] = array('description' => $description, 'handler' => $handler);
		return $this;
	}

	public function commands()
	{
		return $this->commands;
	}

	protected function registerDefaults()
	{
		$this->command('help', 'Show the available commands', function () {
			foreach ($this->commands as $name => $command) {
				$this->out(str_pad($name, 26) . $command['description']);
			}
			return 0;
		});

		$this->command('site:info', 'Show database driver, tables and version', function () {
			$this->out('Bludit ' . (defined('BLUDIT_VERSION') ? BLUDIT_VERSION : ''));
			$this->out('Database driver: ' . \Database::driver());
			$tables = app('backup')->tables();
			$this->out('Tables: ' . implode(', ', $tables));
			$this->out('Backup directory: ' . app('backup')->directory());
			return 0;
		});

		$this->command('migrate', 'Run pending database migrations', function ($args) {
			$migrator = app('migrator');
			$done = $migrator->migrate(function ($message) {
				$this->out($message);
			});
			$this->out(count($done) . ' migration(s) applied.');
			return 0;
		});

		$this->command('migrate:status', 'Show migration status', function ($args) {
			$rows = array();
			foreach (app('migrator')->status() as $migration) {
				$rows[] = array(
					$migration['version'],
					$migration['name'],
					$migration['applied'] ? 'applied' : 'pending',
					(string) $migration['applied_at']
				);
			}
			$this->table(array('VERSION', 'NAME', 'STATUS', 'APPLIED AT'), $rows);
			return 0;
		});

		$this->command('migrate:rollback', 'Roll back the last migration, usage: migrate:rollback [steps]', function ($args) {
			$steps = isset($args[0]) ? (int) $args[0] : 1;
			$done = app('migrator')->rollback($steps, function ($message) {
				$this->out($message);
			});
			$this->out(count($done) . ' migration(s) rolled back.');
			return 0;
		});

		$this->command('backup:create', 'Create a database backup, usage: backup:create [label]', function ($args) {
			$label = isset($args[0]) ? $args[0] : 'backup';
			$path = app('backup')->create($label);
			$this->out('Backup created: ' . $path);
			return 0;
		});

		$this->command('backup:list', 'List database backups', function () {
			$rows = array();
			foreach (app('backup')->listBackups() as $backup) {
				$rows[] = array($backup['file'], $backup['size'], $backup['modified']);
			}
			$this->table(array('FILE', 'BYTES', 'MODIFIED'), $rows);
			return 0;
		});

		$this->command('backup:restore', 'Restore a backup, usage: backup:restore <file>', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: backup:restore <file>');
				return 1;
			}
			$restored = app('backup')->restore($args[0]);
			foreach ($restored as $table => $count) {
				$this->out($table . ': ' . $count . ' row(s)');
			}
			$this->out('Restore finished.');
			return 0;
		});

		$this->command('cache:clear', 'Clear the cache', function () {
			app('cache')->flush();
			$this->out('Cache cleared.');
			return 0;
		});

		$this->command('jobs:work', 'Run queued jobs, usage: jobs:work [queue] [max]', function ($args) {
			$queue = isset($args[0]) ? $args[0] : 'default';
			$max = isset($args[1]) ? (int) $args[1] : 0;
			$processed = app('jobs')->work($queue, $max, function ($result) {
				$this->out($result['job'] . ' ' . $result['id'] . ': ' . $result['status'] . ($result['error'] ? ' (' . $result['error'] . ')' : ''));
			});
			$this->out(count($processed) . ' job(s) processed.');
			return 0;
		});

		$this->command('jobs:list', 'List queued jobs, usage: jobs:list [queue]', function ($args) {
			$queue = isset($args[0]) ? $args[0] : null;
			$rows = array();
			foreach (app('jobs')->all($queue) as $job) {
				$status = $job['failed_at'] ? 'failed' : ($job['reserved_at'] ? 'reserved' : 'pending');
				$rows[] = array($job['id'], $job['queue'], $job['job'], $status, $job['attempts'] . '/' . $job['max_attempts']);
			}
			$this->table(array('ID', 'QUEUE', 'JOB', 'STATUS', 'ATTEMPTS'), $rows);
			return 0;
		});

		$this->command('jobs:push', 'Queue a job, usage: jobs:push <class> [json payload] [queue]', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: jobs:push <class> [json payload] [queue]');
				return 1;
			}
			$payload = array();
			$queue = 'default';
			if (isset($args[1]) && $args[1] !== '') {
				$decoded = json_decode($args[1], true);
				if (!is_array($decoded)) {
					$this->out('Payload must be a JSON object.');
					return 1;
				}
				$payload = $decoded;
			}
			if (isset($args[2])) {
				$queue = $args[2];
			}
			$id = app('jobs')->push($args[0], $payload, $queue);
			$this->out('Job queued: ' . $id);
			return 0;
		});

		$this->command('users:list', 'List users', function () {
			$rows = array();
			foreach (app('repository.users')->all() as $username => $user) {
				$rows[] = array($username, isset($user['role']) ? $user['role'] : '', isset($user['email']) ? $user['email'] : '');
			}
			$this->table(array('USERNAME', 'ROLE', 'EMAIL'), $rows);
			return 0;
		});

		$this->command('rbac:list', 'List RBAC roles and permissions', function () {
			$rbac = app('rbac');
			foreach ($rbac->roles() as $role) {
				$this->out($role . ': ' . implode(', ', $rbac->permissions($role)));
			}
			return 0;
		});

		$this->command('revisions:list', 'List page revisions, usage: revisions:list <pageKey>', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: revisions:list <pageKey>');
				return 1;
			}
			$rows = array();
			foreach (app('revisions')->forPage($args[0]) as $revision) {
				$rows[] = array($revision['id'], date('Y-m-d H:i:s', $revision['created_at']), $revision['username'], $revision['title']);
			}
			$this->table(array('ID', 'CREATED AT', 'USERNAME', 'TITLE'), $rows);
			return 0;
		});

		$this->command('revisions:restore', 'Restore a page revision, usage: revisions:restore <id>', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: revisions:restore <id>');
				return 1;
			}
			$pageKey = app('revisions')->restore($args[0]);
			if ($pageKey === false) {
				$this->out('Revision or page not found.');
				return 1;
			}
			$this->out('Revision restored to page: ' . $pageKey);
			return 0;
		});

		$this->command('fields:list', 'List custom field definitions', function () {
			$rows = array();
			foreach (app('customfields')->definitions() as $name => $definition) {
				$rows[] = array($name, $definition['type'], $definition['label'], $definition['required'] ? 'yes' : 'no');
			}
			$this->table(array('NAME', 'TYPE', 'LABEL', 'REQUIRED'), $rows);
			return 0;
		});

		$this->command('fields:define', 'Define a custom field, usage: fields:define <name> <type> [label]', function ($args) {
			if (empty($args[0]) || empty($args[1])) {
				$this->out('Usage: fields:define <name> <type> [label]');
				return 1;
			}
			$name = app('customfields')->define($args[0], array('type' => $args[1], 'label' => isset($args[2]) ? $args[2] : $args[0]));
			if ($name === false) {
				$this->out('Invalid field name.');
				return 1;
			}
			$this->out('Field defined: ' . $name);
			return 0;
		});

		$this->command('fields:set', 'Set a custom field value, usage: fields:set <pageKey> <field> <value>', function ($args) {
			if (count($args) < 3) {
				$this->out('Usage: fields:set <pageKey> <field> <value>');
				return 1;
			}
			$ok = app('customfields')->setPageValues($args[0], array($args[1] => $args[2]));
			$this->out($ok ? 'Value saved.' : 'Page not found.');
			return $ok ? 0 : 1;
		});

		$this->command('fields:page', 'Show custom field values of a page, usage: fields:page <pageKey>', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: fields:page <pageKey>');
				return 1;
			}
			$values = app('customfields')->pageValues($args[0]);
			if ($values === null) {
				$this->out('Page not found.');
				return 1;
			}
			foreach ($values as $name => $value) {
				$this->out($name . ': ' . (is_scalar($value) ? (string) $value : json_encode($value)));
			}
			return 0;
		});

		$this->command('posttypes:list', 'List custom post types', function () {
			$rows = array();
			foreach (app('posttypes')->all() as $key => $type) {
				$rows[] = array($key, $type['name'], $type['template'], app('posttypes')->count($key));
			}
			$this->table(array('KEY', 'NAME', 'TEMPLATE', 'PAGES'), $rows);
			return 0;
		});

		$this->command('posttypes:create', 'Create a post type, usage: posttypes:create <key> <name> [template]', function ($args) {
			if (empty($args[0]) || empty($args[1])) {
				$this->out('Usage: posttypes:create <key> <name> [template]');
				return 1;
			}
			$key = app('posttypes')->create($args[0], array('name' => $args[1], 'template' => isset($args[2]) ? $args[2] : ''));
			if ($key === false) {
				$this->out('Post type already exists or invalid key.');
				return 1;
			}
			$this->out('Post type created: ' . $key);
			return 0;
		});

		$this->command('posttypes:delete', 'Delete a post type, usage: posttypes:delete <key>', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: posttypes:delete <key>');
				return 1;
			}
			$ok = app('posttypes')->delete($args[0]);
			$this->out($ok ? 'Post type deleted.' : 'Post type not found.');
			return $ok ? 0 : 1;
		});

		$this->command('posttypes:pages', 'List pages of a post type, usage: posttypes:pages <key>', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: posttypes:pages <key>');
				return 1;
			}
			$rows = array();
			foreach (app('posttypes')->pages($args[0]) as $pageKey => $page) {
				$rows[] = array($pageKey, isset($page['title']) ? $page['title'] : '', isset($page['type']) ? $page['type'] : '');
			}
			$this->table(array('PAGE KEY', 'TITLE', 'STATUS'), $rows);
			return 0;
		});

		$this->command('media:list', 'List media files, usage: media:list [page] [perPage] [search]', function ($args) {
			$page = isset($args[0]) ? (int) $args[0] : 1;
			$perPage = isset($args[1]) ? (int) $args[1] : 20;
			$search = isset($args[2]) ? $args[2] : '';
			$result = app('media')->listFiles($page, $perPage, $search);
			$rows = array();
			foreach ($result['files'] as $file) {
				$rows[] = array($file['key'], $file['width'] . 'x' . $file['height'], $file['bytes'], $file['mime']);
			}
			$this->table(array('KEY', 'SIZE', 'BYTES', 'MIME'), $rows);
			$this->out('Total: ' . $result['total'] . ' file(s), page ' . $result['page'] . '/' . max(1, $result['numberOfPages']));
			return 0;
		});

		$this->command('media:stats', 'Show media library statistics', function () {
			$stats = app('media')->stats();
			$this->out('Files: ' . $stats['files'] . ', bytes: ' . $stats['bytes']);
			foreach ($stats['byExtension'] as $ext => $info) {
				$this->out($ext . ': ' . $info['count'] . ' file(s), ' . $info['bytes'] . ' bytes');
			}
			return 0;
		});

		$this->command('media:sync', 'Scan uploads and update media metadata', function () {
			$result = app('media')->sync();
			$this->out('Added: ' . $result['added'] . ', updated: ' . $result['updated'] . ', removed: ' . $result['removed']);
			return 0;
		});

		$this->command('media:delete', 'Delete a media file, usage: media:delete <key>', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: media:delete <key>');
				return 1;
			}
			$ok = app('media')->deleteFile($args[0]);
			$this->out($ok ? 'File deleted.' : 'File not found.');
			return $ok ? 0 : 1;
		});

		$this->command('seo:analyze', 'Analyze a page for SEO, usage: seo:analyze <pageKey>', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: seo:analyze <pageKey>');
				return 1;
			}
			$report = app('seo')->analyzePage($args[0]);
			if ($report === null) {
				$this->out('Page not found.');
				return 1;
			}
			$this->out('Score: ' . $report['score'] . '/100');
			foreach ($report['checks'] as $check) {
				$this->out(($check['passed'] ? '[OK] ' : '[!!] ') . $check['name'] . ': ' . $check['message']);
			}
			return 0;
		});

		$this->command('seo:meta', 'Show SEO tags of a page, usage: seo:meta <pageKey> [baseUrl]', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: seo:meta <pageKey> [baseUrl]');
				return 1;
			}
			$data = app('seo')->buildForPage($args[0], isset($args[1]) ? $args[1] : '');
			if ($data === null) {
				$this->out('Page not found.');
				return 1;
			}
			$this->out(app('seo')->render($data));
			return 0;
		});

		$this->command('seo:sitemap', 'Print the sitemap XML, usage: seo:sitemap [baseUrl] [outputFile]', function ($args) {
			$xml = app('seo')->sitemap(isset($args[0]) ? $args[0] : '');
			if (isset($args[1])) {
				file_put_contents($args[1], $xml);
				$this->out('Sitemap written to ' . $args[1]);
			} else {
				$this->out($xml);
			}
			return 0;
		});

		$this->command('lang:list', 'List languages and translation counts', function () {
			$rows = array();
			foreach (app('languages')->languages() as $code => $language) {
				$rows[] = array(
					$code, $language['name'], $language['direction'],
					$language['active'] ? 'yes' : 'no',
					$language['is_default'] ? 'yes' : 'no',
					app('languages')->translationCount($code)
				);
			}
			$this->table(array('CODE', 'NAME', 'DIR', 'ACTIVE', 'DEFAULT', 'STRINGS'), $rows);
			return 0;
		});

		$this->command('lang:import', 'Import a language JSON file, usage: lang:import <code> [file]', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: lang:import <code> [file]');
				return 1;
			}
			$count = app('languages')->importFile($args[0], isset($args[1]) ? $args[1] : null);
			$this->out($count . ' string(s) imported for ' . $args[0]);
			return 0;
		});

		$this->command('lang:import-all', 'Import every language file from bl-languages', function () {
			foreach (app('languages')->importAll() as $code => $count) {
				$this->out($code . ': ' . $count . ' string(s)');
			}
			return 0;
		});

		$this->command('lang:translate', 'Set a translation, usage: lang:translate <code> <key> <value>', function ($args) {
			if (count($args) < 3) {
				$this->out('Usage: lang:translate <code> <key> <value>');
				return 1;
			}
			$ok = app('languages')->setTranslation($args[0], $args[1], implode(' ', array_slice($args, 2)));
			$this->out($ok ? 'Translation saved.' : 'Language not found.');
			return $ok ? 0 : 1;
		});

		$this->command('lang:get', 'Get a translation, usage: lang:get <code> <key>', function ($args) {
			if (count($args) < 2) {
				$this->out('Usage: lang:get <code> <key>');
				return 1;
			}
			$value = app('languages')->get($args[0], $args[1], null);
			$this->out($value === null ? '(missing)' : $value);
			return 0;
		});

		$this->command('lang:set-default', 'Set the default language, usage: lang:set-default <code>', function ($args) {
			if (empty($args[0])) {
				$this->out('Usage: lang:set-default <code>');
				return 1;
			}
			$ok = app('languages')->setDefault($args[0]);
			$this->out($ok ? 'Default language set.' : 'Language not found.');
			return $ok ? 0 : 1;
		});

		$this->command('lang:page:set', 'Set a page translation, usage: lang:page:set <pageKey> <code> <title> <content...>', function ($args) {
			if (count($args) < 4) {
				$this->out('Usage: lang:page:set <pageKey> <code> <title> <content...>');
				return 1;
			}
			$ok = app('languages')->setPageTranslation($args[0], $args[1], array(
				'title' => $args[2],
				'content' => implode(' ', array_slice($args, 3))
			));
			$this->out($ok ? 'Page translation saved.' : 'Language not found.');
			return $ok ? 0 : 1;
		});

		$this->command('lang:page:get', 'Show a page translation, usage: lang:page:get <pageKey> <code>', function ($args) {
			if (count($args) < 2) {
				$this->out('Usage: lang:page:get <pageKey> <code>');
				return 1;
			}
			$translation = app('languages')->pageTranslation($args[0], $args[1]);
			if ($translation === null) {
				$this->out('Translation not found.');
				return 1;
			}
			$this->out('Title: ' . $translation['title']);
			$this->out('Content: ' . $translation['content']);
			return 0;
		});

		$this->command('compat:check', 'Check plugin and theme API compatibility', function () {
			$errors = \Bludit\Compat\LegacyBridge::check();
			if (empty($errors)) {
				$this->out('Compatibility check passed.');
				return 0;
			}
			foreach ($errors as $error) {
				$this->out('ERROR: ' . $error);
			}
			return 1;
		});
	}

	public function run(array $argv)
	{
		$args = array_slice($argv, 1);
		$name = empty($args) ? 'help' : array_shift($args);

		if (!isset($this->commands[$name])) {
			$this->out('Unknown command: ' . $name);
			$this->out('Run "help" to see the available commands.');
			return 1;
		}

		try {
			$result = call_user_func($this->commands[$name]['handler'], $args);
			return is_int($result) ? $result : 0;
		} catch (Throwable $e) {
			$this->out('Error: ' . $e->getMessage());
			return 1;
		}
	}
}
