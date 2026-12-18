<?php

namespace Bludit\I18n;

defined('BLUDIT') or die('Bludit CMS.');

use Database;
use Exception;
use Throwable;

/*
 * Multi-language manager: language registry, string translations imported
 * from the bl-languages JSON files and per-language page content.
 */
class LanguageManager
{
	public function languages()
	{
		$rows = Database::get()->select('languages', '*', array('ORDER' => array('ord' => 'ASC', 'code' => 'ASC')));
		$result = array();
		if (empty($rows)) {
			return $result;
		}
		foreach ($rows as $row) {
			$result[$row['code']] = $row;
		}
		return $result;
	}

	public function find($code)
	{
		$row = Database::get()->get('languages', '*', array('code' => $code));
		return empty($row) ? null : $row;
	}

	public function exists($code)
	{
		return Database::get()->has('languages', array('code' => $code));
	}

	public function activeLanguages()
	{
		$result = array();
		foreach ($this->languages() as $code => $language) {
			if ((int) $language['active'] === 1) {
				$result[$code] = $language;
			}
		}
		return $result;
	}

	public function defaultLanguage()
	{
		$rows = Database::get()->select('languages', array('code'), array('is_default' => 1, 'LIMIT' => 1));
		if (!empty($rows)) {
			return $rows[0]['code'];
		}
		$active = $this->activeLanguages();
		if (!empty($active)) {
			$codes = array_keys($active);
			return $codes[0];
		}
		return 'en';
	}

