<?php

namespace Bludit\Database;

defined('BLUDIT') or die('Bludit CMS.');

use Database;
use Exception;
use Throwable;

/*
 * Versioned database migrations.
 *
 * Migration files live in bl-kernel/migrations and are named
 * YYYYMMDDHHMMSS_description.php. Each file returns:
 *
 *   return array(
 *     'up' => function (PDO $pdo, Migrator $migrator) { ... },
 *     'down' => function (PDO $pdo, Migrator $migrator) { ... }
 *   );
 *
 * Applied versions are stored in the schema_migrations table.
 */
class Migrator
{
	protected $path;
	protected $pdo;

	public function __construct($path = null)
	{
		$this->path = $path !== null ? rtrim($path, '/\\') : PATH_KERNEL . 'migrations';
		$this->pdo = Database::pdo();
		$this->ensureMigrationsTable();
	}

	private function ensureMigrationsTable()
	{
		$this->pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(32) PRIMARY KEY, name VARCHAR(255), applied_at TEXT)');
	}

	// Returns all migration files, sorted by version: version => array('name', 'file')
	public function migrations()
	{
		$migrations = array();
		if (!is_dir($this->path)) {
			return $migrations;
		}
		$files = glob($this->path . DIRECTORY_SEPARATOR . '*.php');
		if (empty($files)) {
			return $migrations;
		}
		foreach ($files as $file) {
			$base = basename($file, '.php');
			if (!preg_match('/^(\d{14})_(.+)$/', $base, $match)) {
				continue;
			}
			$migrations[$match[1]] = array('name' => $match[2], 'file' => $file);
		}
		ksort($migrations);
		return $migrations;
	}

	// Returns applied migrations: version => row
	public function applied()
	{
		$rows = $this->pdo->query('SELECT version, name, applied_at FROM schema_migrations ORDER BY version ASC')->fetchAll(\PDO::FETCH_ASSOC);
		$result = array();
		foreach ($rows as $row) {
			$result[$row['version']] = $row;
		}
		return $result;
	}

	public function isApplied($version)
	{
		$stmt = $this->pdo->prepare('SELECT 1 FROM schema_migrations WHERE version = ?');
		$stmt->execute(array($version));
		return $stmt->fetchColumn() !== false;
	}

	// Returns pending migrations: version => array('name', 'file')
	public function pending()
	{
		$applied = $this->applied();
		$pending = array();
		foreach ($this->migrations() as $version => $migration) {
			if (!isset($applied[$version])) {
				$pending[$version] = $migration;
			}
		}
		return $pending;
	}

	protected function loadMigration($file)
	{
		$migration = include($file);
		if (!is_array($migration) || !isset($migration['up']) || !is_callable($migration['up'])) {
			throw new Exception('Invalid migration file: ' . $file);
		}
		return $migration;
	}

	// Applies all pending migrations, returns the list of applied versions
	public function migrate(callable $output = null)
	{
		$done = array();
		foreach ($this->pending() as $version => $info) {
			$migration = $this->loadMigration($info['file']);
			try {
				$this->pdo->beginTransaction();
				call_user_func($migration['up'], $this->pdo, $this);
				$stmt = $this->pdo->prepare('INSERT INTO schema_migrations (version, name, applied_at) VALUES (?, ?, ?)');
				$stmt->execute(array($version, $info['name'], date('Y-m-d H:i:s')));
				$this->pdo->commit();
			} catch (Throwable $e) {
				if ($this->pdo->inTransaction()) {
					$this->pdo->rollBack();
				}
				throw new Exception('Migration ' . $version . '_' . $info['name'] . ' failed: ' . $e->getMessage(), 0, $e);
			}
			$done[] = $version;
			if ($output !== null) {
				$output('Migrated ' . $version . '_' . $info['name']);
			}
		}
		return $done;
	}

	// Rolls back the last applied migrations, returns the rolled back versions
	public function rollback($steps = 1, callable $output = null)
	{
		$steps = max(1, (int) $steps);
		$applied = array_reverse($this->applied(), true);
		$migrations = $this->migrations();
		$done = array();
		foreach ($applied as $version => $row) {
			if (count($done) >= $steps) {
				break;
			}
			if (!isset($migrations[$version])) {
				continue;
			}
			$migration = $this->loadMigration($migrations[$version]['file']);
			try {
				$this->pdo->beginTransaction();
				if (isset($migration['down']) && is_callable($migration['down'])) {
					call_user_func($migration['down'], $this->pdo, $this);
				}
				$stmt = $this->pdo->prepare('DELETE FROM schema_migrations WHERE version = ?');
				$stmt->execute(array($version));
				$this->pdo->commit();
			} catch (Throwable $e) {
				if ($this->pdo->inTransaction()) {
					$this->pdo->rollBack();
				}
				throw new Exception('Rollback of ' . $version . ' failed: ' . $e->getMessage(), 0, $e);
			}
			$done[] = $version;
			if ($output !== null) {
				$output('Rolled back ' . $version . '_' . $migrations[$version]['name']);
			}
		}
		return $done;
	}

	// Returns a status report for CLI and diagnostics
	public function status()
	{
		$applied = $this->applied();
		$report = array();
		foreach ($this->migrations() as $version => $info) {
			$report[] = array(
				'version' => $version,
				'name' => $info['name'],
				'applied' => isset($applied[$version]),
				'applied_at' => isset($applied[$version]) ? $applied[$version]['applied_at'] : null
			);
		}
		return $report;
	}
}
