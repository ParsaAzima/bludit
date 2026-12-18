<?php defined('BLUDIT') or die('Bludit CMS.'); ?>
<button type="button" id="searchTrigger" class="flex h-9 w-full max-w-xs items-center gap-2 rounded-md border bg-transparent px-3 text-sm text-muted-foreground shadow-xs transition-colors hover:bg-accent hover:text-accent-foreground">
	<span class="fa fa-search text-xs"></span>
	<span class="hidden truncate sm:inline"><?php $L->p('search-content-placeholder') ?></span>
	<span class="ms-auto hidden rounded border px-1.5 py-0.5 text-[10px] font-medium sm:inline">Ctrl K</span>
</button>

<div id="searchModal" class="ui-modal !items-start !pt-24">
	<div class="ui-modal-backdrop" data-search-close></div>
	<div class="relative z-10 w-full max-w-xl overflow-hidden rounded-xl border bg-popover text-popover-foreground shadow-lg">
		<div class="flex items-center gap-2 border-b px-3">
			<span class="fa fa-search text-sm text-muted-foreground"></span>
			<input type="text" id="jsclippy" class="flex h-11 w-full bg-transparent text-sm outline-none placeholder:text-muted-foreground" placeholder="<?php $L->p('search-content-placeholder') ?>" autocomplete="off">
		</div>
		<div id="searchResults" class="max-h-80 overflow-y-auto p-1"></div>
	</div>
</div>

<script>
(function () {
	var trigger = document.getElementById('searchTrigger');
	var modal = document.getElementById('searchModal');
	var input = document.getElementById('jsclippy');
	var results = document.getElementById('searchResults');
	if (!trigger || !modal || !input || !results) { return; }
	var labels = <?php echo json_encode(array('view' => $L->g('View'), 'edit' => $L->g('Edit'), 'noResults' => $L->g('no-results-found')), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
	var adminRoot = <?php echo json_encode(HTML_PATH_ADMIN_ROOT) ?>;
	var pagesRoot = <?php echo json_encode(DOMAIN_PAGES) ?>;
	var timer = null;

	function open() {
		modal.classList.add('open');
		document.body.style.overflow = 'hidden';
		setTimeout(function () { input.focus(); }, 30);
	}
	function close() {
		modal.classList.remove('open');
		document.body.style.overflow = '';
		input.value = '';
		results.innerHTML = '';
	}
	function render(items) {
		results.innerHTML = '';
		if (!items.length) {
			var empty = document.createElement('p');
			empty.className = 'p-4 text-center text-sm text-muted-foreground';
			empty.textContent = labels.noResults;
			results.appendChild(empty);
			return;
		}
		items.forEach(function (item) {
			var row = document.createElement('div');
			row.className = 'flex items-center justify-between gap-3 rounded-md px-3 py-2 text-sm hover:bg-accent';
			var link = document.createElement('a');
			link.className = 'flex min-w-0 items-center gap-2 font-medium';
			link.href = adminRoot + 'edit-content/' + encodeURIComponent(item.id);
			var badge = document.createElement('span');
			badge.className = 'ui-badge border-transparent bg-muted text-[10px] text-muted-foreground';
			badge.textContent = item.typeLabel;
			var title = document.createElement('span');
			title.className = 'truncate';
			title.textContent = item.text;
			link.appendChild(badge);
			link.appendChild(title);
			row.appendChild(link);
			var actions = document.createElement('div');
			actions.className = 'flex shrink-0 items-center gap-2 text-xs text-muted-foreground';
			if (item.public) {
				var view = document.createElement('a');
				view.href = pagesRoot + item.id;
				view.target = '_blank';
				view.textContent = labels.view;
				actions.appendChild(view);
			}
			var edit = document.createElement('a');
			edit.href = adminRoot + 'edit-content/' + encodeURIComponent(item.id);
			edit.textContent = labels.edit;
			actions.appendChild(edit);
			row.appendChild(actions);
			results.appendChild(row);
		});
	}
	function search(query) {
		$.ajax({
			url: adminRoot + 'ajax/clippy',
			data: { query: query },
			dataType: 'json'
		}).done(function (data) {
			render((data && data.results) ? data.results : []);
		});
	}
	trigger.addEventListener('click', open);
	modal.querySelectorAll('[data-search-close]').forEach(function (el) { el.addEventListener('click', close); });
	input.addEventListener('input', function () {
		var query = input.value.trim();
		clearTimeout(timer);
		if (query.length < 2) { results.innerHTML = ''; return; }
		timer = setTimeout(function () { search(query); }, 200);
	});
	document.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 'k') {
			e.preventDefault();
			if (modal.classList.contains('open')) { close(); } else { open(); }
		}
		if (e.key === 'Escape' && modal.classList.contains('open')) { close(); }
	});
})();
</script>
