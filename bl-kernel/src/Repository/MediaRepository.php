<?php

namespace Bludit\Repository;

defined('BLUDIT') or die('Bludit CMS.');

use Database;

class MediaRepository extends AbstractRepository
{
	protected $table = 'media';
	protected $primaryKey = 'media_key';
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

	public function set($key, array $metadata)
	{
		return Database::upsert($this->table, array(
			$this->primaryKey => (string) $key,
			'data' => json_encode($metadata)
		));
	}
}
