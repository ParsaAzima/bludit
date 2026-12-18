<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Users'), '', ui_btn($L->g('add-a-new-user'), array('href' => HTML_PATH_ADMIN_ROOT . 'new-user', 'icon' => 'plus', 'size' => 'sm')));
$roles = array('admin' => $L->g('Administrator'), 'editor' => $L->g('Editor'), 'author' => $L->g('Author'));
?>
<div class="ui-card overflow-hidden">
	<div class="overflow-x-auto">
		<table class="w-full text-sm">
			<thead>
				<tr class="border-b text-xs text-muted-foreground">
					<th class="px-5 py-3 text-start font-medium"><?php $L->p('Username') ?></th>
					<th class="hidden px-4 py-3 text-start font-medium md:table-cell"><?php $L->p('Email') ?></th>
					<th class="px-4 py-3 text-start font-medium"><?php $L->p('Role') ?></th>
					<th class="px-4 py-3 text-start font-medium"><?php $L->p('Status') ?></th>
					<th class="hidden px-4 py-3 text-start font-medium lg:table-cell"><?php $L->p('Registered') ?></th>
				</tr>
			</thead>
			<tbody class="divide-y">
				<?php foreach ($users->keys() as $username):
					try { $userRow = new User($username); } catch (Exception $e) { continue; }
					$picture = $userRow->profilePicture() ? $userRow->profilePicture() : HTML_PATH_CORE_IMG . 'default.svg';
					$roleName = isset($roles[$userRow->role()]) ? $roles[$userRow->role()] : $L->g('Reader');
				?>
				<tr>
					<td class="px-5 py-3">
						<div class="flex items-center gap-3">
							<img src="<?php echo ui_e($picture) ?>" alt="" class="size-9 rounded-full border object-cover">
							<div class="min-w-0">
								<a class="font-medium hover:underline" href="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-user/' . ui_e($username) ?>"><?php echo ui_e($username) ?></a>
								<?php if ($userRow->nickname() && $userRow->nickname() !== $username): ?><p class="text-xs text-muted-foreground"><?php echo ui_e($userRow->nickname()) ?></p><?php endif; ?>
							</div>
						</div>
					</td>
					<td class="hidden px-4 py-3 text-muted-foreground md:table-cell"><?php echo ui_e($userRow->email()) ?></td>
					<td class="px-4 py-3"><?php echo ui_badge(ui_e($roleName), $userRow->role() === 'admin' ? 'default' : 'secondary') ?></td>
					<td class="px-4 py-3"><?php echo $userRow->enabled() ? ui_badge($L->g('Enabled'), 'success') : ui_badge($L->g('Disabled'), 'muted') ?></td>
					<td class="hidden px-4 py-3 text-muted-foreground lg:table-cell"><?php echo ui_e(Date::format($userRow->registered(), DB_DATE_FORMAT, ADMIN_PANEL_DATE_FORMAT)) ?></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>
