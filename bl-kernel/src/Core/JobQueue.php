<?php

namespace Bludit\Core;

defined('BLUDIT') or die('Bludit CMS.');

use Database;
use Exception;
use Throwable;

/*
 * Database backed background jobs. Jobs are rows in the jobs table; a worker
 * reserves the next available job, runs it and marks it done or failed.
 */
class JobQueue
{
	protected $resolver;
	protected $reserveTimeout = 300;

	public function __construct(callable $resolver = null)
	{
		Database::pdo()->exec('CREATE TABLE IF NOT EXISTS jobs (
			id VARCHAR(32) PRIMARY KEY,
			queue VARCHAR(64) NOT NULL,
			job VARCHAR(255) NOT NULL,
			payload LONGTEXT,
			attempts INTEGER NOT NULL DEFAULT 0,
			max_attempts INTEGER NOT NULL DEFAULT 3,
			available_at INTEGER NOT NULL,
			reserved_at INTEGER,
			created_at INTEGER NOT NULL,
			failed_at INTEGER,
			last_error TEXT
		)');
		$this->resolver = $resolver;
	}

	public function push($jobClass, array $payload = array(), $queue = 'default', $delay = 0, $maxAttempts = 3)
	{
		$id = bin2hex(random_bytes(16));
		$now = time();
		Database::get()->insert('jobs', array(
			'id' => $id,
			'queue' => $queue,
			'job' => $jobClass,
			'payload' => json_encode($payload),
			'attempts' => 0,
			'max_attempts' => max(1, (int) $maxAttempts),
			'available_at' => $now + max(0, (int) $delay),
			'reserved_at' => null,
			'created_at' => $now,
			'failed_at' => null,
			'last_error' => null
		));
		return $id;
	}

	// Reserves the next available job, returns the row or null
	public function pop($queue = 'default')
	{
		$pdo = Database::pdo();
		$now = time();
		$stmt = $pdo->prepare('SELECT * FROM jobs WHERE queue = ? AND failed_at IS NULL AND available_at <= ? AND (reserved_at IS NULL OR reserved_at < ?) ORDER BY available_at ASC, created_at ASC LIMIT 1');
		$stmt->execute(array($queue, $now, $now - $this->reserveTimeout));
		$row = $stmt->fetch(\PDO::FETCH_ASSOC);
		if (empty($row)) {
			return null;
		}
		$update = $pdo->prepare('UPDATE jobs SET reserved_at = ?, attempts = attempts + 1 WHERE id = ?');
		$update->execute(array($now, $row['id']));
		$row['attempts'] = (int) $row['attempts'] + 1;
		$row['reserved_at'] = $now;
		$row['payload'] = json_decode($row['payload'], true);
		if (!is_array($row['payload'])) {
			$row['payload'] = array();
		}
		return $row;
	}

	public function complete($id)
	{
		return Database::get()->delete('jobs', array('id' => $id)) !== null;
	}

	public function release($id, $delay = 0)
	{
		return Database::get()->update('jobs', array(
			'reserved_at' => null,
			'available_at' => time() + max(0, (int) $delay)
		), array('id' => $id)) !== null;
	}

	public function fail($id, $error = null)
	{
		$row = Database::get()->get('jobs', '*', array('id' => $id));
		if (empty($row)) {
			return false;
		}
		$attempts = (int) $row['attempts'];
		$maxAttempts = (int) $row['max_attempts'];
		if ($attempts >= $maxAttempts) {
			return Database::get()->update('jobs', array(
				'reserved_at' => null,
				'failed_at' => time(),
				'last_error' => $error
			), array('id' => $id)) !== null;
		}
		$delay = min(60 * $attempts, 3600);
		return Database::get()->update('jobs', array(
			'reserved_at' => null,
			'available_at' => time() + $delay,
			'last_error' => $error
		), array('id' => $id)) !== null;
	}

	protected function resolve($jobClass)
	{
		if ($this->resolver !== null) {
			return call_user_func($this->resolver, $jobClass);
		}
		if (function_exists('app') && app()->has($jobClass)) {
			return app($jobClass);
		}
		if (!class_exists($jobClass)) {
			throw new Exception('Job class not found: ' . $jobClass);
		}
		return new $jobClass();
	}

	// Runs the next job in the queue. Returns null when the queue is empty,
	// otherwise array('id', 'job', 'status' => done|failed, 'error').
	public function runNext($queue = 'default')
	{
		$job = $this->pop($queue);
		if ($job === null) {
			return null;
		}
		$result = array('id' => $job['id'], 'job' => $job['job'], 'status' => 'done', 'error' => null);
		try {
			$handler = $this->resolve($job['job']);
			if (!is_object($handler) || !method_exists($handler, 'handle')) {
				throw new Exception('Job ' . $job['job'] . ' has no handle() method');
			}
			call_user_func(array($handler, 'handle'), $job['payload']);
			$this->complete($job['id']);
		} catch (Throwable $e) {
			$this->fail($job['id'], $e->getMessage());
			$result['status'] = 'failed';
			$result['error'] = $e->getMessage();
		}
		return $result;
	}

	// Processes jobs until the queue is empty or $maxJobs is reached
	public function work($queue = 'default', $maxJobs = 0, callable $output = null)
	{
		$processed = array();
		while ($maxJobs === 0 || count($processed) < $maxJobs) {
			$result = $this->runNext($queue);
			if ($result === null) {
				break;
			}
			$processed[] = $result;
			if ($output !== null) {
				$output($result);
			}
		}
		return $processed;
	}

	public function all($queue = null, $includeFailed = true)
	{
		$where = array('ORDER' => array('created_at' => 'ASC'));
		if ($queue !== null) {
			$where['queue'] = $queue;
		}
		if (!$includeFailed) {
			$where['failed_at'] = null;
		}
		$rows = Database::get()->select('jobs', '*', $where);
		if (empty($rows)) {
			return array();
		}
		foreach ($rows as $index => $row) {
			$rows[$index]['payload'] = json_decode($row['payload'], true);
		}
		return array_values($rows);
	}

	public function pending($queue = 'default')
	{
		return count($this->all($queue, false));
	}

	public function retryFailed()
	{
		return Database::pdo()->exec('UPDATE jobs SET failed_at = NULL, attempts = 0, reserved_at = NULL, available_at = ' . time() . ' WHERE failed_at IS NOT NULL') !== false;
	}
}
