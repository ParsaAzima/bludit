<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Revisions'), $L->g('Every save of a page stores a revision you can restore.'));
?>
<form method="get" action="<?php echo HTML_PATH_ADMIN_ROOT . 'revisions' ?>" class="ui-card mb-5 flex flex-wrap items-end gap-4 p-5">
	<div class="min-w-56 flex-1">
		<?php echo ui_select(array(
			'name' => 'page',
			'label' => $L->g('Page'),
			'options' => array_map(function ($p) { return empty($p['title']) ? $p['page_key'] : $p['title']; }, $allPages),
			'selected' => $selectedPage,
			'emptyOption' => '- ' . $L->g('All pages') . ' -'
		)); ?>
	</div>
	<?php echo ui_btn($L->g('Filter'), array('type' => 'submit', 'variant' => 'outline', 'icon' => 'filter')) ?>
</form>

<div class="ui-card overflow-hidden">
	<?php if (empty($list)): ?>
	<div class="p-10 text-center text-sm text-muted-foreground"><?php $L->p('No revisions yet.') ?></div>
	<?php else: ?>
	<div class="overflow-x-auto">
		<table class="w-full text-sm">
			<thead>
				<tr class="border-b text-xs text-muted-foreground">
					<th class="px-5 py-3 text-start font-medium"><?php $L->p('Date') ?></th>
					<th class="px-4 py-3 text-start font-medium"><?php $L->p('Title') ?></th>
					<th class="px-4 py-3 text-start font-medium"><?php $L->p('Username') ?></th>
					<th class="px-4 py-3 text-end font-medium"><?php $L->p('Actions') ?></th>
				</tr>
			</thead>
			<tbody class="divide-y">
				<?php foreach ($list as $revision):
					$pageKey = $revision['page_key'];
					$pageTitle = isset($allPages[$pageKey]['title']) && $allPages[$pageKey]['title'] !== '' ? $allPages[$pageKey]['title'] : $pageKey;
				?>
				<tr>
					<td class="whitespace-nowrap px-5 py-3 text-muted-foreground"><?php echo ui_e(date('Y-m-d H:i', (int) $revision['created_at'])) ?></td>
					<td class="px-4 py-3">
						<p class="font-medium"><?php echo ui_e(Sanitize::htmlDecode($revision['title'] !== '' ? $revision['title'] : $pageTitle)) ?></p>
						<a class="text-xs text-muted-foreground hover:text-foreground" href="<?php echo HTML_PATH_ADMIN_ROOT . 'revisions?page=' . urlencode($pageKey) ?>"><?php echo ui_e($pageKey) ?></a>
					</td>
					<td class="px-4 py-3 text-muted-foreground"><?php echo ui_e($revision['username']) ?></td>
					<td class="px-4 py-3 text-end">
						<form method="post" class="inline" action="<?php echo HTML_PATH_ADMIN_ROOT . 'revisions?page=' . urlencode($pageKey) ?>" onsubmit="return confirm(<?php echo ui_e(json_encode($L->g('Restore this revision? The current content will be replaced.'))) ?>)">
							<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
							<input type="hidden" name="action" value="restore">
							<input type="hidden" name="id" value="<?php echo ui_e($revision['id']) ?>">
							<?php echo ui_btn($L->g('Restore'), array('type' => 'submit', 'variant' => 'outline', 'size' => 'sm', 'icon' => 'undo')) ?>
						</form>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>
</div>
