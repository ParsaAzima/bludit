<?php

namespace Bludit\Repository;

defined('BLUDIT') or die('Bludit CMS.');

use Database;

class PluginsRepository extends AbstractRepository
{
	protected $table = 'plugins';
	protected $primaryKey = 'plugin';
	protected $orderColumn = null;

	protected function decodeRow($row)
	{
		if (empty($row) || !array_key_exists('data', $row)) {
			return $row;
		}
		$decoded = json_decode($row['data'], true);
		return is_array($decoded) ? $decoded : array();
	}

	public function all()
	{
		$rows = $this->db()->select($this->table, array($this->primaryKey, 'data'));
		$result = array();
		if (empty($rows)) {
			return $result;
		}
		foreach ($rows as $row) {
			$result[$row[$this->primaryKey]] = $this->decodeRow($row);
		}
		return $result;
	}

	public function find($key)
	{
		$row = $this->db()->get($this->table, array('data'), array($this->primaryKey => $key));
		if (empty($row)) {
			return null;
		}
		return $this->decodeRow($row);
	}

	public function settings($plugin, array $defaults = array())
	{
		$data = $this->find($plugin);
		if ($data === null) {
			return $defaults;
		}
		return array_merge($defaults, $data);
	}

	public function set($plugin, array $data)
	{
		return Database::upsert($this->table, array(
			$this->primaryKey => (string) $plugin,
			'data' => json_encode($data)
		));
	}
}
