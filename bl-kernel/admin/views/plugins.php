<?php defined('BLUDIT') or die('Bludit CMS.');

$pluginsAvailable = PluginsDirectory::getCachedIndex();
if ($pluginsAvailable === false) { $pluginsAvailable = array(); }

if (!function_exists('pluginUpdateAvailable')) {
	function pluginUpdateAvailable($plugin, $pluginsAvailable) {
		$id = $plugin->directoryName();
		if (!isset($pluginsAvailable[$id])) { return false; }
		if (version_compare($pluginsAvailable[$id]['version'], $plugin->version(), '>')) { return $pluginsAvailable[$id]; }
		return false;
	}
}
if (!function_exists('pluginPostButton')) {
	function pluginPostButton($url, $text, $class = '') {
		global $security;
		return '<form method="post" class="inline" action="' . $url . '"><input type="hidden" name="tokenCSRF" value="' . $security->getTokenCSRF() . '"><button type="submit" class="ui-btn ui-btn-ghost h-7 px-2 text-xs ' . $class . '">' . $text . '</button></form>';
	}
}
if (!function_exists('pluginAdminActions')) {
	function pluginAdminActions($plugin, $pluginsAvailable) {
		global $L, $security;
		$id = $plugin->directoryName();
		$html = '';
		if (pluginUpdateAvailable($plugin, $pluginsAvailable) !== false) {
			$html .= '<form method="post" class="inline" action="' . HTML_PATH_ADMIN_ROOT . 'update-plugin"><input type="hidden" name="tokenCSRF" value="' . $security->getTokenCSRF() . '"><input type="hidden" name="pluginId" value="' . $id . '"><button type="submit" class="ui-btn ui-btn-ghost h-7 px-2 text-xs">' . $L->g('Update') . '</button></form>';
		}
		$html .= '<form method="post" class="inline" action="' . HTML_PATH_ADMIN_ROOT . 'delete-plugin" onsubmit="return confirm(' . ui_e(json_encode($L->g('Are you sure you want to delete this plugin?'))) . ')"><input type="hidden" name="tokenCSRF" value="' . $security->getTokenCSRF() . '"><input type="hidden" name="pluginId" value="' . $id . '"><button type="submit" class="ui-btn ui-btn-ghost h-7 px-2 text-xs text-destructive hover:bg-destructive/10">' . $L->g('Delete') . '</button></form>';
		return $html;
	}
}

$actions = ui_btn($L->g('Add a plugin'), array('href' => HTML_PATH_ADMIN_ROOT . 'add-plugin', 'icon' => 'plus', 'size' => 'sm'))
	. ui_btn($L->g('Change the position of the plugins'), array('href' => HTML_PATH_ADMIN_ROOT . 'plugins-position', 'icon' => 'arrows', 'variant' => 'outline', 'size' => 'sm'));
echo ui_page_header($L->g('Plugins'), '', $actions);

if (defined('BLUDIT_PRO_LICENSE_INVALID')) {
	echo ui_alert(sprintf($L->g('The Bludit PRO license is not valid for this version'), Sanitize::html(BLUDIT_PRO_LICENSE_INVALID), Sanitize::html(BLUDIT_VERSION)), 'warning');
}
?>
<div class="mb-4 max-w-sm" data-filter-group>
	<div class="relative">
		<span class="fa fa-search pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-xs text-muted-foreground"></span>
		<input type="search" data-filter-input class="ui-input ps-8" placeholder="<?php $L->p('Search plugins') ?>">
	</div>
</div>

