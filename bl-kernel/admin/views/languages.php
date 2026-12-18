<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Languages'), $L->g('Manage site languages, interface strings and page translations.'));
$csrf = $security->getTokenCSRF();
$defaultLang = $default;
$langParam = $selectedLang;
$queryBase = HTML_PATH_ADMIN_ROOT . 'languages?lang=' . urlencode($langParam) . ($search !== '' ? '&q=' . urlencode($search) : '');
?>
<div class="space-y-6">
	<div class="ui-card overflow-hidden">
		<div class="flex flex-wrap items-center justify-between gap-3 border-b px-5 py-4">
			<h2 class="text-base font-semibold"><?php $L->p('Languages') ?></h2>
			<div class="flex flex-wrap items-center gap-2">
				<form method="post" class="flex flex-wrap items-center gap-2">
					<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($csrf) ?>">
					<input type="hidden" name="action" value="import">
					<select name="code" class="ui-input h-8 w-36 text-xs">
						<?php foreach ($availableCodes as $code): ?><option value="<?php echo ui_e($code) ?>"><?php echo ui_e($code) ?></option><?php endforeach; ?>
					</select>
					<button type="submit" class="ui-btn ui-btn-outline h-8 px-3 text-xs"><span class="fa fa-download"></span><span><?php $L->p('Import') ?></span></button>
				</form>
				<form method="post">
					<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($csrf) ?>">
					<input type="hidden" name="action" value="import_all">
					<button type="submit" class="ui-btn ui-btn-outline h-8 px-3 text-xs"><span class="fa fa-download"></span><span><?php $L->p('Import all') ?></span></button>
				</form>
			</div>
		</div>
		<?php if (empty($langList)): ?>
		<div class="p-10 text-center text-sm text-muted-foreground"><?php $L->p('No languages yet. Import one from the language files.') ?></div>
		<?php else: ?>
		<div class="overflow-x-auto">
			<table class="w-full text-sm">
				<thead>
					<tr class="border-b text-xs text-muted-foreground">
						<th class="px-5 py-3 text-start font-medium">Code</th>
						<th class="px-4 py-3 text-start font-medium"><?php $L->p('Name') ?></th>
						<th class="px-4 py-3 text-start font-medium">Direction</th>
						<th class="px-4 py-3 text-start font-medium">Strings</th>
						<th class="px-4 py-3 text-start font-medium">Status</th>
						<th class="px-4 py-3 text-end font-medium"><?php $L->p('Actions') ?></th>
					</tr>
				</thead>
				<tbody class="divide-y">
					<?php foreach ($langList as $code => $language): $isDefault = ((int) $language['is_default'] === 1); ?>
					<tr class="<?php echo $code === $selectedLang ? 'bg-accent/40' : '' ?>">
						<td class="px-5 py-3"><a class="font-mono text-xs font-medium text-primary hover:underline" href="<?php echo HTML_PATH_ADMIN_ROOT . 'languages?lang=' . urlencode($code) ?>"><?php echo ui_e($code) ?></a></td>
						<td class="px-4 py-3">
							<p class="font-medium"><?php echo ui_e($language['name']) ?></p>
							<p class="text-xs text-muted-foreground"><?php echo ui_e($language['native']) ?> · <?php echo ui_e($language['locale']) ?></p>
						</td>
						<td class="px-4 py-3 text-muted-foreground"><?php echo ui_e(strtoupper($language['direction'])) ?></td>
						<td class="px-4 py-3"><?php echo ui_badge($languages->translationCount($code), 'muted') ?></td>
						<td class="px-4 py-3">
							<div class="flex flex-wrap gap-1">
								<?php if ($isDefault): ?><?php echo ui_badge($L->g('Default'), 'default') ?><?php endif; ?>
								<?php echo ((int) $language['active'] === 1) ? ui_badge($L->g('Enabled'), 'success') : ui_badge($L->g('Disabled'), 'muted') ?>
							</div>
						</td>
						<td class="px-4 py-3 text-end">
							<div class="inline-flex flex-wrap items-center justify-end gap-1">
								<?php if (!$isDefault): ?>
								<form method="post" class="inline">
									<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($csrf) ?>">
									<input type="hidden" name="action" value="set_default">
									<input type="hidden" name="code" value="<?php echo ui_e($code) ?>">
									<button type="submit" class="ui-btn ui-btn-ghost h-7 px-2 text-xs"><?php $L->p('Set default') ?></button>
								</form>
								<?php endif; ?>
								<form method="post" class="inline">
									<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($csrf) ?>">
									<input type="hidden" name="action" value="toggle">
									<input type="hidden" name="code" value="<?php echo ui_e($code) ?>">
									<button type="submit" class="ui-btn ui-btn-ghost h-7 px-2 text-xs"><?php echo ((int) $language['active'] === 1) ? $L->g('Disable') : $L->g('Enable') ?></button>
								</form>
								<?php if (!$isDefault): ?>
								<form method="post" class="inline" onsubmit="return confirm(<?php echo ui_e(json_encode($L->g('Delete this language and all its translations?'))) ?>)">
									<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($csrf) ?>">
									<input type="hidden" name="action" value="delete">
									<input type="hidden" name="code" value="<?php echo ui_e($code) ?>">
									<button type="submit" class="ui-btn ui-btn-ghost h-7 px-2 text-xs text-destructive hover:bg-destructive/10"><?php $L->p('Delete') ?></button>
								</form>
								<?php endif; ?>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php endif; ?>
	</div>

	<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
		<div class="ui-card overflow-hidden">
			<div class="flex flex-wrap items-center justify-between gap-3 border-b px-5 py-4">
				<h2 class="text-base font-semibold"><?php $L->p('Translations') ?> <?php echo $selectedLang !== '' ? '(' . ui_e($selectedLang) . ')' : ''; ?></h2>
				<form method="get" action="<?php echo HTML_PATH_ADMIN_ROOT . 'languages' ?>" class="flex flex-wrap items-center gap-2">
					<input type="hidden" name="lang" value="<?php echo ui_e($selectedLang) ?>">
					<input type="search" name="q" value="<?php echo ui_e($search) ?>" class="ui-input h-8 w-48 text-xs" placeholder="<?php $L->p('Search') ?>">
					<button type="submit" class="ui-btn ui-btn-outline h-8 px-3 text-xs"><?php $L->p('Search') ?></button>
				</form>
			</div>

			<?php if ($editKey !== ''): ?>
			<form method="post" class="space-y-4 border-b bg-muted/30 p-5">
				<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($csrf) ?>">
				<input type="hidden" name="action" value="save_translation">
				<input type="hidden" name="code" value="<?php echo ui_e($selectedLang) ?>">
				<input type="hidden" name="key" value="<?php echo ui_e($editKey) ?>">
				<div>
					<p class="text-xs text-muted-foreground">Key</p>
					<p class="font-mono text-sm"><?php echo ui_e($editKey) ?></p>
				</div>
				<?php echo ui_textarea(array('name' => 'value', 'label' => $L->g('Value'), 'value' => $editValue, 'rows' => 3)); ?>
				<div class="flex flex-wrap gap-2">
					<?php echo ui_btn($L->g('Save'), array('icon' => 'check', 'size' => 'sm')) ?>
					<?php echo ui_btn($L->g('Cancel'), array('href' => $queryBase, 'variant' => 'outline', 'size' => 'sm')) ?>
				</div>
			</form>
			<?php endif; ?>

			<?php if (empty($translations)): ?>
			<div class="p-10 text-center text-sm text-muted-foreground"><?php $L->p('No translations found.') ?></div>
			<?php else: ?>
			<div class="overflow-x-auto">
				<table class="w-full text-sm">
					<thead>
						<tr class="border-b text-xs text-muted-foreground">
							<th class="w-1/3 px-5 py-3 text-start font-medium">Key</th>
							<th class="px-4 py-3 text-start font-medium"><?php $L->p('Value') ?></th>
							<th class="px-4 py-3 text-end font-medium"></th>
						</tr>
					</thead>
					<tbody class="divide-y">
						<?php foreach ($translations as $key => $value): ?>
						<tr>
							<td class="px-5 py-2.5 font-mono text-xs break-all"><?php echo ui_e($key) ?></td>
							<td class="px-4 py-2.5 text-muted-foreground"><?php echo ui_e(Text::cut((string) $value, 0, 90)); ?></td>
							<td class="px-4 py-2.5 text-end">
								<a class="ui-btn ui-btn-ghost h-7 px-2 text-xs" href="<?php echo htmlspecialchars($queryBase . '&p=' . $pageNum . '&edit=' . urlencode($key), ENT_QUOTES, 'UTF-8') ?>"><span class="fa fa-pencil"></span><?php $L->p('Edit') ?></a>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<?php if ($totalPages > 1): ?>
			<div class="flex items-center justify-between gap-3 border-t px-5 py-3 text-xs text-muted-foreground">
				<span><?php echo $totalTranslations ?> strings</span>
				<div class="flex items-center gap-2">
					<?php if ($pageNum > 1): ?><a class="ui-btn ui-btn-outline h-7 px-2 text-xs" href="<?php echo htmlspecialchars($queryBase . '&p=' . ($pageNum - 1), ENT_QUOTES, 'UTF-8') ?>"><?php $L->p('Previous') ?></a><?php endif; ?>
					<span><?php echo $pageNum . ' / ' . $totalPages ?></span>
					<?php if ($pageNum < $totalPages): ?><a class="ui-btn ui-btn-outline h-7 px-2 text-xs" href="<?php echo htmlspecialchars($queryBase . '&p=' . ($pageNum + 1), ENT_QUOTES, 'UTF-8') ?>"><?php $L->p('Next') ?></a><?php endif; ?>
				</div>
			</div>
			<?php endif; ?>
			<?php endif; ?>
		</div>

		<div class="space-y-6">
			<form method="post" class="ui-card space-y-4 p-5">
				<h2 class="text-base font-semibold"><?php $L->p('Add a language') ?></h2>
				<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($csrf) ?>">
				<input type="hidden" name="action" value="add">
				<?php
				echo ui_input(array('name' => 'code', 'label' => 'Code', 'placeholder' => 'e.g. fa', 'required' => true));
				echo ui_input(array('name' => 'name', 'label' => $L->g('Name'), 'placeholder' => 'Persian'));
				echo ui_input(array('name' => 'native', 'label' => 'Native', 'placeholder' => 'فارسی'));
				echo ui_input(array('name' => 'locale', 'label' => 'Locale', 'placeholder' => 'fa_IR'));
				echo ui_select(array('name' => 'direction', 'label' => 'Direction', 'options' => array('ltr' => 'LTR', 'rtl' => 'RTL'), 'selected' => 'ltr'));
				echo ui_btn($L->g('Add'), array('icon' => 'plus', 'size' => 'sm'));
				?>
			</form>

			<div class="ui-card p-5">
				<h2 class="mb-4 text-base font-semibold"><?php $L->p('Page translations') ?></h2>
				<form method="get" action="<?php echo HTML_PATH_ADMIN_ROOT . 'languages' ?>" class="space-y-4">
					<?php
					echo ui_select(array(
						'name' => 'page',
						'label' => $L->g('Page'),
						'options' => array_map(function ($p) { return empty($p['title']) ? $p['page_key'] : $p['title']; }, $allPages),
						'selected' => $pageKey,
						'emptyOption' => '- ' . $L->g('Choose a page') . ' -'
					));
					echo ui_select(array(
						'name' => 'lang',
						'label' => $L->g('Language'),
						'options' => array_map(function ($l) { return $l['name']; }, $langList),
						'selected' => $selectedLang
					));
					echo ui_btn($L->g('Load'), array('type' => 'submit', 'variant' => 'outline', 'size' => 'sm'));
					?>
				</form>
				<?php if ($pageKey !== '' && $selectedLang !== '' && $allPages !== array() && isset($allPages[$pageKey])): ?>
				<form method="post" class="mt-5 space-y-4 border-t pt-5">
					<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($csrf) ?>">
					<input type="hidden" name="action" value="save_page_translation">
					<input type="hidden" name="pageKey" value="<?php echo ui_e($pageKey) ?>">
					<input type="hidden" name="code" value="<?php echo ui_e($selectedLang) ?>">
					<?php
					echo ui_input(array('name' => 'title', 'label' => $L->g('Title'), 'value' => $pageTranslation ? $pageTranslation['title'] : ''));
					echo ui_textarea(array('name' => 'description', 'label' => $L->g('Meta description'), 'value' => $pageTranslation ? $pageTranslation['description'] : '', 'rows' => 2));
					echo ui_textarea(array('name' => 'content', 'label' => $L->g('Content'), 'value' => $pageTranslation ? $pageTranslation['content'] : '', 'rows' => 6));
					echo ui_btn($L->g('Save'), array('icon' => 'check', 'size' => 'sm'));
					?>
				</form>
				<?php elseif ($pageKey !== '' && !isset($allPages[$pageKey])): ?>
				<p class="mt-4 text-sm text-destructive"><?php $L->p('Page not found') ?></p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
