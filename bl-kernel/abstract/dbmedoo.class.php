<?php defined('BLUDIT') or die('Bludit CMS.');

/*
 * Base class for the databases stored in the SQL database through Medoo.
 *
 * The public API matches dbJSON: subclasses use $this->db as an in-memory array
 * and call save() to persist it.
 *
 * Modes:
 *   rows  (default): every key is a row, columns are the fields of the row
 *   kv:              every key is a row with a primary key and a JSON value column
 *   list:            the array is an ordered list, every item is a row (syslog)
 */
class dbMedoo
{
	public $db = array();
	public $dbBackup = array();
	public $dbFields = array();

	protected $table = '';
	protected $singleKey = null;
	protected $primaryKey = 'key';
	protected $valueColumn = 'value';
	protected $ordColumn = 'ord';
	protected $mode = 'rows';
	protected $jsonColumns = array();
	protected $withContent = false;
	protected $legacyFile = null;
	protected $legacyContentPaths = false;

	function __construct($table, $singleKey = null)
	{
		$this->table = $table;
		$this->singleKey = $singleKey;
		$this->db = array();
		$this->dbBackup = array();
		$this->load();
	}

	public function restoreDB()
	{
		$this->db = $this->dbBackup;
		return true;
	}

	public function count()
	{
		return count($this->db);
	}

	public function getField($field)
	{
		if (isset($this->db[$field])) {
			return $this->db[$field];
		}
		if (isset($this->dbFields[$field])) {
			return $this->dbFields[$field];
		}
		return null;
	}

	public function getDB()
	{
		return $this->db;
	}

	public function truncate()
	{
		$this->db = array();
		return $this->save();
	}

	private function decodeValue($value)
	{
		if ($value === null) {
			return null;
		}
		$decoded = json_decode($value, true);
		if (json_last_error() === JSON_ERROR_NONE) {
			return $decoded;
		}
		return $value;
	}

	private function castField($field, $value)
	{
		if (!isset($this->dbFields[$field])) {
			return $value;
		}
		$default = $this->dbFields[$field];
		if (is_array($default)) {
			if (is_string($value)) {
				$decoded = json_decode($value, true);
				return is_array($decoded) ? $decoded : array();
			}
			return is_array($value) ? $value : array();
		}
		if (is_bool($default)) {
			return (bool) $value;
		}
		settype($value, gettype($default));
		return $value;
	}

	private function encodeValue($value)
	{
		if (is_array($value) || is_object($value)) {
			return json_encode($value);
		}
		if (is_bool($value)) {
			return $value ? 1 : 0;
		}
		return $value;
	}

	private function load()
	{
		try {
			$db = Database::get();
		} catch (Exception $e) {
			Log::set(__METHOD__ . LOG_SEP . 'Database connection error: ' . $e->getMessage(), LOG_TYPE_ERROR);
			return;
		}

		try {
			if ($this->mode === 'kv') {
				if ($this->singleKey !== null) {
					$row = $db->select($this->table, array($this->valueColumn), array($this->primaryKey => $this->singleKey));
					if (!empty($row)) {
						$value = $this->decodeValue($row[0][$this->valueColumn]);
						$this->db = is_array($value) ? $value : array();
					}
				} else {
					$rows = $db->select($this->table, array($this->primaryKey, $this->valueColumn));
					if (!empty($rows)) {
						foreach ($rows as $row) {
							$this->db[$row[$this->primaryKey]] = $this->decodeValue($row[$this->valueColumn]);
						}
					}
				}
			} elseif ($this->mode === 'list') {
				$rows = $db->select($this->table, '*', array('ORDER' => array($this->ordColumn => 'ASC')));
				if (!empty($rows)) {
					foreach ($rows as $row) {
						unset($row[$this->ordColumn]);
						$this->db[] = $row;
					}
				}
			} else {
				$rows = $db->select($this->table, '*', array('ORDER' => array($this->ordColumn => 'ASC')));
				if (!empty($rows)) {
					foreach ($rows as $row) {
						$key = $row[$this->primaryKey];
						unset($row[$this->primaryKey]);
						unset($row[$this->ordColumn]);
						foreach ($row as $field => $value) {
							if (in_array($field, $this->jsonColumns, true)) {
								$decoded = is_string($value) ? json_decode($value, true) : $value;
								$row[$field] = is_array($decoded) ? $decoded : array();
							} else {
								$row[$field] = $this->castField($field, $value);
							}
						}
						$this->db[$key] = $row;
					}
				}
			}
		} catch (Exception $e) {
			Log::set(__METHOD__ . LOG_SEP . 'Error reading table ' . $this->table . ': ' . $e->getMessage(), LOG_TYPE_ERROR);
		}

		// Migrate a legacy JSON database file on first load
		if (empty($this->db) && $this->legacyFile !== null && file_exists($this->legacyFile)) {
			$this->migrateLegacyFile();
		}

		$this->dbBackup = $this->db;
	}

