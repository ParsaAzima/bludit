<?php
use Bludit\Repository\PagesRepository;

defined('BLUDIT') or die('Bludit CMS.');
checkRole(array('admin', 'editor'));

$revisions = app('revisions');
$pagesRepo = new PagesRepository();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'restore') {
	$id = isset($_POST['id']) ? (string) $_POST['id'] : '';
	$pageKey = $revisions->restore($id);
	if ($pageKey !== false) {
		Alert::set($L->g('Revision restored'));
		Redirect::page('revisions?page=' . urlencode($pageKey));
	}
	Alert::set($L->g('Revision not found'), ALERT_STATUS_FAIL);
}

$selectedPage = isset($_GET['page']) ? trim((string) $_GET['page']) : '';
$list = ($selectedPage !== '') ? $revisions->forPage($selectedPage) : $revisions->recent(50);
$allPages = $pagesRepo->all();
$layout['title'] .= ' - ' . $L->g('Revisions');
