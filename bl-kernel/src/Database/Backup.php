<?php

namespace Bludit\Database;

defined('BLUDIT') or die('Bludit CMS.');

use Database;
use Exception;
use Throwable;

/*
 * Backup and restore of all Bludit tables as a single JSON file with a
 * checksum. A safety backup is created before every restore.
 */
class Backup
{
	protected $directory;

	public function __construct($directory = null)
	{
		$this->directory = $directory !== null ? rtrim($directory, '/\\') . DIRECTORY_SEPARATOR : PATH_CONTENT . 'backups' . DIRECTORY_SEPARATOR;
		if (!is_dir($this->directory)) {
			@mkdir($this->directory, defined('DIR_PERMISSIONS') ? DIR_PERMISSIONS : 0755, true);
		}
	}

	public function directory()
	{
		return $this->directory;
	}

	// Returns the tables that exist in the current database
	public function tables()
	{
		$tables = array(
			'site', 'security', 'media', 'plugins', 'users', 'pages', 'categories',
			'tags', 'syslog', 'jobs', 'cache', 'revisions', 'post_types',
			'languages', 'translations', 'page_translations'
		);
		$existing = array();
		foreach ($tables as $table) {
			if (Database::tableExists($table)) {
				$existing[] = $table;
			}
		}
		return $existing;
	}

	// Creates a backup file and returns its full path
	public function create($label = 'backup')
	{
		$label = preg_replace('/[^a-zA-Z0-9_-]/', '', $label);
		if ($label === '') {
			$label = 'backup';
		}
		$pdo = Database::pdo();
		$data = array();
		foreach ($this->tables() as $table) {
			$data[$table] = $pdo->query('SELECT * FROM ' . $table)->fetchAll(\PDO::FETCH_ASSOC);
		}

		$dump = array(
			'format' => 'bludit-backup-v1',
			'created_at' => date('Y-m-d H:i:s'),
			'version' => defined('BLUDIT_VERSION') ? BLUDIT_VERSION : '',
			'driver' => Database::driver(),
			'tables' => $data,
			'checksum' => hash('sha256', json_encode($data))
		);

		$filename = 'bludit-' . $label . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json';
		$path = $this->directory . $filename;
		$written = file_put_contents($path, json_encode($dump, JSON_PRETTY_PRINT), LOCK_EX);
		if ($written === false) {
			throw new Exception('Could not write the backup file: ' . $path);
		}
		return $path;
	}

	// Returns the backups in the directory, newest first
	public function listBackups()
	{
		$files = glob($this->directory . 'bludit-*.json');
		if (empty($files)) {
			return array();
		}
		$backups = array();
		foreach ($files as $file) {
			$backups[] = array(
				'file' => basename($file),
				'path' => $file,
				'size' => filesize($file),
				'modified' => date('Y-m-d H:i:s', filemtime($file))
			);
		}
		usort($backups, function ($a, $b) {
			return strcmp($b['file'], $a['file']);
		});
		return $backups;
	}

	// Resolves a backup file name or full path
	protected function resolveFile($file)
	{
		if (is_file($file)) {
			return $file;
		}
		$candidate = $this->directory . basename($file);
		if (is_file($candidate)) {
			return $candidate;
		}
		throw new Exception('Backup file not found: ' . $file);
	}

	// Restores a backup, returns the number of restored rows per table
	public function restore($file, $safetyBackup = true)
	{
		$path = $this->resolveFile($file);
		$raw = file_get_contents($path);
		if ($raw === false) {
			throw new Exception('Could not read the backup file: ' . $path);
		}
		$dump = json_decode($raw, true);
		if (!is_array($dump) || !isset($dump['format']) || $dump['format'] !== 'bludit-backup-v1' || !isset($dump['tables']) || !is_array($dump['tables'])) {
			throw new Exception('Invalid backup file format: ' . $path);
		}
		if (!isset($dump['checksum']) || !hash_equals($dump['checksum'], hash('sha256', json_encode($dump['tables'])))) {
			throw new Exception('Backup checksum mismatch: ' . $path);
		}

		$allowed = array(
			'site', 'security', 'media', 'plugins', 'users', 'pages', 'categories',
			'tags', 'syslog', 'jobs', 'cache', 'revisions', 'post_types',
			'languages', 'translations', 'page_translations'
		);
		foreach (array_keys($dump['tables']) as $table) {
			if (!in_array($table, $allowed, true)) {
				throw new Exception('Unknown table in backup: ' . $table);
			}
		}

		if ($safetyBackup) {
			$this->create('pre-restore');
		}

		$db = Database::get();
		$restored = array();
		$pdo = Database::pdo();
		$pdo->beginTransaction();
		try {
			foreach ($dump['tables'] as $table => $rows) {
				if (!Database::tableExists($table)) {
					continue;
				}
				$pdo->exec('DELETE FROM ' . $table);
				$count = 0;
				if (is_array($rows)) {
					foreach ($rows as $row) {
						if (!is_array($row)) {
							continue;
						}
						$db->insert($table, $row);
						$count++;
					}
				}
				$restored[$table] = $count;
			}
			$pdo->commit();
		} catch (Throwable $e) {
			if ($pdo->inTransaction()) {
				$pdo->rollBack();
			}
			throw new Exception('Restore failed: ' . $e->getMessage(), 0, $e);
		}

		return $restored;
	}

	public function delete($file)
	{
		$path = $this->resolveFile($file);
		return @unlink($path);
	}
}
