<?php
use Bludit\Repository\PagesRepository;

defined('BLUDIT') or die('Bludit CMS.');
checkRole(array('admin'));

$postTypes = app('posttypes');
$pagesRepo = new PagesRepository();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = isset($_POST['action']) ? $_POST['action'] : '';

	if ($action === 'save') {
		$key = isset($_POST['key']) ? trim((string) $_POST['key']) : '';
		$taxonomies = array();
		if (!empty($_POST['taxonomies'])) {
			foreach (explode(',', (string) $_POST['taxonomies']) as $taxonomy) {
				$taxonomy = trim($taxonomy);
				if ($taxonomy !== '') { $taxonomies[] = $taxonomy; }
			}
		}
		$data = array(
			'name' => isset($_POST['name']) && trim($_POST['name']) !== '' ? trim($_POST['name']) : $key,
			'description' => isset($_POST['description']) ? trim($_POST['description']) : '',
			'template' => isset($_POST['template']) ? trim($_POST['template']) : '',
			'icon' => isset($_POST['icon']) ? trim($_POST['icon']) : '',
			'taxonomies' => $taxonomies
		);
		if ($key === '') {
			Alert::set($L->g('Type key is required'), ALERT_STATUS_FAIL);
		} elseif ($postTypes->exists($key)) {
			$postTypes->update($key, $data);
			Alert::set($L->g('Post type updated'));
		} else {
			$created = $postTypes->create($key, $data);
			if ($created) {
				Alert::set($L->g('Post type created'));
			} else {
				Alert::set($L->g('Post type key is not valid'), ALERT_STATUS_FAIL);
			}
		}
	} elseif ($action === 'delete') {
		$key = isset($_POST['key']) ? (string) $_POST['key'] : '';
		if (in_array($key, array('post', 'page'), true)) {
			Alert::set($L->g('Built-in post types cannot be deleted'), ALERT_STATUS_FAIL);
		} elseif (count($postTypes->pages($key)) > 0) {
			Alert::set($L->g('This post type still has pages'), ALERT_STATUS_FAIL);
		} elseif ($postTypes->delete($key)) {
			Alert::set($L->g('Post type deleted'));
		}
	}
}

$editKey = isset($_GET['edit']) ? trim((string) $_GET['edit']) : '';
$edit = ($editKey !== '') ? $postTypes->find($editKey) : null;
$types = $postTypes->all();
$counts = array();
foreach ($types as $key => $type) {
	$counts[$key] = count($postTypes->pages($key));
}
$selectedType = isset($_GET['type']) ? trim((string) $_GET['type']) : '';
$typePages = ($selectedType !== '') ? $postTypes->pages($selectedType) : array();
$layout['title'] .= ' - ' . $L->g('Post types');
