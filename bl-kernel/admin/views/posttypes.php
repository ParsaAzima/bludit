<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Post types'), $L->g('Group content in different post types such as posts, pages or custom types.'));
$editData = is_array($edit) ? $edit : null;
$taxonomiesValue = $editData && !empty($editData['taxonomies']) ? implode(',', $editData['taxonomies']) : '';
?>
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
	<div class="space-y-6">
		<div class="ui-card overflow-hidden">
			<div class="overflow-x-auto">
				<table class="w-full text-sm">
					<thead>
						<tr class="border-b text-xs text-muted-foreground">
							<th class="px-5 py-3 text-start font-medium"><?php $L->p('Key') ?></th>
							<th class="px-4 py-3 text-start font-medium"><?php $L->p('Name') ?></th>
							<th class="px-4 py-3 text-start font-medium"><?php $L->p('Template') ?></th>
							<th class="px-4 py-3 text-start font-medium"><?php $L->p('Pages') ?></th>
							<th class="px-4 py-3 text-end font-medium"><?php $L->p('Actions') ?></th>
						</tr>
					</thead>
					<tbody class="divide-y">
						<?php foreach ($types as $key => $type):
							$isBuiltin = in_array($key, array('post', 'page'), true);
						?>
						<tr>
							<td class="px-5 py-3 font-mono text-xs"><?php echo ui_e($key) ?></td>
							<td class="px-4 py-3">
								<p class="font-medium"><?php echo ui_e($type['name']) ?></p>
								<?php if (!empty($type['description'])): ?><p class="text-xs text-muted-foreground"><?php echo ui_e($type['description']) ?></p><?php endif; ?>
							</td>
							<td class="px-4 py-3 text-muted-foreground"><?php echo ui_e($type['template'] ?: '—') ?></td>
							<td class="px-4 py-3"><a class="font-medium text-primary hover:underline" href="<?php echo HTML_PATH_ADMIN_ROOT . 'posttypes?type=' . urlencode($key) ?>"><?php echo isset($counts[$key]) ? (int) $counts[$key] : 0 ?></a></td>
							<td class="px-4 py-3 text-end">
								<div class="inline-flex items-center gap-1">
									<a class="ui-btn ui-btn-ghost h-8 px-2 text-xs" href="<?php echo HTML_PATH_ADMIN_ROOT . 'posttypes?edit=' . urlencode($key) ?>"><span class="fa fa-pencil"></span><?php $L->p('Edit') ?></a>
									<?php if (!$isBuiltin && empty($counts[$key])): ?>
									<form method="post" class="inline" onsubmit="return confirm(<?php echo ui_e(json_encode($L->g('Delete this post type?'))) ?>)">
										<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
										<input type="hidden" name="action" value="delete">
										<input type="hidden" name="key" value="<?php echo ui_e($key) ?>">
										<button type="submit" class="ui-btn ui-btn-ghost h-8 px-2 text-xs text-destructive hover:bg-destructive/10"><span class="fa fa-trash"></span></button>
									</form>
									<?php endif; ?>
								</div>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<?php if ($selectedType !== ''): ?>
		<div class="ui-card p-6">
			<div class="mb-4 flex items-center justify-between gap-3">
				<h2 class="text-base font-semibold"><?php echo ui_e($L->g('Pages')) ?>: <span class="font-mono text-sm"><?php echo ui_e($selectedType) ?></span></h2>
				<a class="text-sm text-muted-foreground hover:text-foreground" href="<?php echo HTML_PATH_ADMIN_ROOT . 'posttypes' ?>"><?php $L->p('Close') ?></a>
			</div>
			<?php if (empty($typePages)): ?>
			<p class="text-sm text-muted-foreground"><?php $L->p('There are no pages at this moment.') ?></p>
			<?php else: ?>
			<div class="divide-y">
				<?php foreach ($typePages as $pageKey => $pageRow): ?>
				<div class="flex items-center justify-between gap-3 py-3 text-sm">
					<a class="min-w-0 truncate font-medium hover:underline" href="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-content/' . urlencode($pageKey) ?>"><?php echo ui_e(empty($pageRow['title']) ? $pageKey : $pageRow['title']) ?></a>
					<?php echo ui_status_badge(isset($pageRow['type']) ? $pageRow['type'] : 'draft', $L->g(ucfirst(isset($pageRow['type']) ? $pageRow['type'] : 'draft'))) ?>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>

	<div>
		<form method="post" class="ui-card space-y-5 p-6">
			<h2 class="text-base font-semibold"><?php echo $editData ? $L->g('Edit post type') : $L->g('New post type'); ?></h2>
			<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
			<input type="hidden" name="action" value="save">
			<?php
			echo ui_input(array('name' => 'key', 'label' => $L->g('Key'), 'value' => $editData ? $editData['type_key'] : '', 'readonly' => $editData ? true : false, 'placeholder' => 'e.g. product', 'required' => true));
			echo ui_input(array('name' => 'name', 'label' => $L->g('Name'), 'value' => $editData ? $editData['name'] : '', 'placeholder' => 'e.g. Product', 'required' => true));
			echo ui_textarea(array('name' => 'description', 'label' => $L->g('Description'), 'value' => $editData ? $editData['description'] : '', 'rows' => 2));
			echo ui_input(array('name' => 'template', 'label' => $L->g('Template'), 'value' => $editData ? $editData['template'] : '', 'placeholder' => 'e.g. product.php'));
			echo ui_input(array('name' => 'icon', 'label' => $L->g('Icon'), 'value' => $editData ? $editData['icon'] : '', 'placeholder' => 'fa-cube'));
			echo ui_input(array('name' => 'taxonomies', 'label' => 'Taxonomies', 'value' => $taxonomiesValue, 'placeholder' => 'category, tag', 'tip' => 'Comma separated list.'));
			echo ui_btn($editData ? $L->g('Update') : $L->g('Create'), array('icon' => 'check'));
			if ($editData) {
				echo ' ' . ui_btn($L->g('Cancel'), array('href' => HTML_PATH_ADMIN_ROOT . 'posttypes', 'variant' => 'outline'));
			}
			?>
		</form>
	</div>
</div>
