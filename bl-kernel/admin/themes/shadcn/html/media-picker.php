<?php defined('BLUDIT') or die('Bludit CMS.');
// Shared media picker modal for the page editor.
// Expects: $editorUuid (string) or global constant PAGE_IMAGES_KEY.
$pickerFiles = array();
$pickerUuid = defined('PAGE_IMAGES_KEY') ? PAGE_IMAGES_KEY : '';
try {
	$__media = app('media');
	// Show images of the current page first, then the library
	$picker = $__media->listFiles(1, 200, '');
	$pickerFiles = $picker['files'];
} catch (Throwable $e) {
	$pickerFiles = array();
}
if ($pickerUuid !== '') {
	$pageDir = PATH_UPLOADS_PAGES . $pickerUuid . DS;
	if (is_dir($pageDir)) {
		foreach (scandir($pageDir) as $file) {
			if ($file === '.' || $file === '..' || !is_file($pageDir . $file)) { continue; }
			$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
			if (!in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'avif'))) { continue; }
			$key = $pickerUuid . '/' . $file;
			$found = false;
			foreach ($pickerFiles as $f) { if ($f['key'] === $key) { $found = true; break; } }
			if (!$found) {
				$pickerFiles[] = array('key' => $key, 'url' => DOMAIN_UPLOADS_PAGES . $key, 'filename' => $file, 'alt' => '', 'bytes' => filesize($pageDir . $file));
			}
		}
	}
}
foreach ($pickerFiles as $i => $f) {
	if (!isset($f['url'])) {
		$pickerFiles[$i]['url'] = (strpos($f['key'], '/') !== false) ? DOMAIN_UPLOADS_PAGES . $f['key'] : DOMAIN_UPLOADS . $f['key'];
	}
}
?>
<div id="mediaPickerModal" class="ui-modal" role="dialog" aria-modal="true">
	<div class="ui-modal-backdrop" data-bs-dismiss="modal"></div>
	<div class="ui-modal-panel !max-w-4xl">
		<div class="mb-4 flex items-center justify-between">
			<div>
				<h3 class="text-lg font-semibold"><?php $L->p('Media library') ?></h3>
				<p class="text-sm text-muted-foreground"><?php $L->p('Choose an image') ?></p>
			</div>
			<button type="button" class="ui-btn ui-btn-ghost size-8" data-bs-dismiss="modal"><span class="fa fa-times"></span></button>
		</div>
		<?php if (empty($pickerFiles)): ?>
		<div class="rounded-lg border border-dashed p-10 text-center text-sm text-muted-foreground"><?php $L->p('No images') ?></div>
		<?php else: ?>
		<div class="grid max-h-[65vh] grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3 md:grid-cols-4">
			<?php foreach ($pickerFiles as $file): ?>
			<button type="button" class="group overflow-hidden rounded-lg border bg-muted/30 p-2 text-start transition-colors hover:border-ring" data-media-pick data-url="<?php echo ui_e($file['url']) ?>" data-alt="<?php echo ui_e(isset($file['alt']) ? $file['alt'] : '') ?>" data-key="<?php echo ui_e($file['key']) ?>">
				<img src="<?php echo ui_e($file['url']) ?>" alt="" loading="lazy" class="mb-2 h-28 w-full rounded-md object-cover">
				<span class="block truncate text-xs text-muted-foreground"><?php echo ui_e($file['filename']) ?></span>
			</button>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<p class="mt-3 text-xs text-muted-foreground">
			<a class="font-medium text-primary hover:underline" href="<?php echo HTML_PATH_ADMIN_ROOT . 'media' ?>" target="_blank"><?php $L->p('Media library') ?> →</a>
		</p>
	</div>
</div>
