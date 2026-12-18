<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Media library'), sprintf($L->g('%d files, %s'), (int) $stats['files'], Filesystem::bytesToHumanFileSize($stats['bytes'])));
?>
<div class="mb-6 grid gap-4 lg:grid-cols-[minmax(0,1fr)_380px]">
	<form method="get" action="<?php echo HTML_PATH_ADMIN_ROOT . 'media' ?>" class="ui-card flex flex-wrap items-end gap-3 p-5">
		<div class="min-w-48 flex-1">
			<label class="ui-label mb-2" for="jsmediaSearch"><?php $L->p('Search') ?></label>
			<input type="search" id="jsmediaSearch" name="q" value="<?php echo ui_e($search) ?>" class="ui-input" placeholder="<?php $L->p('Search') ?>">
		</div>
		<?php echo ui_btn($L->g('Search'), array('type' => 'submit', 'variant' => 'outline', 'icon' => 'search')) ?>
	</form>
	<form method="post" action="<?php echo HTML_PATH_ADMIN_ROOT . 'media' ?>" enctype="multipart/form-data" class="ui-card flex flex-wrap items-end gap-3 p-5">
		<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
		<input type="hidden" name="action" value="upload">
		<div class="min-w-48 flex-1">
			<label class="ui-label mb-2" for="jsmediaFile"><?php $L->p('Upload file') ?></label>
			<input type="file" id="jsmediaFile" name="file" class="ui-input py-1.5 file:me-3 file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1 file:text-xs file:font-medium" required>
		</div>
		<?php echo ui_btn($L->g('Upload'), array('type' => 'submit', 'icon' => 'upload')) ?>
	</form>
</div>

<?php if (empty($result['files'])): ?>
<?php echo ui_empty($L->g('No media files found.')); ?>
<?php else: ?>
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
	<?php foreach ($result['files'] as $file):
		$fileUrl = (strpos($file['key'], '/') !== false) ? DOMAIN_UPLOADS_PAGES . $file['key'] : DOMAIN_UPLOADS . $file['key'];
	?>
	<div class="ui-card overflow-hidden">
		<div class="flex h-44 items-center justify-center bg-muted/40 p-2">
			<img src="<?php echo ui_e($fileUrl) ?>" alt="<?php echo ui_e($file['alt']) ?>" loading="lazy" class="max-h-full max-w-full rounded-md object-contain">
		</div>
		<div class="space-y-3 p-4">
			<div>
				<p class="truncate text-sm font-medium" title="<?php echo ui_e($file['key']) ?>"><?php echo ui_e($file['filename']) ?></p>
				<p class="mt-1 text-xs text-muted-foreground">
					<?php if (!empty($file['width']) && !empty($file['height'])): ?><?php echo (int) $file['width'] . '×' . (int) $file['height'] . ' · '; ?><?php endif; ?>
					<?php echo ui_e(Filesystem::bytesToHumanFileSize($file['bytes'])) ?>
				</p>
			</div>
			<form method="post" action="<?php echo HTML_PATH_ADMIN_ROOT . 'media' ?>" class="flex items-center gap-2">
				<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
				<input type="hidden" name="action" value="save_alt">
				<input type="hidden" name="key" value="<?php echo ui_e($file['key']) ?>">
				<input type="text" name="alt" value="<?php echo ui_e($file['alt']) ?>" class="ui-input h-8 text-xs" placeholder="Alt text">
				<button type="submit" class="ui-btn ui-btn-ghost h-8 px-2 text-xs" title="<?php $L->p('Save') ?>"><span class="fa fa-check"></span></button>
			</form>
			<div class="flex items-center justify-between gap-2 border-t pt-3 text-xs">
				<a class="flex items-center gap-1 text-muted-foreground hover:text-foreground" target="_blank" href="<?php echo ui_e($fileUrl) ?>"><span class="fa fa-external-link"></span><?php $L->p('View') ?></a>
				<form method="post" action="<?php echo HTML_PATH_ADMIN_ROOT . 'media' ?>" onsubmit="return confirm(<?php echo ui_e(json_encode($L->g('Delete this file?'))) ?>)">
					<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
					<input type="hidden" name="action" value="delete">
					<input type="hidden" name="key" value="<?php echo ui_e($file['key']) ?>">
					<button type="submit" class="ui-btn ui-btn-ghost h-7 px-2 text-xs text-destructive hover:bg-destructive/10"><span class="fa fa-trash"></span><?php $L->p('Delete') ?></button>
				</form>
			</div>
		</div>
	</div>
	<?php endforeach; ?>
</div>

<?php if ($result['numberOfPages'] > 1): ?>
<nav class="mt-6 flex flex-wrap items-center justify-center gap-3 text-sm">
	<?php if ($pageNum > 1): ?>
	<a class="ui-btn ui-btn-outline h-8 px-3 text-xs" href="<?php echo HTML_PATH_ADMIN_ROOT . 'media?p=' . ($pageNum - 1) . ($search !== '' ? '&q=' . urlencode($search) : '') ?>"><span class="fa fa-angle-left rtl:rotate-180"></span><?php $L->p('Previous') ?></a>
	<?php endif; ?>
	<span class="text-xs text-muted-foreground"><?php echo $pageNum . ' / ' . $result['numberOfPages'] ?></span>
	<?php if ($pageNum < $result['numberOfPages']): ?>
	<a class="ui-btn ui-btn-outline h-8 px-3 text-xs" href="<?php echo HTML_PATH_ADMIN_ROOT . 'media?p=' . ($pageNum + 1) . ($search !== '' ? '&q=' . urlencode($search) : '') ?>"><?php $L->p('Next') ?><span class="fa fa-angle-right rtl:rotate-180"></span></a>
	<?php endif; ?>
</nav>
<?php endif; ?>
<?php endif; ?>
