<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Categories'), '', ui_btn($L->g('Add a new category'), array('href' => HTML_PATH_ADMIN_ROOT . 'new-category', 'icon' => 'plus', 'size' => 'sm')));
?>
<div class="ui-card overflow-hidden">
	<?php if (empty($categories->keys())): ?>
	<div class="p-10 text-center text-sm text-muted-foreground"><?php $L->p('No categories') ?></div>
	<?php else: ?>
	<div class="overflow-x-auto">
		<table class="w-full text-sm">
			<thead>
				<tr class="border-b text-xs text-muted-foreground">
					<th class="px-5 py-3 text-start font-medium"><?php $L->p('Name') ?></th>
					<th class="px-4 py-3 text-center font-medium"><?php $L->p('Pages') ?></th>
					<th class="px-4 py-3 text-start font-medium"><?php $L->p('URL') ?></th>
				</tr>
			</thead>
			<tbody class="divide-y">
				<?php foreach ($categories->keys() as $key): $category = new Category($key); $count = isset($categories->db[$key]['list']) ? count($categories->db[$key]['list']) : 0; ?>
				<tr>
					<td class="px-5 py-3"><a class="font-medium hover:underline" href="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-category/' . ui_e($key) ?>"><?php echo ui_e(Sanitize::htmlDecode($category->name())) ?></a></td>
					<td class="px-4 py-3 text-center"><?php echo ui_badge($count, 'muted') ?></td>
					<td class="px-4 py-3"><a class="text-muted-foreground hover:text-foreground" target="_blank" href="<?php echo $category->permalink() ?>"><?php echo ui_e($url->filters('category', false) . $key) ?> <span class="fa fa-external-link text-[10px]"></span></a></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>
</div>
