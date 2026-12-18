<?php defined('BLUDIT') or die('Bludit CMS.');

$parts = array();
$parts[] = ui_btn($L->g('Sitemap'), array('href' => HTML_PATH_ADMIN_ROOT . 'seo?sitemap=1', 'target' => '_blank', 'variant' => 'outline', 'size' => 'sm', 'icon' => 'sitemap'));
echo ui_page_header($L->g('SEO'), $L->g('Analyze pages, edit meta tags and preview the generated markup.'), implode(' ', $parts));
?>
<form method="get" action="<?php echo HTML_PATH_ADMIN_ROOT . 'seo' ?>" class="ui-card mb-6 flex flex-wrap items-end gap-3 p-5">
	<div class="min-w-64 flex-1">
		<?php echo ui_select(array(
			'name' => 'page',
			'label' => $L->g('Page'),
			'options' => array_map(function ($p) { return empty($p['title']) ? $p['page_key'] : $p['title']; }, $allPages),
			'selected' => $pageKey,
			'emptyOption' => '- ' . $L->g('Choose a page') . ' -'
		)); ?>
	</div>
	<?php echo ui_btn($L->g('Analyze'), array('type' => 'submit', 'variant' => 'outline', 'icon' => 'search')) ?>
</form>

<?php if ($pageRow === null): ?>
<?php echo ui_empty($L->g('Choose a page to analyze.')); ?>
<?php else: ?>
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
	<div class="space-y-6">
		<div class="ui-card p-6">
			<div class="flex flex-wrap items-center justify-between gap-3">
				<div>
					<h2 class="text-base font-semibold"><?php echo ui_e($L->g('SEO score')); ?></h2>
					<p class="text-sm text-muted-foreground"><?php echo ui_e($pageKey) ?></p>
				</div>
				<span class="text-3xl font-bold <?php echo $analysis['score'] >= 70 ? 'text-emerald-600 dark:text-emerald-400' : ($analysis['score'] >= 40 ? 'text-amber-600 dark:text-amber-400' : 'text-destructive') ?>"><?php echo (int) $analysis['score'] ?><span class="text-base text-muted-foreground">/100</span></span>
			</div>
			<div class="mt-4 h-2 w-full overflow-hidden rounded-full bg-muted">
				<div class="h-full rounded-full bg-primary transition-all" style="width: <?php echo (int) $analysis['score'] ?>%"></div>
			</div>
			<div class="mt-5 divide-y">
				<?php foreach ($analysis['checks'] as $check): ?>
				<div class="flex items-start gap-3 py-2.5 text-sm">
					<span class="mt-0.5 <?php echo $check['passed'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-destructive' ?>"><span class="fa <?php echo $check['passed'] ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></span></span>
					<span class="flex-1"><?php echo ui_e($check['message']) ?></span>
				</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="ui-card p-6">
			<h2 class="mb-3 text-base font-semibold"><?php $L->p('Generated meta tags') ?></h2>
			<pre class="overflow-x-auto rounded-lg border bg-muted/40 p-4 text-xs leading-relaxed" dir="ltr"><?php echo ui_e($metaHtml) ?></pre>
		</div>
	</div>

	<form method="post" class="ui-card h-fit space-y-5 p-6">
		<h2 class="text-base font-semibold"><?php $L->p('Meta settings') ?></h2>
		<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
		<input type="hidden" name="action" value="save">
		<input type="hidden" name="pageKey" value="<?php echo ui_e($pageKey) ?>">
		<?php
		echo ui_input(array('name' => 'title', 'label' => $L->g('Title'), 'value' => isset($pageRow['title']) ? $pageRow['title'] : ''));
		echo ui_textarea(array('name' => 'description', 'label' => $L->g('Meta description'), 'value' => isset($pageRow['description']) ? $pageRow['description'] : '', 'rows' => 4));
		echo ui_checkbox(array('name' => 'noindex', 'label' => 'noindex', 'checked' => !empty($pageRow['noindex']), 'description' => $L->g('This tells search engines not to show this page in their search results.')));
		echo ui_checkbox(array('name' => 'nofollow', 'label' => 'nofollow', 'checked' => !empty($pageRow['nofollow']), 'description' => $L->g('This tells search engines not to follow links on this page.')));
		echo ui_checkbox(array('name' => 'noarchive', 'label' => 'noarchive', 'checked' => !empty($pageRow['noarchive']), 'description' => $L->g('This tells search engines not to save a cached copy of this page.')));
		echo ui_btn($L->g('Save'), array('icon' => 'check'));
		?>
	</form>
</div>
<?php endif; ?>
