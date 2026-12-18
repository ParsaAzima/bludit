<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Themes'));
?>
<div class="ui-card overflow-hidden">
	<div class="overflow-x-auto">
		<table class="w-full text-sm">
			<thead>
				<tr class="border-b text-xs text-muted-foreground">
					<th class="px-5 py-3 text-start font-medium"><?php $L->p('Name') ?></th>
					<th class="hidden px-4 py-3 text-start font-medium md:table-cell"><?php $L->p('Description') ?></th>
					<th class="px-4 py-3 text-start font-medium"><?php $L->p('Version') ?></th>
					<th class="hidden px-4 py-3 text-start font-medium lg:table-cell"><?php $L->p('Author') ?></th>
				</tr>
			</thead>
			<tbody class="divide-y">
				<?php foreach ($themes as $theme): $active = ($theme['dirname'] == $site->theme()); ?>
				<tr class="<?php echo $active ? 'bg-accent/40' : '' ?>">
					<td class="px-5 py-3">
						<div class="flex flex-wrap items-center gap-2">
							<span class="font-medium"><?php echo ui_e($theme['name']) ?></span>
							<?php if ($active): ?><?php echo ui_badge($L->g('Active'), 'success') ?><?php endif; ?>
						</div>
						<div class="mt-1 flex flex-wrap items-center gap-2 text-xs">
							<?php if ($theme['locked']): ?>
							<a class="text-muted-foreground hover:text-foreground" target="_blank" href="https://pro.bludit.com"><span class="fa fa-lock"></span> <?php $L->g('Requires Bludit PRO') ?></a>
							<?php elseif (!$active): ?>
							<form method="post" class="inline" action="<?php echo HTML_PATH_ADMIN_ROOT . 'install-theme/' . ui_e($theme['dirname']) ?>">
								<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
								<button type="submit" class="text-primary hover:underline"><?php $L->g('Activate') ?></button>
							</form>
							<?php elseif (isset($theme['plugin'])): ?>
							<a class="text-primary hover:underline" href="<?php echo HTML_PATH_ADMIN_ROOT . 'configure-plugin/' . ui_e($theme['plugin']) ?>"><?php $L->p('Settings') ?></a>
							<?php endif; ?>
						</div>
					</td>
					<td class="hidden px-4 py-3 text-muted-foreground md:table-cell"><?php echo ui_e($theme['description']) ?></td>
					<td class="px-4 py-3 text-muted-foreground"><?php echo ui_e($theme['version']) ?></td>
					<td class="hidden px-4 py-3 lg:table-cell"><a class="text-muted-foreground hover:text-foreground" target="_blank" href="<?php echo ui_e($theme['website']) ?>"><?php echo ui_e($theme['author']) ?></a></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
