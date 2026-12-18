<?php

namespace Bludit\Content;

defined('BLUDIT') or die('Bludit CMS.');

use Database;
use Bludit\Repository\PagesRepository;

/*
 * Custom post types. Each type has a key, a name, an optional template, icon,
 * taxonomies and custom field definitions. Pages store their type in the
 * post_type column; the legacy "type" column keeps the publication status.
 */
class PostTypes
{
	protected $pages;

	public function __construct(PagesRepository $pages = null)
	{
		$this->pages = $pages !== null ? $pages : new PagesRepository();
	}

	protected function decode($row)
	{
		if (empty($row)) {
			return null;
		}
		foreach (array('taxonomies', 'fields') as $column) {
			$decoded = isset($row[$column]) ? json_decode($row[$column], true) : null;
			$row[$column] = is_array($decoded) ? $decoded : array();
		}
		return $row;
	}

	public function all()
	{
		$rows = Database::get()->select('post_types', '*', array('ORDER' => array('type_key' => 'ASC')));
		$result = array();
		if (empty($rows)) {
			return $result;
		}
		foreach ($rows as $row) {
			$result[$row['type_key']] = $this->decode($row);
		}
		return $result;
	}

	public function find($key)
	{
		$row = Database::get()->get('post_types', '*', array('type_key' => $key));
		return $this->decode($row);
	}

	public function exists($key)
	{
		return Database::get()->has('post_types', array('type_key' => $key));
	}

	protected function cleanKey($key)
	{
		$key = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '-', (string) $key));
		return trim($key, '-');
	}

	public function create($key, array $data = array())
	{
		$key = $this->cleanKey($key);
		if ($key === '' || $this->exists($key)) {
			return false;
		}
		Database::get()->insert('post_types', array(
			'type_key' => $key,
			'name' => isset($data['name']) ? $data['name'] : $key,
			'description' => isset($data['description']) ? $data['description'] : '',
			'template' => isset($data['template']) ? $data['template'] : '',
			'icon' => isset($data['icon']) ? $data['icon'] : '',
			'taxonomies' => json_encode(isset($data['taxonomies']) && is_array($data['taxonomies']) ? $data['taxonomies'] : array()),
			'fields' => json_encode(isset($data['fields']) && is_array($data['fields']) ? $data['fields'] : array()),
			'created_at' => time()
		));
		return $key;
	}

	public function update($key, array $data)
	{
		if (!$this->exists($key)) {
			return false;
		}
		$update = array();
		foreach (array('name', 'description', 'template', 'icon') as $field) {
			if (array_key_exists($field, $data)) {
				$update[$field] = $data[$field];
			}
		}
		foreach (array('taxonomies', 'fields') as $field) {
			if (array_key_exists($field, $data)) {
				$update[$field] = json_encode(is_array($data[$field]) ? $data[$field] : array());
			}
		}
		if (empty($update)) {
			return true;
		}
		return Database::get()->update('post_types', $update, array('type_key' => $key)) !== null;
	}

	public function delete($key)
	{
		return Database::get()->delete('post_types', array('type_key' => $key)) !== null;
	}

	// Returns the pages of a post type, keyed by page key
	public function pages($key, $onlyPublished = false)
	{
		$result = array();
		foreach ($this->pages->all() as $pageKey => $page) {
			$postType = isset($page['post_type']) && $page['post_type'] !== '' ? $page['post_type'] : 'post';
			if ($postType !== $key) {
				continue;
			}
			if ($onlyPublished && (!isset($page['type']) || $page['type'] !== 'published')) {
				continue;
			}
			$result[$pageKey] = $page;
		}
		return $result;
	}

	public function count($key)
	{
		return count($this->pages($key));
	}

	public function setPageType($pageKey, $typeKey)
	{
		if (!$this->exists($typeKey)) {
			return false;
		}
		return $this->pages->update($pageKey, array('post_type' => $typeKey));
	}
}
