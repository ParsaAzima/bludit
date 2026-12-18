<?php defined('BLUDIT') or die('Bludit CMS.');

$tabs = array(
	'pages' => array('label' => $L->g('Pages'), 'list' => array_merge($sticky, $published), 'count' => count($sticky) + count($published)),
	'static' => array('label' => $L->g('Static'), 'list' => $static, 'count' => count($static)),
	'scheduled' => array('label' => $L->g('Scheduled'), 'list' => $scheduled, 'count' => count($scheduled)),
	'draft' => array('label' => $L->g('Draft'), 'list' => $drafts, 'count' => count($drafts)),
	'autosave' => array('label' => $L->g('Autosave'), 'list' => $autosave, 'count' => count($autosave))
);
$initialTab = 'pages';
if (empty($sticky) && empty($published)) {
	foreach (array('static', 'scheduled', 'draft', 'autosave') as $candidate) {
		if (!empty($tabs[$candidate]['list'])) { $initialTab = $candidate; break; }
	}
}
$moves = array(
	'published' => array('sticky', 'static', 'draft'),
	'sticky' => array('published', 'static', 'draft'),
	'draft' => array('published', 'static'),
	'static' => array('published', 'draft')
);
$moveLabels = array(
	'published' => $L->g('Move to Page'),
	'sticky' => $L->g('Sticky'),
	'static' => $L->g('Move to Static'),
	'draft' => $L->g('Move to Draft')
);
$deleteConfirm = $L->g('Are you sure you want to delete this page');
echo ui_page_header($L->g('Content'), '', ui_btn($L->g('New content'), array('href' => HTML_PATH_ADMIN_ROOT . 'new-content', 'icon' => 'plus')));
?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
	<div class="inline-flex flex-wrap rounded-lg bg-muted p-1" data-tab-group="content">
		<?php foreach ($tabs as $key => $tab): if ($key === 'autosave' && $tab['count'] === 0) { continue; } ?>
		<button type="button" data-tab="<?php echo $key ?>" class="ui-tab-trigger inline-flex items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground transition-colors <?php echo $key === $initialTab ? 'active' : '' ?>">
			<?php echo ui_e($tab['label']) ?>
			<span class="rounded-full bg-background px-1.5 text-[11px] text-muted-foreground"><?php echo (int) $tab['count'] ?></span>
		</button>
		<?php endforeach; ?>
	</div>
	<div class="relative w-full max-w-xs" data-filter-group>
		<span class="fa fa-search pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-xs text-muted-foreground"></span>
		<input type="search" data-filter-input class="ui-input ps-8" placeholder="<?php $L->p('Search content') ?>">
	</div>
</div>

