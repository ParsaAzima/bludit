<?php

namespace Bludit\Repository;

defined('BLUDIT') or die('Bludit CMS.');

class PagesRepository extends AbstractRepository
{
	protected $table = 'pages';
	protected $primaryKey = 'page_key';
	protected $jsonColumns = array('tags', 'custom');

	// Returns the rows of the given type, keyed by page key
	public function findByType($type)
	{
		$result = array();
		foreach ($this->all() as $key => $page) {
			if (isset($page['type']) && $page['type'] === $type) {
				$result[$key] = $page;
			}
		}
		return $result;
	}

	public function published()
	{
		return $this->findByType('published');
	}

	// Returns the pages of a custom post type, keyed by page key
	public function findByPostType($postType, $onlyPublished = false)
	{
		$result = array();
		foreach ($this->all() as $key => $page) {
			$type = isset($page['post_type']) && $page['post_type'] !== '' ? $page['post_type'] : 'post';
			if ($type !== $postType) {
				continue;
			}
			if ($onlyPublished && (!isset($page['type']) || $page['type'] !== 'published')) {
				continue;
			}
			$result[$key] = $page;
		}
		return $result;
	}

	public function setPostType($key, $postType)
	{
		return $this->update($key, array('post_type' => $postType));
	}

	public function staticPages()
	{
		return $this->findByType('static');
	}

	public function getContent($key)
	{
		$row = $this->db()->get($this->table, array('content'), array($this->primaryKey => $key));
		if (empty($row)) {
			return null;
		}
		return isset($row['content']) ? $row['content'] : '';
	}

	public function updateContent($key, $content)
	{
		return $this->update($key, array('content' => $content, 'md5file' => md5($content)));
	}

	// Simple LIKE search on title, description and content
	public function search($needle, $limit = 20)
	{
		$needle = '%' . $needle . '%';
		$rows = $this->db()->select($this->table, '*', array(
			'OR' => array(
				'title[~]' => $needle,
				'description[~]' => $needle,
				'content[~]' => $needle
			),
			'ORDER' => array($this->orderColumn => 'ASC'),
			'LIMIT' => (int) $limit
		));
		$result = array();
		if (empty($rows)) {
			return $result;
		}
		foreach ($rows as $row) {
			$key = $row[$this->primaryKey];
			unset($row[$this->primaryKey], $row[$this->orderColumn]);
			$result[$key] = $this->decodeRow($row);
		}
		return $result;
	}
}
