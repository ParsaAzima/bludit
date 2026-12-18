<?php
defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Developers'), 'PHP ' . phpversion(), ui_btn($L->g('Version'), array('href' => HTML_PATH_ADMIN_ROOT . 'version', 'icon' => 'arrow-left', 'variant' => 'outline', 'size' => 'sm')));

$uploadOptions = array(
	'upload_max_filesize' => ini_get('upload_max_filesize'),
	'post_max_size' => ini_get('post_max_size'),
	'upload_tmp_dir' => ini_get('upload_tmp_dir')
);
echo '<div class="ui-card mb-6 p-5">';
printTable('File Uploads', $uploadOptions);
echo '</div><div class="ui-card mb-6 p-5">';
printTable('Loaded extensions', get_loaded_extensions());
echo '</div><div class="ui-card mb-6 p-5">';
$constants = get_defined_constants(true);
printTable('Bludit Constants', isset($constants['user']) ? $constants['user'] : array());
echo '</div><div class="ui-card mb-6 p-5">';
printTable('$site object database', $site->db);
echo '</div>';
