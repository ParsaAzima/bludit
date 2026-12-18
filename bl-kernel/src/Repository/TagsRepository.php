<?php

namespace Bludit\Repository;

defined('BLUDIT') or die('Bludit CMS.');

class TagsRepository extends AbstractRepository
{
	protected $table = 'tags';
	protected $primaryKey = 'tag_key';
	protected $jsonColumns = array('list');

	public function pages($key)
	{
		$tag = $this->find($key);
		if ($tag === null || !isset($tag['list'])) {
			return array();
		}
		return $tag['list'];
	}

	public function pageCount($key)
	{
		return count($this->pages($key));
	}
}
