<?php
use Bludit\Repository\PagesRepository;

defined('BLUDIT') or die('Bludit CMS.');
checkRole(array('admin'));

$fields = app('customfields');
$pagesRepo = new PagesRepository();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = isset($_POST['action']) ? $_POST['action'] : '';

	if ($action === 'save_definition') {
		$name = isset($_POST['name']) ? trim((string) $_POST['name']) : '';
		if ($name === '') {
			Alert::set($L->g('Field name is required'), ALERT_STATUS_FAIL);
		} else {
			$options = array();
			if (!empty($_POST['options'])) {
				foreach (explode(',', (string) $_POST['options']) as $option) {
					$option = trim($option);
					if ($option !== '') { $options[] = $option; }
				}
			}
			$saved = $fields->define($name, array(
				'type' => isset($_POST['type']) ? $_POST['type'] : 'text',
				'label' => isset($_POST['label']) && trim($_POST['label']) !== '' ? trim($_POST['label']) : $name,
				'default' => isset($_POST['default']) ? $_POST['default'] : '',
				'options' => $options,
				'required' => !empty($_POST['required'])
			));
			if ($saved) {
				Alert::set($L->g('Field saved'));
			} else {
				Alert::set($L->g('Field name is not valid'), ALERT_STATUS_FAIL);
			}
		}
	} elseif ($action === 'delete_definition') {
		$name = isset($_POST['name']) ? (string) $_POST['name'] : '';
		if ($fields->remove($name)) {
			Alert::set($L->g('Field deleted'));
		}
	} elseif ($action === 'save_values') {
		$pageKey = isset($_POST['pageKey']) ? (string) $_POST['pageKey'] : '';
		$values = isset($_POST['custom']) && is_array($_POST['custom']) ? $_POST['custom'] : array();
		foreach ($fields->definitions() as $fieldName => $definition) {
			if ($definition['type'] === 'checkbox' && !array_key_exists($fieldName, $values)) {
				$values[$fieldName] = 0;
			}
		}
		if ($fields->setPageValues($pageKey, $values)) {
			Alert::set($L->g('Custom field values saved'));
			Redirect::page('fields?page=' . urlencode($pageKey));
		}
		Alert::set($L->g('Page not found'), ALERT_STATUS_FAIL);
	}
}

$definitions = $fields->definitions();
$pageKey = isset($_GET['page']) ? trim((string) $_GET['page']) : '';
$pageValues = ($pageKey !== '') ? $fields->pageValues($pageKey) : null;
$allPages = $pagesRepo->all();
$layout['title'] .= ' - ' . $L->g('Custom fields');
