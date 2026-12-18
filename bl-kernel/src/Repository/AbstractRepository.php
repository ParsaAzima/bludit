<?php

namespace Bludit\Repository;

defined('BLUDIT') or die('Bludit CMS.');

use Database;
use Exception;

/*
 * Base repository for the SQL tables. Every repository maps one table and
 * keeps the same field format as the legacy Bludit databases, so plugins and
 * themes that read arrays from the core classes can use the repositories too.
 */
abstract class AbstractRepository
{
	protected $table = '';
	protected $primaryKey = 'id';
	protected $jsonColumns = array();
	protected $orderColumn = 'ord';

	protected function db()
	{
		return Database::get();
	}

	protected function decodeRow($row)
	{
		if (!is_array($row)) {
			return $row;
		}
		foreach ($this->jsonColumns as $column) {
			if (isset($row[$column]) && is_string($row[$column])) {
				$decoded = json_decode($row[$column], true);
				$row[$column] = is_array($decoded) ? $decoded : array();
			}
		}
		return $row;
	}

	protected function encodeRow(array $row)
	{
		foreach ($this->jsonColumns as $column) {
			if (array_key_exists($column, $row) && (is_array($row[$column]) || is_object($row[$column]))) {
				$row[$column] = json_encode($row[$column]);
			}
		}
		foreach ($row as $field => $value) {
			if (is_bool($value)) {
				$row[$field] = $value ? 1 : 0;
			}
		}
		return $row;
	}

	public function table()
	{
		return $this->table;
	}

	public function primaryKey()
	{
		return $this->primaryKey;
	}

	// Returns all rows keyed by the primary key
	public function all()
	{
		$order = array();
		if ($this->orderColumn !== null) {
			$order = array('ORDER' => array($this->orderColumn => 'ASC'));
		}
		$rows = $this->db()->select($this->table, '*', $order);
		$result = array();
		if (empty($rows)) {
			return $result;
		}
		foreach ($rows as $row) {
			$key = $row[$this->primaryKey];
			unset($row[$this->primaryKey]);
			if ($this->orderColumn !== null) {
				unset($row[$this->orderColumn]);
			}
			$result[$key] = $this->decodeRow($row);
		}
		return $result;
	}

	public function find($key)
	{
		$row = $this->db()->get($this->table, '*', array($this->primaryKey => $key));
		if (empty($row)) {
			return null;
		}
		unset($row[$this->primaryKey]);
		if ($this->orderColumn !== null) {
			unset($row[$this->orderColumn]);
		}
		return $this->decodeRow($row);
	}

	public function exists($key)
	{
		return $this->db()->has($this->table, array($this->primaryKey => $key));
	}

	public function count()
	{
		return $this->db()->count($this->table, '*');
	}

	// Inserts or updates a full row, the primary key field must be in the array
	public function save(array $row)
	{
		if (!isset($row[$this->primaryKey])) {
			throw new Exception('Missing primary key ' . $this->primaryKey . ' for table ' . $this->table);
		}
		$data = $this->encodeRow($row);
		return Database::upsert($this->table, $data);
	}

	public function update($key, array $row)
	{
		if (isset($row[$this->primaryKey])) {
			unset($row[$this->primaryKey]);
		}
		$data = $this->encodeRow($row);
		$where = array($this->primaryKey => $key);
		if (!$this->db()->has($this->table, $where)) {
			return false;
		}
		if (empty($data)) {
			return true;
		}
		$this->db()->update($this->table, $data, $where);
		return true;
	}

	public function delete($key)
	{
		return $this->db()->delete($this->table, array($this->primaryKey => $key)) !== null;
	}

	public function clear()
	{
		return Database::clearTable($this->table);
	}
}
