<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('New category'));
?>
<form method="post" class="ui-card max-w-2xl p-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<?php
	echo ui_input(array(
		'name' => 'name',
		'label' => $L->g('Name'),
		'value' => isset($_POST['name']) ? $_POST['name'] : (isset($_POST['category']) ? $_POST['category'] : ''),
		'required' => true
	));
	echo ui_textarea(array(
		'name' => 'description',
		'label' => $L->g('Description'),
		'value' => isset($_POST['description']) ? $_POST['description'] : '',
		'rows' => 3
	));
	?>
	<div class="flex flex-wrap items-center gap-2">
		<?php echo ui_btn($L->g('Save'), array('name' => 'save', 'icon' => 'check')) ?>
		<?php echo ui_btn($L->g('Cancel'), array('href' => HTML_PATH_ADMIN_ROOT . 'categories', 'variant' => 'outline')) ?>
	</div>
</form>
