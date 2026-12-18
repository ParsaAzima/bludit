<?php
use Bludit\Repository\PagesRepository;

defined('BLUDIT') or die('Bludit CMS.');
checkRole(array('admin', 'editor'));

$seo = app('seo');
$pagesRepo = new PagesRepository();

if (isset($_GET['sitemap'])) {
	header('Content-Type: application/xml; charset=utf-8');
	echo $seo->sitemap($site->domain());
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
	$pageKey = isset($_POST['pageKey']) ? (string) $_POST['pageKey'] : '';
	$pageRow = $pagesRepo->find($pageKey);
	if ($pageRow === null) {
		Alert::set($L->g('Page not found'), ALERT_STATUS_FAIL);
	} else {
		$pagesRepo->update($pageKey, array(
			'title' => isset($_POST['title']) ? trim((string) $_POST['title']) : '',
			'description' => isset($_POST['description']) ? trim((string) $_POST['description']) : '',
			'noindex' => !empty($_POST['noindex']),
			'nofollow' => !empty($_POST['nofollow']),
			'noarchive' => !empty($_POST['noarchive'])
		));
		Alert::set($L->g('SEO settings saved'));
		Redirect::page('seo?page=' . urlencode($pageKey));
	}
}

$allPages = $pagesRepo->all();
$pageKey = isset($_GET['page']) ? trim((string) $_GET['page']) : '';
if ($pageKey === '' && !empty($allPages)) {
	$keys = array_keys($allPages);
	$pageKey = $keys[0];
}
$pageRow = ($pageKey !== '') ? $pagesRepo->find($pageKey) : null;
if ($pageRow === null && $pageKey !== '') {
	$pageKey = '';
}
$analysis = ($pageRow !== null) ? $seo->analyzePage($pageKey) : null;
$metaHtml = '';
if ($pageRow !== null) {
	$metaHtml = $seo->render($seo->buildForPage($pageKey, $site->domain()));
}
$layout['title'] .= ' - SEO';
