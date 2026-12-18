<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Edit Category'), ui_e($categoryMap['name']));
?>
<form method="post" id="jsform" class="ui-card max-w-2xl p-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<input type="hidden" name="action" id="jsaction" value="edit">
	<input type="hidden" name="oldKey" value="<?php echo ui_e($categoryMap['key']) ?>">
	<?php
	echo ui_input(array(
		'name' => 'name',
		'label' => $L->g('Name'),
		'value' => $categoryMap['name'],
		'required' => true
	));
	echo ui_textarea(array(
		'name' => 'description',
		'label' => $L->g('Description'),
		'value' => isset($categoryMap['description']) ? $categoryMap['description'] : '',
		'rows' => 3
	));
	echo ui_input(array(
		'name' => 'template',
		'label' => $L->g('Template'),
		'value' => isset($categoryMap['template']) ? $categoryMap['template'] : ''
	));
	echo ui_input(array(
		'name' => 'newKey',
		'label' => $L->g('Friendly URL'),
		'value' => $categoryMap['key'],
		'tip' => ui_e(DOMAIN_CATEGORIES . $categoryMap['key'])
	));
	?>
	<div class="flex flex-wrap items-center gap-2">
		<?php echo ui_btn($L->g('Save'), array('name' => 'save', 'icon' => 'check')) ?>
		<button type="button" class="ui-btn ui-btn-destructive h-9 px-4" data-bs-toggle="modal" data-bs-target="#jsdeleteModal"><span class="fa fa-trash"></span><span><?php $L->p('Delete') ?></span></button>
		<?php echo ui_btn($L->g('Cancel'), array('href' => HTML_PATH_ADMIN_ROOT . 'categories', 'variant' => 'outline')) ?>
	</div>
</form>

<?php echo Bootstrap::modal(array(
	'buttonPrimary' => $L->g('Delete'),
	'buttonPrimaryClass' => 'btn-danger jsbuttonDeleteAccept',
	'buttonSecondary' => $L->g('Cancel'),
	'buttonSecondaryClass' => 'btn-link',
	'modalTitle' => $L->g('Delete category'),
	'modalText' => $L->g('Are you sure you want to delete this category?'),
	'modalId' => 'jsdeleteModal'
)); ?>
<script>
document.querySelector('.jsbuttonDeleteAccept').addEventListener('click', function () {
	document.getElementById('jsaction').value = 'delete';
	document.getElementById('jsform').submit();
});
</script>
