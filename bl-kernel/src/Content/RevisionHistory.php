<?php

namespace Bludit\Content;

defined('BLUDIT') or die('Bludit CMS.');

use Database;
use Bludit\Repository\PagesRepository;

/*
 * Revision history for pages. Every save stores a snapshot of the page fields
 * and content; a snapshot can be restored over the current page.
 */
class RevisionHistory
{
	protected $pages;
	protected $keep = 20;

	public function __construct(PagesRepository $pages = null, $keep = 20)
	{
		$this->pages = $pages !== null ? $pages : new PagesRepository();
		$this->keep = max(1, (int) $keep);
	}

	// Stores a snapshot of the page. Returns the revision id or null.
	public function record($pageKey, array $fields = null, $username = null)
	{
		if ($fields === null) {
			$fields = $this->pages->find($pageKey);
			if ($fields === null) {
				return null;
			}
		}
		$content = isset($fields['content']) ? $fields['content'] : $this->pages->getContent($pageKey);
		unset($fields['content']);
		unset($fields['page_key']);
		unset($fields['ord']);

		$id = bin2hex(random_bytes(16));
		Database::get()->insert('revisions', array(
			'id' => $id,
			'page_key' => $pageKey,
			'title' => isset($fields['title']) ? $fields['title'] : '',
			'content' => $content,
			'fields' => json_encode($fields),
			'username' => $username !== null ? $username : (isset($fields['username']) ? $fields['username'] : ''),
			'created_at' => time()
		));
		$this->prune($pageKey);
		return $id;
	}

	protected function decode($row)
	{
		if (empty($row)) {
			return null;
		}
		$fields = json_decode($row['fields'], true);
		$row['fields'] = is_array($fields) ? $fields : array();
		return $row;
	}

	// Returns the revisions of a page, newest first
	public function forPage($pageKey, $limit = 50)
	{
		$rows = Database::get()->select('revisions', '*', array(
			'page_key' => $pageKey,
			'ORDER' => array('created_at' => 'DESC'),
			'LIMIT' => (int) $limit
		));
		if (empty($rows)) {
			return array();
		}
		foreach ($rows as $index => $row) {
			$rows[$index] = $this->decode($row);
		}
		return $rows;
	}

	// Returns the newest revisions of all pages
	public function recent($limit = 50)
	{
		$rows = Database::get()->select('revisions', '*', array(
			'ORDER' => array('created_at' => 'DESC', 'id' => 'DESC'),
			'LIMIT' => (int) $limit
		));
		if (empty($rows)) {
			return array();
		}
		foreach ($rows as $index => $row) {
			$rows[$index] = $this->decode($row);
		}
		return $rows;
	}

	public function get($id)
	{
		$row = Database::get()->get('revisions', '*', array('id' => $id));
		return $this->decode($row);
	}

	// Restores a revision over the current page, returns the page key or false
	public function restore($id)
	{
		$revision = $this->get($id);
		if ($revision === null) {
			return false;
		}
		$pageKey = $revision['page_key'];
		$current = $this->pages->find($pageKey);
		if ($current === null) {
			return false;
		}
		$fields = array_merge($current, $revision['fields']);
		$fields['page_key'] = $pageKey;
		$fields['content'] = $revision['content'];
		$fields['md5file'] = md5($revision['content']);
		$fields['dateModified'] = date('Y-m-d H:i:s');
		$this->pages->save($fields);
		return $pageKey;
	}

	public function count($pageKey = null)
	{
		if ($pageKey === null) {
			return Database::get()->count('revisions', '*');
		}
		return Database::get()->count('revisions', '*', array('page_key' => $pageKey));
	}

	// Keeps only the newest $keep revisions of a page
	public function prune($pageKey, $keep = null)
	{
		$keep = $keep === null ? $this->keep : max(1, (int) $keep);
		$rows = Database::get()->select('revisions', array('id'), array(
			'page_key' => $pageKey,
			'ORDER' => array('created_at' => 'DESC', 'id' => 'DESC')
		));
		if (empty($rows) || count($rows) <= $keep) {
			return 0;
		}
		$removed = 0;
		foreach (array_slice($rows, $keep) as $row) {
			Database::get()->delete('revisions', array('id' => $row['id']));
			$removed++;
		}
		return $removed;
	}

	public function deleteForPage($pageKey)
	{
		return Database::get()->delete('revisions', array('page_key' => $pageKey)) !== null;
	}
}