	private function migrateLegacyFile()
	{
		$data = file_get_contents($this->legacyFile);
		if ($data === false) {
			return;
		}
		$newlinePos = strpos($data, "\n");
		if ($newlinePos !== false && strpos(substr($data, 0, $newlinePos), '<?php') !== false) {
			$data = substr($data, $newlinePos + 1);
		}
		$array = json_decode($data, true);
		if (!is_array($array)) {
			return;
		}

		if ($this->mode === 'kv') {
			if ($this->singleKey !== null) {
				$this->db = $array;
			} else {
				foreach ($array as $key => $value) {
					$this->db[$key] = $value;
				}
			}
		} elseif ($this->mode === 'list') {
			$this->db = array_values($array);
		} else {
			foreach ($array as $key => $row) {
				if (!is_array($row)) {
					continue;
				}
				if ($this->withContent && $this->legacyContentPaths) {
					$contentFile = PATH_PAGES . $key . DS . FILENAME;
					$row['content'] = file_exists($contentFile) ? file_get_contents($contentFile) : '';
				}
				$this->db[$key] = $row;
			}
		}

		$this->save();
	}

	public function save()
	{
		try {
			$db = Database::get();
			$pdo = $db->pdo;
			$pdo->beginTransaction();
			$keys = array();

			if ($this->mode === 'kv') {
				if ($this->singleKey !== null) {
					$db->replace($this->table, array(
						$this->primaryKey => (string) $this->singleKey,
						$this->valueColumn => json_encode($this->db)
					));
				} else {
					foreach ($this->db as $key => $value) {
						$db->replace($this->table, array(
							$this->primaryKey => (string) $key,
							$this->valueColumn => json_encode($value)
						));
						$keys[] = (string) $key;
					}
					$this->deleteMissingRows($db, $keys);
				}
			} elseif ($this->mode === 'list') {
				$db->delete($this->table, array($this->ordColumn . '[>=]' => 0));
				$ord = 0;
				foreach ($this->db as $row) {
					$data = array($this->ordColumn => $ord++);
					foreach ($row as $field => $value) {
						$data[$field] = $this->encodeValue($value);
					}
					$db->replace($this->table, $data);
				}
			} else {
				$ord = 0;
				foreach ($this->db as $key => $row) {
					$data = array(
						$this->primaryKey => (string) $key,
						$this->ordColumn => $ord++
					);
					foreach ($row as $field => $value) {
						if (in_array($field, $this->jsonColumns, true)) {
							$data[$field] = json_encode($value);
						} else {
							$data[$field] = $this->encodeValue($value);
						}
					}
					$db->replace($this->table, $data);
					$keys[] = (string) $key;
				}
				$this->deleteMissingRows($db, $keys);
			}

			$pdo->commit();
			$this->dbBackup = $this->db;
			return true;
		} catch (Exception $e) {
			if (isset($pdo) && $pdo->inTransaction()) {
				$pdo->rollBack();
			}
			Log::set(__METHOD__ . LOG_SEP . 'Error occurred when trying to save the database table ' . $this->table . ': ' . $e->getMessage(), LOG_TYPE_ERROR);
			return false;
		}
	}

	// Delete the single row of a singleKey database (used when a plugin is uninstalled)
	public function deleteRecord()
	{
		if ($this->singleKey === null) {
			return false;
		}
		try {
			Database::get()->delete($this->table, array($this->primaryKey => $this->singleKey));
			return true;
		} catch (Exception $e) {
			Log::set(__METHOD__ . LOG_SEP . 'Error deleting row from ' . $this->table . ': ' . $e->getMessage(), LOG_TYPE_ERROR);
			return false;
		}
	}

	private function deleteMissingRows($db, $keys)
	{
		if (empty($keys)) {
			$db->pdo->exec('DELETE FROM ' . $this->table);
			return;
		}
		$db->delete($this->table, array($this->primaryKey . '[!]' => $keys));
	}
}
