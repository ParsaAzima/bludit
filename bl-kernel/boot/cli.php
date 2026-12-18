<?php defined('BLUDIT') or die('Bludit CMS.');

// Minimal request environment so boot/init.php can run from the command line
if (!isset($_SERVER['REQUEST_URI'])) {
	$_SERVER['REQUEST_URI'] = '/';
}
if (!isset($_SERVER['SCRIPT_NAME'])) {
	$_SERVER['SCRIPT_NAME'] = '/bl-cli';
}
if (!isset($_SERVER['PHP_SELF'])) {
	$_SERVER['PHP_SELF'] = '/bl-cli';
}
if (!isset($_SERVER['HTTP_HOST'])) {
	$_SERVER['HTTP_HOST'] = 'localhost';
}
if (!isset($_SERVER['DOCUMENT_ROOT'])) {
	$_SERVER['DOCUMENT_ROOT'] = PATH_ROOT;
}
if (!isset($_SERVER['REQUEST_METHOD'])) {
	$_SERVER['REQUEST_METHOD'] = 'CLI';
}
if (!isset($_SERVER['REMOTE_ADDR'])) {
	$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
}
if (!isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
	$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en';
}

require(PATH_BOOT . 'init.php');

$application = new \Bludit\Cli\Application();
exit($application->run($argv));