<h2 class="mb-3 text-base font-semibold"><?php $L->p('Enabled plugins') ?></h2>
<div class="ui-card mb-8 overflow-hidden">
	<?php if (empty($pluginsInstalled)): ?>
	<p class="p-6 text-sm text-muted-foreground"><?php $L->p('No plugins') ?></p>
	<?php else: ?>
	<div class="divide-y">
		<?php foreach ($pluginsInstalled as $plugin): if ($plugin->type() === 'theme') { continue; } ?>
		<div class="flex flex-wrap items-start gap-3 px-5 py-4" id="<?php echo ui_e($plugin->className()) ?>" data-filter-item>
			<div class="min-w-0 flex-1">
				<div class="flex flex-wrap items-center gap-2">
					<span class="font-medium"><?php echo ui_e($plugin->name()) ?></span>
					<span class="ui-badge border-transparent bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"><?php $L->p('Enabled') ?></span>
					<?php $newVersion = pluginUpdateAvailable($plugin, $pluginsAvailable); if ($newVersion !== false): ?><span class="ui-badge border-transparent bg-sky-500/15 text-sky-700"><?php echo ui_e($newVersion['version']) ?></span><?php endif; ?>
				</div>
				<p class="mt-1 text-sm text-muted-foreground"><?php echo ui_e($plugin->description()) ?></p>
				<div class="mt-2 flex flex-wrap items-center gap-1">
					<?php if (method_exists($plugin, 'form')): ?><a class="ui-btn ui-btn-ghost h-7 px-2 text-xs" href="<?php echo HTML_PATH_ADMIN_ROOT . 'configure-plugin/' . ui_e($plugin->className()) ?>"><span class="fa fa-cog"></span><span><?php $L->p('Settings') ?></span></a><?php endif; ?>
					<?php echo pluginPostButton(HTML_PATH_ADMIN_ROOT . 'uninstall-plugin/' . ui_e($plugin->className()), $L->g('Deactivate')); ?>
					<?php echo pluginAdminActions($plugin, $pluginsAvailable); ?>
				</div>
			</div>
			<div class="text-end text-xs text-muted-foreground">
				<p><?php echo ui_e($plugin->version()) ?></p>
				<a class="hover:text-foreground" target="_blank" href="<?php echo ui_e($plugin->website()) ?>"><?php echo ui_e($plugin->author()) ?></a>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</div>

<h2 class="mb-3 text-base font-semibold"><?php $L->p('Disabled plugins') ?></h2>
<div class="ui-card overflow-hidden">
	<?php $pluginsNotInstalled = array_diff_key($plugins['all'], $pluginsInstalled); ?>
	<?php if (empty($pluginsNotInstalled)): ?>
	<p class="p-6 text-sm text-muted-foreground"><?php $L->p('No plugins') ?></p>
	<?php else: ?>
	<div class="divide-y">
		<?php foreach ($pluginsNotInstalled as $plugin): if ($plugin->type() === 'theme') { continue; } ?>
		<div class="flex flex-wrap items-start gap-3 px-5 py-4" id="<?php echo ui_e($plugin->className()) ?>" data-filter-item>
			<div class="min-w-0 flex-1">
				<div class="flex flex-wrap items-center gap-2">
					<span class="font-medium"><?php echo ui_e($plugin->name()) ?></span>
					<?php echo ui_badge($L->g('Disabled'), 'muted') ?>
				</div>
				<p class="mt-1 text-sm text-muted-foreground"><?php echo ui_e($plugin->description()) ?></p>
				<div class="mt-2 flex flex-wrap items-center gap-1">
					<?php if ($plugin->locked()): ?>
					<a class="ui-btn ui-btn-ghost h-7 px-2 text-xs" target="_blank" href="https://pro.bludit.com"><span class="fa fa-lock"></span><span><?php $L->g('Requires Bludit PRO') ?></span></a>
					<?php else: ?>
					<?php echo pluginPostButton(HTML_PATH_ADMIN_ROOT . 'install-plugin/' . ui_e($plugin->className()), $L->g('Activate'), 'text-primary'); ?>
					<?php endif; ?>
					<?php echo pluginAdminActions($plugin, $pluginsAvailable); ?>
				</div>
			</div>
			<div class="text-end text-xs text-muted-foreground">
				<p><?php echo ui_e($plugin->version()) ?></p>
				<a class="hover:text-foreground" target="_blank" href="<?php echo ui_e($plugin->website()) ?>"><?php echo ui_e($plugin->author()) ?></a>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</div>
