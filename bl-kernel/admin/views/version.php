<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Version'), '', ui_btn($L->g('Developers'), array('href' => HTML_PATH_ADMIN_ROOT . 'developers', 'icon' => 'gears', 'variant' => 'outline', 'size' => 'sm')));
$rows = array(
	$L->g('Edition') => defined('BLUDIT_PRO') ? 'PRO - ' . $L->g('Thanks for supporting Bludit') : (defined('BLUDIT_PRO_LICENSE_INVALID') ? 'Standard - ' . sprintf($L->g('The Bludit PRO license is not valid for this version'), Sanitize::html(BLUDIT_PRO_LICENSE_INVALID), Sanitize::html(BLUDIT_VERSION)) : 'Standard - ' . $L->g('Upgrade to Bludit PRO')),
	$L->g('Version') => BLUDIT_VERSION,
	$L->g('Codename') => BLUDIT_CODENAME,
	$L->g('Build number') => BLUDIT_BUILD,
	$L->g('Disk usage') => Filesystem::bytesToHumanFileSize(Filesystem::getSize(PATH_ROOT))
);
?>
<div class="ui-card max-w-2xl overflow-hidden">
	<?php foreach ($rows as $label => $value): ?>
	<div class="flex items-center justify-between gap-4 border-b px-5 py-3 text-sm last:border-b-0">
		<span class="text-muted-foreground"><?php echo ui_e($label) ?></span>
		<span class="text-end font-medium"><?php echo $value ?></span>
	</div>
	<?php endforeach; ?>
</div>

<?php if ($login->role() === 'admin'): ?>
<div class="mt-8 max-w-2xl">
	<h2 class="mb-3 text-base font-semibold"><?php $L->p('Updates') ?></h2>
	<div class="ui-card p-6 text-sm">
		<?php
		if (pluginActivated('pluginVersion')) {
			echo getPlugin('pluginVersion')->renderUpdates();
		} else {
			echo '<p>' . sprintf($L->g('Enable the %s plugin to check for updates of Bludit'), $L->g('Version')) . ' <a class="font-medium text-primary hover:underline" href="' . HTML_PATH_ADMIN_ROOT . 'plugins">' . $L->g('Plugins') . '</a></p>';
		}
		?>
	</div>
</div>
<?php endif; ?>