	public function addLanguage($code, array $data = array())
	{
		$code = strtolower(trim(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $code)));
		if ($code === '' || $this->exists($code)) {
			return false;
		}
		$ord = count($this->languages());
		Database::get()->insert('languages', array(
			'code' => $code,
			'name' => isset($data['name']) ? $data['name'] : $code,
			'native' => isset($data['native']) ? $data['native'] : $code,
			'locale' => isset($data['locale']) ? $data['locale'] : $code,
			'direction' => (isset($data['direction']) && $data['direction'] === 'rtl') ? 'rtl' : 'ltr',
			'active' => isset($data['active']) ? ((int) $data['active'] ? 1 : 0) : 1,
			'is_default' => 0,
			'ord' => $ord
		));
		if (count($this->languages()) === 1) {
			$this->setDefault($code);
		}
		return $code;
	}

	public function setDefault($code)
	{
		if (!$this->exists($code)) {
			return false;
		}
		return Database::transaction(function ($db) use ($code) {
			$db->update('languages', array('is_default' => 0), array('is_default[>=]' => 0));
			$db->update('languages', array('is_default' => 1), array('code' => $code));
			return true;
		});
	}

	public function setActive($code, $active = true)
	{
		if (!$this->exists($code)) {
			return false;
		}
		return Database::get()->update('languages', array('active' => $active ? 1 : 0), array('code' => $code)) !== null;
	}

	public function removeLanguage($code)
	{
		if (!$this->exists($code)) {
			return false;
		}
		$db = Database::get();
		$db->delete('translations', array('language_code' => $code));
		$db->delete('page_translations', array('language_code' => $code));
		return $db->delete('languages', array('code' => $code)) !== null;
	}

	public function get($code, $key, $fallback = null)
	{
		$stmt = Database::pdo()->prepare('SELECT value FROM translations WHERE language_code = ? AND string_key = ?');
		$stmt->execute(array($code, $key));
		$value = $stmt->fetchColumn();
		if ($value !== false) {
			return $value;
		}
		$default = $this->defaultLanguage();
		if ($default !== $code) {
			$stmt->execute(array($default, $key));
			$value = $stmt->fetchColumn();
			if ($value !== false) {
				return $value;
			}
		}
		return $fallback;
	}

	public function setTranslation($code, $key, $value)
	{
		if (!$this->exists($code)) {
			return false;
		}
		$pdo = Database::pdo();
		$stmt = $pdo->prepare('SELECT 1 FROM translations WHERE language_code = ? AND string_key = ?');
		$stmt->execute(array($code, $key));
		if ($stmt->fetchColumn() !== false) {
			$update = $pdo->prepare('UPDATE translations SET value = ? WHERE language_code = ? AND string_key = ?');
			return $update->execute(array($value, $code, $key));
		}
		$insert = $pdo->prepare('INSERT INTO translations (language_code, string_key, value) VALUES (?, ?, ?)');
		return $insert->execute(array($code, $key, $value));
	}

	public function translations($code, $limit = 0, $offset = 0)
	{
		$where = array('language_code' => $code, 'ORDER' => array('string_key' => 'ASC'));
		if ((int) $limit > 0) {
			$where['LIMIT'] = array((int) $offset, (int) $limit);
		}
		$rows = Database::get()->select('translations', array('string_key', 'value'), $where);
		$result = array();
		if (empty($rows)) {
			return $result;
		}
		foreach ($rows as $row) {
			$result[$row['string_key']] = $row['value'];
		}
		return $result;
	}

	public function translationCount($code)
	{
		return (int) Database::get()->count('translations', '*', array('language_code' => $code));
	}

	// Imports a bl-languages JSON file for a language code
	public function importFile($code, $file = null)
	{
		$code = strtolower(trim((string) $code));
		if ($file === null) {
			if (!defined('PATH_LANGUAGES')) {
				throw new Exception('PATH_LANGUAGES is not defined');
			}
			$file = PATH_LANGUAGES . $code . '.json';
		}
		if (!is_file($file)) {
			throw new Exception('Language file not found: ' . $file);
		}
		$data = json_decode(file_get_contents($file), true);
		if (!is_array($data)) {
			throw new Exception('Invalid language file: ' . $file);
		}
		$meta = isset($data['language-data']) && is_array($data['language-data']) ? $data['language-data'] : array();
		if (!$this->exists($code)) {
			$this->addLanguage($code, array(
				'name' => isset($meta['name']) ? $meta['name'] : $code,
				'native' => isset($meta['native']) ? $meta['native'] : $code,
				'locale' => isset($meta['locale']) ? $meta['locale'] : $code,
				'direction' => isset($meta['direction']) ? $meta['direction'] : 'ltr'
			));
		}

		$count = 0;
		Database::transaction(function ($db) use ($data, $code, &$count) {
			$pdo = $db->pdo;
			$exists = $pdo->prepare('SELECT 1 FROM translations WHERE language_code = ? AND string_key = ?');
			$update = $pdo->prepare('UPDATE translations SET value = ? WHERE language_code = ? AND string_key = ?');
			$insert = $pdo->prepare('INSERT INTO translations (language_code, string_key, value) VALUES (?, ?, ?)');
			foreach ($data as $key => $value) {
				if (!is_string($key) || !is_string($value)) {
					continue;
				}
				$exists->execute(array($code, $key));
				if ($exists->fetchColumn() !== false) {
					$update->execute(array($value, $code, $key));
				} else {
					$insert->execute(array($code, $key, $value));
				}
				$count++;
			}
		});
		return $count;
	}

	public function importAll()
	{
		if (!defined('PATH_LANGUAGES')) {
			return array();
		}
		$result = array();
		foreach (glob(PATH_LANGUAGES . '*.json') as $file) {
			$code = basename($file, '.json');
			try {
				$result[$code] = $this->importFile($code, $file);
			} catch (Throwable $e) {
				$result[$code] = -1;
			}
		}
		return $result;
	}

	// Page translations: one row per page and language
	public function pageTranslation($pageKey, $code)
	{
		$row = Database::get()->get('page_translations', '*', array('page_key' => $pageKey, 'language_code' => $code));
		return empty($row) ? null : $row;
	}

	public function pageTranslations($pageKey)
	{
		$rows = Database::get()->select('page_translations', '*', array('page_key' => $pageKey));
		$result = array();
		if (empty($rows)) {
			return $result;
		}
		foreach ($rows as $row) {
			$result[$row['language_code']] = $row;
		}
		return $result;
	}

	public function setPageTranslation($pageKey, $code, array $data)
	{
		if (!$this->exists($code)) {
			return false;
		}
		$existing = $this->pageTranslation($pageKey, $code);
		$row = array(
			'title' => isset($data['title']) ? $data['title'] : ($existing ? $existing['title'] : ''),
			'description' => isset($data['description']) ? $data['description'] : ($existing ? $existing['description'] : ''),
			'content' => isset($data['content']) ? $data['content'] : ($existing ? $existing['content'] : '')
		);
		$db = Database::get();
		if ($existing === null) {
			$row['page_key'] = $pageKey;
			$row['language_code'] = $code;
			$db->insert('page_translations', $row);
		} else {
			$db->update('page_translations', $row, array('page_key' => $pageKey, 'language_code' => $code));
		}
		return true;
	}

	public function deletePageTranslation($pageKey, $code)
	{
		return Database::get()->delete('page_translations', array('page_key' => $pageKey, 'language_code' => $code)) !== null;
	}
}
