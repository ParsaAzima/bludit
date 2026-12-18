<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Add a plugin'), '', ui_btn($L->g('Plugins'), array('href' => HTML_PATH_ADMIN_ROOT . 'plugins', 'icon' => 'arrow-left', 'variant' => 'outline', 'size' => 'sm')));

if (!PluginInstaller::writable()) {
	echo ui_alert('<strong>' . $L->g('The directory bl-plugins is not writable') . '</strong><br>' . $L->g('Change the permissions of the directory to install plugins from the admin panel'), 'danger');
}
?>
<h2 class="mb-1 text-base font-semibold"><?php $L->p('Upload a plugin') ?></h2>
<p class="mb-3 text-sm text-muted-foreground"><?php $L->g('Select the zip file of the plugin, the plugin is verified before being installed') ?></p>
<form method="post" enctype="multipart/form-data" class="ui-card max-w-2xl space-y-4 p-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<input type="hidden" name="action" value="upload">
	<div class="grid gap-2">
		<label class="ui-label" for="jspluginZip"><?php $L->g('Zip file') ?></label>
		<input type="file" id="jspluginZip" name="pluginZip" accept=".zip" class="ui-input py-1.5 file:me-3 file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1 file:text-xs file:font-medium" required>
	</div>
	<div><?php echo ui_btn($L->g('Install'), array('icon' => 'download')) ?></div>
</form>

<h2 class="mb-3 mt-8 text-base font-semibold"><?php $L->p('Plugins directory') ?></h2>
<?php
if (!Signature::available()) {
	echo ui_alert($L->g('Install the PHP extension sodium or openssl to install plugins from the plugins directory'), 'warning');
	return;
}
if ($pluginsDirectory === false) {
	echo ui_alert($L->g('The plugins directory is not available, check the connection of your server to the internet'), 'warning');
	echo '<form method="post" class="mt-3"><input type="hidden" name="tokenCSRF" value="' . ui_e($security->getTokenCSRF()) . '"><input type="hidden" name="action" value="refresh">' . ui_btn($L->g('Try again'), array('variant' => 'outline')) . '</form>';
	return;
}
if (empty($pluginsDirectory)) {
	echo ui_alert($L->g('There are no plugins available for this version of Bludit'), 'info');
	return;
}
?>
<div class="mb-4 max-w-sm" data-filter-group>
	<div class="relative">
		<span class="fa fa-search pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-xs text-muted-foreground"></span>
		<input type="search" data-filter-input class="ui-input ps-8" placeholder="<?php $L->p('Search plugins') ?>">
	</div>
</div>
<div class="ui-card overflow-hidden">
	<div class="divide-y">
		<?php foreach ($pluginsDirectory as $pluginId => $plugin): $installed = PluginInstaller::exists($pluginId); ?>
		<div class="flex flex-wrap items-start gap-3 px-5 py-4" id="<?php echo ui_e($pluginId) ?>" data-filter-item>
			<div class="min-w-0 flex-1">
				<div class="flex flex-wrap items-center gap-2">
					<span class="font-medium"><?php echo Sanitize::html($plugin['name']) ?></span>
					<?php if ($installed): ?><?php echo ui_badge($L->g('Installed'), 'muted') ?><?php endif; ?>
				</div>
				<p class="mt-1 text-sm text-muted-foreground"><?php echo Sanitize::html(PluginsDirectory::description($plugin)) ?></p>
				<?php if (!$installed): ?>
				<form method="post" class="mt-2 inline">
					<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
					<input type="hidden" name="action" value="install">
					<input type="hidden" name="pluginId" value="<?php echo ui_e($pluginId) ?>">
					<button type="submit" class="text-xs font-medium text-primary hover:underline"><?php $L->g('Install') ?></button>
				</form>
				<?php endif; ?>
			</div>
			<div class="text-end text-xs text-muted-foreground">
				<p><?php echo Sanitize::html($plugin['version']) ?></p>
				<?php if (!empty($plugin['website'])): ?><a class="hover:text-foreground" target="_blank" rel="noopener noreferrer" href="<?php echo Sanitize::html($plugin['website']) ?>"><?php echo Sanitize::html($plugin['author']) ?></a><?php else: ?><?php echo Sanitize::html($plugin['author']) ?><?php endif; ?>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
</div>
