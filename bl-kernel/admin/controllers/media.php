<?php
defined('BLUDIT') or die('Bludit CMS.');
checkRole(array('admin', 'editor'));

$media = app('media');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = isset($_POST['action']) ? $_POST['action'] : '';

	if ($action === 'upload') {
		if (empty($_FILES['file']) || !isset($_FILES['file']['error']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
			Alert::set($L->g('Unable to upload the file, check the size of the file'), ALERT_STATUS_FAIL);
		} else {
			$original = basename((string) $_FILES['file']['name']);
			$ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
			if (!in_array($ext, $media->extensions(), true)) {
				Alert::set($L->g('File type is not allowed'), ALERT_STATUS_FAIL);
			} else {
				$base = preg_replace('/[^a-zA-Z0-9._-]/', '-', pathinfo($original, PATHINFO_FILENAME));
				$base = trim($base, '-.');
				if ($base === '') { $base = 'file'; }
				$dir = PATH_UPLOADS_PAGES . 'library' . DS;
				if (!is_dir($dir)) { @mkdir($dir, DIR_PERMISSIONS, true); }
				$filename = $base . '.' . $ext;
				$i = 1;
				while (file_exists($dir . $filename)) {
					$filename = $base . '-' . $i . '.' . $ext;
					$i++;
				}
				if (move_uploaded_file($_FILES['file']['tmp_name'], $dir . $filename)) {
					$media->sync();
					Alert::set($L->g('File uploaded'));
				} else {
					Alert::set($L->g('Unable to upload the file, check the size of the file'), ALERT_STATUS_FAIL);
				}
			}
		}
	} elseif ($action === 'delete') {
		$key = isset($_POST['key']) ? (string) $_POST['key'] : '';
		if ($media->deleteFile($key)) {
			Alert::set($L->g('File deleted'));
		} else {
			Alert::set($L->g('File not found'), ALERT_STATUS_FAIL);
		}
	} elseif ($action === 'save_alt') {
		$key = isset($_POST['key']) ? (string) $_POST['key'] : '';
		$alt = isset($_POST['alt']) ? Sanitize::html(trim((string) $_POST['alt'])) : '';
		if ($media->find($key) !== null) {
			$media->setMetadata($key, array('alt' => $alt));
			Alert::set($L->g('Alt text saved'));
		}
	}
}

$search = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$pageNum = isset($_GET['p']) ? max(1, (int) $_GET['p']) : 1;
$result = $media->listFiles($pageNum, 24, $search);
$stats = $media->stats();
$layout['title'] .= ' - ' . $L->g('Media library');
