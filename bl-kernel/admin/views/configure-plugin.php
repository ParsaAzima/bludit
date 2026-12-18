<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($plugin->name(), '', ui_btn($L->g('Plugins'), array('href' => HTML_PATH_ADMIN_ROOT . 'plugins', 'icon' => 'arrow-left', 'variant' => 'outline', 'size' => 'sm')));
if (!$plugin->isCompatible()) {
	echo ui_alert($L->g('This plugin may not be supported by this version of Bludit'), 'warning');
}
?>
<form method="post" class="plugin-form space-y-4">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<div class="ui-card p-6">
		<?php echo $plugin->form(); ?>
	</div>
	<?php if ($plugin->formButtons()): ?>
	<div class="flex flex-wrap items-center gap-2">
		<?php echo ui_btn($L->g('Save'), array('name' => 'save', 'icon' => 'check')) ?>
		<?php echo ui_btn($L->g('Cancel'), array('href' => HTML_PATH_ADMIN_ROOT . 'plugins', 'variant' => 'outline')) ?>
	</div>
	<?php endif; ?>
</form>
