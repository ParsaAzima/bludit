<?php
use Bludit\Repository\PagesRepository;
use Throwable;

defined('BLUDIT') or die('Bludit CMS.');
checkRole(array('admin'));

$languages = app('languages');
$pagesRepo = new PagesRepository();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = isset($_POST['action']) ? $_POST['action'] : '';

	if ($action === 'import') {
		$code = isset($_POST['code']) ? strtolower(trim((string) $_POST['code'])) : '';
		if ($code === '') {
			Alert::set($L->g('Language code is required'), ALERT_STATUS_FAIL);
		} else {
			try {
				$count = $languages->importFile($code);
				Alert::set(sprintf($L->g('%d strings imported'), $count));
			} catch (Throwable $e) {
				Alert::set($e->getMessage(), ALERT_STATUS_FAIL);
			}
		}
	} elseif ($action === 'import_all') {
		$res = $languages->importAll();
		Alert::set(sprintf($L->g('%d languages imported'), count($res)));
	} elseif ($action === 'add') {
		$code = isset($_POST['code']) ? strtolower(trim((string) $_POST['code'])) : '';
		if ($code === '') {
			Alert::set($L->g('Language code is required'), ALERT_STATUS_FAIL);
		} else {
			$added = $languages->addLanguage($code, array(
				'name' => isset($_POST['name']) && trim($_POST['name']) !== '' ? trim($_POST['name']) : $code,
				'native' => isset($_POST['native']) && trim($_POST['native']) !== '' ? trim($_POST['native']) : $code,
				'locale' => isset($_POST['locale']) && trim($_POST['locale']) !== '' ? trim($_POST['locale']) : $code,
				'direction' => (isset($_POST['direction']) && $_POST['direction'] === 'rtl') ? 'rtl' : 'ltr',
				'active' => 1
			));
			if ($added) {
				Alert::set($L->g('Language added'));
			} else {
				Alert::set($L->g('Language already exists'), ALERT_STATUS_FAIL);
			}
		}
	} elseif ($action === 'set_default') {
		$code = isset($_POST['code']) ? (string) $_POST['code'] : '';
		if ($languages->setDefault($code)) {
			Alert::set($L->g('Default language updated'));
		}
	} elseif ($action === 'toggle') {
		$code = isset($_POST['code']) ? (string) $_POST['code'] : '';
		$language = $languages->find($code);
		if ($language !== null) {
			$languages->setActive($code, (int) $language['active'] !== 1);
			Alert::set($L->g('Language updated'));
		}
	} elseif ($action === 'delete') {
		$code = isset($_POST['code']) ? (string) $_POST['code'] : '';
		$language = $languages->find($code);
		if ($language === null) {
			Alert::set($L->g('Language not found'), ALERT_STATUS_FAIL);
		} elseif ((int) $language['is_default'] === 1) {
			Alert::set($L->g('The default language cannot be deleted'), ALERT_STATUS_FAIL);
		} else {
			$languages->removeLanguage($code);
			Alert::set($L->g('Language deleted'));
		}
	} elseif ($action === 'save_translation') {
		$code = isset($_POST['code']) ? (string) $_POST['code'] : '';
		$key = isset($_POST['key']) ? (string) $_POST['key'] : '';
		$value = isset($_POST['value']) ? (string) $_POST['value'] : '';
		if ($key !== '' && $languages->setTranslation($code, $key, $value)) {
			Alert::set($L->g('Translation saved'));
		}
		Redirect::page('languages?lang=' . urlencode($code));
	} elseif ($action === 'save_page_translation') {
		$pageKey = isset($_POST['pageKey']) ? (string) $_POST['pageKey'] : '';
		$code = isset($_POST['code']) ? (string) $_POST['code'] : '';
		if ($pageKey !== '' && $languages->setPageTranslation($pageKey, $code, array(
			'title' => isset($_POST['title']) ? (string) $_POST['title'] : '',
			'description' => isset($_POST['description']) ? (string) $_POST['description'] : '',
			'content' => isset($_POST['content']) ? (string) $_POST['content'] : ''
		))) {
			Alert::set($L->g('Page translation saved'));
		}
		Redirect::page('languages?page=' . urlencode($pageKey) . '&lang=' . urlencode($code));
	}
}

$langList = $languages->languages();
$default = $languages->defaultLanguage();
$selectedLang = isset($_GET['lang']) ? trim((string) $_GET['lang']) : '';
if ($selectedLang === '' || !isset($langList[$selectedLang])) {
	$selectedLang = isset($langList[$default]) ? $default : (empty($langList) ? '' : array_key_first($langList));
}
$search = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$editKey = isset($_GET['edit']) ? (string) $_GET['edit'] : '';
$editValue = '';
if ($selectedLang !== '' && $editKey !== '') {
	$editValue = (string) $languages->get($selectedLang, $editKey, '');
}
$allTranslations = ($selectedLang !== '') ? $languages->translations($selectedLang) : array();
if ($search !== '') {
	$allTranslations = array_filter($allTranslations, function ($value, $key) use ($search) {
		return stripos($key, $search) !== false || stripos((string) $value, $search) !== false;
	}, ARRAY_FILTER_USE_BOTH);
}
$totalTranslations = count($allTranslations);
$perPage = 50;
$pageNum = max(1, (int) (isset($_GET['p']) ? $_GET['p'] : 1));
$totalPages = max(1, (int) ceil($totalTranslations / $perPage));
if ($pageNum > $totalPages) { $pageNum = $totalPages; }
$translations = array_slice($allTranslations, ($pageNum - 1) * $perPage, $perPage, true);
$availableCodes = array();
foreach (glob(PATH_LANGUAGES . '*.json') as $file) {
	$availableCodes[] = basename($file, '.json');
}
$allPages = $pagesRepo->all();
$pageKey = isset($_GET['page']) ? trim((string) $_GET['page']) : '';
$pageTranslation = ($pageKey !== '' && $selectedLang !== '') ? $languages->pageTranslation($pageKey, $selectedLang) : null;
$layout['title'] .= ' - ' . $L->g('Languages');
