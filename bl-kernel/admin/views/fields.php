<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Custom fields'), $L->g('Define extra fields for pages and fill their values per page.'));
?>
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
	<div class="space-y-6">
		<div class="ui-card overflow-hidden">
			<?php if (empty($definitions)): ?>
			<div class="p-10 text-center text-sm text-muted-foreground"><?php $L->p('No custom fields defined yet.') ?></div>
			<?php else: ?>
			<div class="overflow-x-auto">
				<table class="w-full text-sm">
					<thead>
						<tr class="border-b text-xs text-muted-foreground">
							<th class="px-5 py-3 text-start font-medium"><?php $L->p('Name') ?></th>
							<th class="px-4 py-3 text-start font-medium"><?php $L->p('Type') ?></th>
							<th class="px-4 py-3 text-start font-medium"><?php $L->p('Label') ?></th>
							<th class="px-4 py-3 text-start font-medium"><?php $L->p('Required') ?></th>
							<th class="px-4 py-3 text-end font-medium"><?php $L->p('Actions') ?></th>
						</tr>
					</thead>
					<tbody class="divide-y">
						<?php foreach ($definitions as $name => $def): ?>
						<tr>
							<td class="px-5 py-3 font-mono text-xs"><?php echo ui_e($name) ?></td>
							<td class="px-4 py-3"><?php echo ui_badge(ui_e($def['type']), 'secondary') ?></td>
							<td class="px-4 py-3"><?php echo ui_e($def['label']) ?></td>
							<td class="px-4 py-3"><?php echo $def['required'] ? ui_badge($L->g('Yes'), 'warning') : ui_badge($L->g('No'), 'muted') ?></td>
							<td class="px-4 py-3 text-end">
								<form method="post" class="inline" onsubmit="return confirm(<?php echo ui_e(json_encode($L->g('Delete this filed? Values stored on pages stay in the database.'))) ?>)">
									<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
									<input type="hidden" name="action" value="delete_definition">
									<input type="hidden" name="name" value="<?php echo ui_e($name) ?>">
									<button type="submit" class="ui-btn ui-btn-ghost h-8 px-2 text-xs text-destructive hover:bg-destructive/10"><span class="fa fa-trash"></span><?php $L->p('Delete') ?></button>
								</form>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php endif; ?>
		</div>

		<div class="ui-card p-6">
			<h2 class="mb-4 text-base font-semibold"><?php $L->p('Page values') ?></h2>
			<form method="get" action="<?php echo HTML_PATH_ADMIN_ROOT . 'fields' ?>" class="flex flex-wrap items-end gap-3">
				<div class="min-w-56 flex-1">
					<?php echo ui_select(array(
						'name' => 'page',
						'label' => $L->g('Page'),
						'options' => array_map(function ($p) { return empty($p['title']) ? $p['page_key'] : $p['title']; }, $allPages),
						'selected' => $pageKey,
						'emptyOption' => '- ' . $L->g('Choose a page') . ' -'
					)); ?>
				</div>
				<?php echo ui_btn($L->g('Load'), array('type' => 'submit', 'variant' => 'outline')) ?>
			</form>

			<?php if ($pageKey !== '' && is_array($pageValues)): ?>
			<form method="post" class="mt-6 space-y-5 border-t pt-6">
				<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
				<input type="hidden" name="action" value="save_values">
				<input type="hidden" name="pageKey" value="<?php echo ui_e($pageKey) ?>">
				<?php if (empty($definitions)): ?>
				<p class="text-sm text-muted-foreground"><?php $L->p('Define at least one field first.') ?></p>
				<?php else: foreach ($definitions as $name => $def):
					$value = array_key_exists($name, $pageValues) ? $pageValues[$name] : $def['default'];
					if ($def['type'] === 'checkbox') {
						echo ui_hidden('custom[' . $name . ']', '0');
						echo ui_checkbox(array('name' => 'custom[' . $name . ']', 'label' => ui_e($def['label']), 'checked' => !empty($value)));
					} elseif ($def['type'] === 'textarea' || $def['type'] === 'html') {
						echo ui_textarea(array('name' => 'custom[' . $name . ']', 'label' => ui_e($def['label']), 'value' => $value, 'rows' => 4));
					} elseif ($def['type'] === 'select') {
						$opts = array();
						foreach ($def['options'] as $opt) { $opts[$opt] = $opt; }
						echo ui_select(array('name' => 'custom[' . $name . ']', 'label' => ui_e($def['label']), 'options' => $opts, 'selected' => $value));
					} else {
						echo ui_input(array('name' => 'custom[' . $name . ']', 'type' => in_array($def['type'], array('number', 'date', 'url', 'email', 'color')) ? $def['type'] : 'text', 'label' => ui_e($def['label']), 'value' => $value));
					}
				endforeach; ?>
				<div><?php echo ui_btn($L->g('Save'), array('icon' => 'check')) ?></div>
				<?php endif; ?>
			</form>
			<?php elseif ($pageKey !== ''): ?>
			<p class="mt-4 text-sm text-destructive"><?php $L->p('Page not found') ?></p>
			<?php endif; ?>
		</div>
	</div>

	<div>
		<form method="post" class="ui-card space-y-5 p-6">
			<h2 class="text-base font-semibold"><?php $L->p('Define a field') ?></h2>
			<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
			<input type="hidden" name="action" value="save_definition">
			<?php
			echo ui_input(array('name' => 'name', 'label' => $L->g('Name'), 'placeholder' => 'e.g. subtitle', 'tip' => 'Letters, numbers, - and _ only.', 'required' => true));
			echo ui_select(array('name' => 'type', 'label' => $L->g('Type'), 'options' => array_combine($fields->types(), $fields->types()), 'selected' => 'text'));
			echo ui_input(array('name' => 'label', 'label' => $L->g('Label'), 'placeholder' => 'e.g. Subtitle'));
			echo ui_input(array('name' => 'default', 'label' => $L->g('Default value')));
			echo ui_input(array('name' => 'options', 'label' => 'Options', 'placeholder' => 'a, b, c', 'tip' => 'Comma separated list, only for select.'));
			echo ui_checkbox(array('name' => 'required', 'label' => $L->g('Required')));
			echo ui_btn($L->g('Save field'), array('icon' => 'plus'));
			?>
		</form>
	</div>
</div>
