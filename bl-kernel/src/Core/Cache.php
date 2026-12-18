<?php

namespace Bludit\Core;

defined('BLUDIT') or die('Bludit CMS.');

use Database;
use Exception;

/*
 * Cache engine with two drivers:
 *  - file: one file per key inside bl-content/cache
 *  - database: rows in the cache table through the SQL database
 */
class Cache
{
	protected $driver = 'file';
	protected $path;
	protected $ttl = 3600;
	protected $prefix = 'bludit:';

	public function __construct(array $options = array())
	{
		if (isset($options['driver'])) {
			$this->driver = $options['driver'];
		}
		if (isset($options['ttl'])) {
			$this->ttl = (int) $options['ttl'];
		}
		if (isset($options['prefix'])) {
			$this->prefix = $options['prefix'];
		}
		$this->path = isset($options['path']) ? rtrim($options['path'], '/\\') . DIRECTORY_SEPARATOR : (defined('PATH_CONTENT') ? PATH_CONTENT . 'cache' . DIRECTORY_SEPARATOR : sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bludit-cache' . DIRECTORY_SEPARATOR);
		if ($this->driver === 'file' && !is_dir($this->path)) {
			@mkdir($this->path, defined('DIR_PERMISSIONS') ? DIR_PERMISSIONS : 0755, true);
		}
		if ($this->driver === 'database') {
			Database::pdo()->exec('CREATE TABLE IF NOT EXISTS cache (cache_key VARCHAR(255) PRIMARY KEY, value LONGTEXT, expires_at INTEGER)');
		}
	}

	public function driver()
	{
		return $this->driver;
	}

	public function directory()
	{
		return $this->path;
	}

	protected function filename($key)
	{
		return $this->path . sha1($this->prefix . $key) . '.cache';
	}

	public function get($key, $default = null)
	{
		if ($this->driver === 'database') {
			$row = Database::pdo()->prepare('SELECT value, expires_at FROM cache WHERE cache_key = ?');
			$row->execute(array($this->prefix . $key));
			$data = $row->fetch(\PDO::FETCH_ASSOC);
			if (empty($data)) {
				return $default;
			}
			if ((int) $data['expires_at'] !== 0 && (int) $data['expires_at'] < time()) {
				$this->delete($key);
				return $default;
			}
			$value = json_decode($data['value'], true);
			return $value === null && $data['value'] !== 'null' ? $default : $value;
		}

		$file = $this->filename($key);
		if (!is_file($file)) {
			return $default;
		}
		$raw = file_get_contents($file);
		if ($raw === false) {
			return $default;
		}
		$data = json_decode($raw, true);
		if (!is_array($data) || !array_key_exists('value', $data)) {
			@unlink($file);
			return $default;
		}
		if ((int) $data['expires'] !== 0 && (int) $data['expires'] < time()) {
			@unlink($file);
			return $default;
		}
		return $data['value'];
	}

	public function set($key, $value, $ttl = null)
	{
		$ttl = $ttl === null ? $this->ttl : (int) $ttl;
		if ($ttl > 0) {
			$expires = time() + $ttl;
		} elseif ($ttl < 0) {
			$expires = time() - 1;
		} else {
			$expires = 0; // 0 means no expiration
		}

		if ($this->driver === 'database') {
			$stmt = Database::pdo()->prepare('REPLACE INTO cache (cache_key, value, expires_at) VALUES (?, ?, ?)');
			return $stmt->execute(array($this->prefix . $key, json_encode($value), $expires));
		}

		if (!is_dir($this->path)) {
			@mkdir($this->path, defined('DIR_PERMISSIONS') ? DIR_PERMISSIONS : 0755, true);
		}
		$payload = json_encode(array('expires' => $expires, 'value' => $value));
		return file_put_contents($this->filename($key), $payload, LOCK_EX) !== false;
	}

	public function has($key)
	{
		return $this->get($key, $this) !== $this;
	}

	public function delete($key)
	{
		if ($this->driver === 'database') {
			$stmt = Database::pdo()->prepare('DELETE FROM cache WHERE cache_key = ?');
			return $stmt->execute(array($this->prefix . $key));
		}
		$file = $this->filename($key);
		return is_file($file) ? @unlink($file) : true;
	}

	public function flush()
	{
		if ($this->driver === 'database') {
			Database::pdo()->exec('DELETE FROM cache');
			return true;
		}
		if (!is_dir($this->path)) {
			return true;
		}
		foreach (glob($this->path . '*.cache') as $file) {
			@unlink($file);
		}
		return true;
	}

	// Returns the cached value, or computes and stores it
	public function remember($key, callable $callback, $ttl = null)
	{
		$value = $this->get($key, $this);
		if ($value !== $this) {
			return $value;
		}
		$value = call_user_func($callback);
		$this->set($key, $value, $ttl);
		return $value;
	}

	// Removes expired entries (database driver only, file entries expire on read)
	public function prune()
	{
		if ($this->driver !== 'database') {
			return 0;
		}
		$stmt = Database::pdo()->prepare('DELETE FROM cache WHERE expires_at > 0 AND expires_at < ?');
		$stmt->execute(array(time()));
		return $stmt->rowCount();
	}
}
