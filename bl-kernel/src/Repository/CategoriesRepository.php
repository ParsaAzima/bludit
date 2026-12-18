<?php

namespace Bludit\Repository;

defined('BLUDIT') or die('Bludit CMS.');

class CategoriesRepository extends AbstractRepository
{
	protected $table = 'categories';
	protected $primaryKey = 'category_key';
	protected $jsonColumns = array('list');

	public function pages($key)
	{
		$category = $this->find($key);
		if ($category === null || !isset($category['list'])) {
			return array();
		}
		return $category['list'];
	}

	public function pageCount($key)
	{
		return count($this->pages($key));
	}
}
