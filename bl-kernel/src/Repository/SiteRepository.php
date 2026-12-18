<?php

namespace Bludit\Repository;

defined('BLUDIT') or die('Bludit CMS.');

use Database;

class SiteRepository extends AbstractRepository
{
	protected $table = 'site';
	protected $primaryKey = 'name';
	protected $orderColumn = null;

	protected function decodeRow($row)
	{
		if (empty($row) || !array_key_exists('value', $row)) {
			return $row;
		}
		$decoded = json_decode($row['value'], true);
		if (json_last_error() === JSON_ERROR_NONE) {
			return $decoded;
		}
		return $row['value'];
	}

	public function all()
	{
		$rows = $this->db()->select($this->table, array($this->primaryKey, 'value'));
		$result = array();
		if (empty($rows)) {
			return $result;
		}
		foreach ($rows as $row) {
			$result[$row[$this->primaryKey]] = $this->decodeRow($row);
		}
		return $result;
	}

	public function get($name, $default = null)
	{
		$row = $this->db()->get($this->table, array('value'), array($this->primaryKey => $name));
		if (empty($row)) {
			return $default;
		}
		return $this->decodeRow($row);
	}

	public function find($key)
	{
		return $this->get($key);
	}

	public function set($name, $value)
	{
		return Database::upsert($this->table, array(
			$this->primaryKey => (string) $name,
			'value' => json_encode($value)
		));
	}

	public function setMany(array $settings)
	{
		return Database::transaction(function () use ($settings) {
			foreach ($settings as $name => $value) {
				$this->set($name, $value);
			}
			return true;
		});
	}
}