<?php foreach ($tabs as $tabKey => $tab): if ($tabKey === 'autosave' && $tab['count'] === 0) { continue; } ?>
<div class="ui-card<?php echo $tabKey === $initialTab ? ' active' : '' ?>" data-tab-panel-group="content" data-tab-panel="<?php echo $tabKey ?>">
	<?php if (empty($tab['list'])): ?>
	<div class="p-10 text-center text-sm text-muted-foreground"><?php $L->p('There are no pages at this moment.') ?></div>
	<?php else: ?>
	<div class="overflow-x-auto">
		<table class="w-full text-sm">
			<thead>
				<tr class="border-b text-xs text-muted-foreground">
					<th class="px-5 py-3 text-start font-medium"><?php $L->p('Title') ?></th>
					<th class="hidden px-4 py-3 text-start font-medium md:table-cell"><?php $L->p('Category') ?></th>
					<th class="hidden px-4 py-3 text-start font-medium lg:table-cell"><?php $L->p('Date') ?></th>
					<th class="w-12 px-4 py-3 text-end font-medium"><?php $L->p('Actions') ?></th>
				</tr>
			</thead>
			<tbody class="divide-y">
				<?php foreach ($tab['list'] as $pageKey):
					try { $page = new Page($pageKey); } catch (Exception $e) { continue; }
					$pageType = $page->type();
					$title = $page->title() ? $page->title() : $L->g('Empty title');
					$isPublic = in_array($pageType, array('published', 'sticky', 'static'));
				?>
				<tr data-filter-item>
					<td class="px-5 py-3">
						<div class="flex items-start gap-3">
							<?php if ($page->coverImage()): ?>
							<img src="<?php echo ui_e($page->coverImage()) ?>" alt="" class="hidden size-10 rounded-md border object-cover sm:block">
							<?php endif; ?>
							<div class="min-w-0">
								<div class="flex flex-wrap items-center gap-2">
									<a class="font-medium hover:underline" href="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-content/' . ui_e($pageKey) ?>"><?php echo ui_e(Sanitize::htmlDecode($title)) ?></a>
									<?php if ($pageType === 'sticky'): ?><?php echo ui_status_badge('sticky', $L->g('Sticky')) ?><?php endif; ?>
									<?php if ($pageType === 'scheduled'): ?><?php echo ui_status_badge('scheduled', $L->g('Scheduled')) ?><?php endif; ?>
								</div>
								<div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
									<span><?php echo ui_e($pageKey) ?></span>
									<span>·</span>
									<span><?php echo ui_e(isset($pages->db[$pageKey]['username']) ? $pages->db[$pageKey]['username'] : '') ?></span>
								</div>
							</div>
						</div>
					</td>
					<td class="hidden px-4 py-3 text-muted-foreground md:table-cell"><?php echo $page->category() ? ui_e($page->category()) : '—' ?></td>
					<td class="hidden px-4 py-3 text-muted-foreground lg:table-cell"><?php echo $pageType === 'scheduled' ? ui_e($page->date(SCHEDULED_DATE_FORMAT)) : ui_e($page->date(MANAGE_CONTENT_DATE_FORMAT)) ?></td>
					<td class="px-4 py-3 text-end">
						<div class="relative inline-block text-start">
							<button type="button" class="ui-btn ui-btn-ghost size-8" data-menu-toggle="pageMenu_<?php echo ui_e(md5($pageKey)) ?>"><span class="fa fa-ellipsis-v"></span></button>
							<div id="pageMenu_<?php echo ui_e(md5($pageKey)) ?>" class="ui-menu end-0 mt-1 w-44 text-sm">
								<a class="flex items-center gap-2 rounded-sm px-2 py-1.5 hover:bg-accent" href="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-content/' . ui_e($pageKey) ?>"><span class="fa fa-pencil w-4 text-muted-foreground"></span><?php $L->p('Edit') ?></a>
								<?php if ($isPublic): ?>
								<a class="flex items-center gap-2 rounded-sm px-2 py-1.5 hover:bg-accent" target="_blank" href="<?php echo $page->permalink() ?>"><span class="fa fa-external-link w-4 text-muted-foreground"></span><?php $L->p('View') ?></a>
								<?php endif; ?>
								<?php if (isset($moves[$pageType])): ?>
								<div class="my-1 border-t"></div>
								<?php foreach ($moves[$pageType] as $target): if (!isset($moveLabels[$target])) { continue; } ?>
								<button type="button" class="changeType flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-start hover:bg-accent" data-key="<?php echo ui_e($pageKey) ?>" data-type="<?php echo ui_e($target) ?>"><span class="fa fa-arrow-right w-4 text-muted-foreground"></span><?php echo ui_e($moveLabels[$target]) ?></button>
								<?php endforeach; ?>
								<?php endif; ?>
								<div class="my-1 border-t"></div>
								<form method="post" action="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-content/' . ui_e($pageKey) ?>" class="contents" onsubmit="return confirm(<?php echo ui_e(json_encode($deleteConfirm)) ?>)">
									<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
									<input type="hidden" name="key" value="<?php echo ui_e($pageKey) ?>">
									<input type="hidden" name="type" value="delete">
									<input type="hidden" name="tab" value="<?php echo ui_e($tabKey) ?>">
									<button type="submit" class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-start text-destructive hover:bg-destructive/10"><span class="fa fa-trash w-4"></span><?php $L->p('Delete') ?></button>
								</form>
							</div>
						</div>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>
</div>
<?php endforeach; ?>

<?php if (Paginator::numberOfPages() > 1): ?>
<nav class="mt-4 flex flex-wrap items-center justify-center gap-2">
	<a class="ui-btn ui-btn-outline h-8 px-3 text-xs <?php echo !Paginator::showPrev() ? 'pointer-events-none opacity-50' : '' ?>" href="<?php echo Paginator::previousPageUrl() ?>"><span class="fa fa-angle-left rtl:rotate-180"></span><?php $L->p('Previous') ?></a>
	<span class="text-xs text-muted-foreground"><?php echo Paginator::currentPage() . ' / ' . Paginator::numberOfPages() ?></span>
	<a class="ui-btn ui-btn-outline h-8 px-3 text-xs <?php echo !Paginator::showNext() ? 'pointer-events-none opacity-50' : '' ?>" href="<?php echo Paginator::nextPageUrl() ?>"><?php $L->p('Next') ?><span class="fa fa-angle-right rtl:rotate-180"></span></a>
</nav>
<?php endif; ?>

<script>
(function () {
	var csrf = <?php echo json_encode($security->getTokenCSRF()) ?>;
	document.querySelectorAll('.changeType').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var data = new FormData();
			data.append('tokenCSRF', csrf);
			data.append('key', btn.getAttribute('data-key'));
			data.append('type', btn.getAttribute('data-type'));
			fetch(<?php echo json_encode(HTML_PATH_ADMIN_ROOT . 'ajax/change-type') ?>, { method: 'POST', body: data, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.status === 0) { window.location.reload(); }
					else { showAlert((res && res.message) ? res.message : 'Error', 'fail'); }
				})
				.catch(function () { showAlert('Error', 'fail'); });
		});
	});
})();
</script>
