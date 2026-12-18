<?php

namespace Bludit\Repository;

defined('BLUDIT') or die('Bludit CMS.');

use Database;

class SyslogRepository extends AbstractRepository
{
	protected $table = 'syslog';
	protected $primaryKey = 'ord';

	public function recent($limit = 10)
	{
		$rows = $this->db()->select($this->table, '*', array(
			'ORDER' => array('ord' => 'ASC'),
			'LIMIT' => (int) $limit
		));
		if (empty($rows)) {
			return array();
		}
		foreach ($rows as $index => $row) {
			unset($rows[$index]['ord']);
		}
		return array_values($rows);
	}

	public function add(array $entry)
	{
		$rows = $this->recent(1000);
		array_unshift($rows, $entry);
		$limit = defined('NOTIFICATIONS_AMOUNT') ? NOTIFICATIONS_AMOUNT : 10;
		$rows = array_slice($rows, 0, $limit);
		return Database::transaction(function ($db) use ($rows) {
			$db->pdo->exec('DELETE FROM syslog');
			foreach ($rows as $ord => $row) {
				$row['ord'] = $ord;
				$db->insert('syslog', $row);
			}
			return true;
		});
	}
}
