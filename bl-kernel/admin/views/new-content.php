<?php defined('BLUDIT') or die('Bludit CMS.');

$customFieldDefs = array();
try { $customFieldDefs = app('customfields')->definitions(); } catch (Throwable $e) {}
$postTypes = array();
try { $postTypes = app('posttypes')->all(); } catch (Throwable $e) {}
if (empty($postTypes)) { $postTypes = array('post' => array('type_key' => 'post', 'name' => 'Post'), 'page' => array('type_key' => 'page', 'name' => 'Page')); }
$defaultStatus = $site->defaultContentStatus();
$saveStatus = ($defaultStatus == 'draft' ? 'draft' : 'publish');
$publishLabel = $L->g('Publish');
$draftLabel = $L->g('Save as draft');

echo ui_page_header($L->g('New content'));
?>
<form method="post" id="jsform" class="space-y-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<input type="hidden" name="uuid" value="<?php echo ui_e($uuid) ?>">
	<input type="hidden" name="type" id="jstype" value="<?php echo ui_e($defaultStatus) ?>">
	<input type="hidden" name="coverImage" id="jscoverImage" value="">
	<input type="hidden" name="content" id="jscontent" value="">

	<div class="flex flex-wrap items-center justify-between gap-3">
		<div class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
			<span class="ui-badge border-transparent bg-muted"><?php $L->p('Not saved yet') ?></span>
			<span id="jswordCount"></span>
		</div>
		<div class="flex flex-wrap items-center gap-2">
			<button type="button" class="ui-btn ui-btn-outline h-9 px-3" data-bs-toggle="modal" data-bs-target="#mediaPickerModal"><span class="fa fa-image"></span><span class="hidden sm:inline"><?php $L->p('Images') ?></span></button>
			<?php Theme::plugins('editorToolbar') ?>
			<button type="button" class="ui-btn ui-btn-secondary h-9 px-4 jsSaveButton" data-save-status="draft"><?php echo ui_e($draftLabel) ?></button>
			<button type="button" class="ui-btn ui-btn-primary h-9 px-4 jsSaveButton" data-save-status="publish"><span id="jsbuttonSaveIcon" class="fa fa-save"></span><span id="jsbuttonSaveLabel"><?php echo ui_e($publishLabel) ?></span></button>
		</div>
	</div>

	<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
		<div class="ui-card overflow-hidden">
			<input id="jstitle" name="title" type="text" dir="auto" class="w-full border-b bg-transparent px-5 py-4 text-2xl font-semibold tracking-tight outline-none placeholder:text-muted-foreground" placeholder="<?php $L->p('Enter title') ?>" value="">
			<textarea id="jseditor" class="min-h-[520px] w-full resize-y bg-transparent px-5 py-4 font-mono text-sm leading-relaxed outline-none" placeholder="<?php $L->p('Write your content here') ?>"></textarea>
		</div>

		<div class="space-y-6">
			<div class="ui-card space-y-5 p-5">
				<h2 class="text-sm font-semibold"><?php $L->p('Publish') ?></h2>
				<?php
				echo ui_select(array('name' => 'typeSelector', 'label' => $L->g('Type'), 'options' => array('published' => '- ' . $L->g('Default') . ' -', 'sticky' => $L->g('Sticky'), 'static' => $L->g('Static')), 'selected' => 'published'));
				echo ui_input(array('name' => 'date', 'label' => $L->g('Date'), 'value' => Date::current(DB_DATE_FORMAT), 'tip' => $L->g('date-format-format')));
				echo ui_select(array('name' => 'post_type', 'label' => $L->g('Post type'), 'options' => array_map(function ($t) { return $t['name']; }, $postTypes), 'selected' => 'post'));
				?>
			</div>

			<div class="ui-card space-y-5 p-5">
				<h2 class="text-sm font-semibold"><?php $L->p('URL') ?></h2>
				<?php
				echo ui_input(array('name' => 'slug', 'label' => $L->g('Friendly URL'), 'placeholder' => $L->g('Leave empty for autocomplete by Bludit.'), 'tip' => $L->g('URL associated with the content')));
				echo ui_textarea(array('name' => 'description', 'label' => $L->g('Meta description'), 'rows' => 3, 'tip' => $L->g('meta-description-tip')));
				?>
			</div>

			<div class="ui-card space-y-5 p-5">
				<h2 class="text-sm font-semibold"><?php $L->p('Organization') ?></h2>
				<?php
				echo ui_select(array('name' => 'category', 'label' => $L->g('Category'), 'options' => $categories->getKeyNameArray(), 'selected' => '', 'emptyOption' => '- ' . $L->g('Uncategorized') . '-', 'tip' => $L->g('choose-a-category-to-organize-your-content')));
				echo ui_input(array('name' => 'tags', 'label' => $L->g('Tags'), 'value' => '', 'placeholder' => $L->g('Write the tags separated by commas'), 'tip' => $L->g('Write the tags separated by commas')));
				echo ui_select(array('name' => 'parent', 'label' => $L->g('Parent'), 'options' => array(), 'selected' => '', 'emptyOption' => '- ' . $L->g('None') . ' -', 'tip' => $L->g('Start typing a page title to see a list of suggestions.')));
				echo ui_input(array('name' => 'template', 'label' => $L->g('Template'), 'value' => '', 'tip' => $L->g('Write a template name to filter the page in the theme and change the style of the page.')));
				echo ui_input(array('name' => 'position', 'label' => $L->g('Position'), 'value' => $pages->nextPositionNumber(), 'tip' => $L->g('Field used when ordering content by position')));
				echo ui_input(array('name' => 'author', 'label' => $L->g('Author'), 'value' => $login->username(), 'disabled' => true));
				?>
			</div>

			<div class="ui-card space-y-4 p-5">
				<h2 class="text-sm font-semibold"><?php $L->p('Cover Image') ?></h2>
				<div class="overflow-hidden rounded-lg border bg-muted/30">
					<img id="jscoverImagePreview" src="<?php echo HTML_PATH_CORE_IMG ?>default.svg" alt="<?php $L->p('Cover image') ?>" class="h-36 w-full object-cover">
				</div>
				<div class="flex flex-wrap gap-2">
					<button type="button" class="ui-btn ui-btn-outline h-8 px-3 text-xs" id="jscoverPick"><span class="fa fa-image"></span><span><?php $L->p('Select cover image') ?></span></button>
					<button type="button" class="ui-btn ui-btn-ghost h-8 px-3 text-xs" id="jscoverRemove"><span class="fa fa-trash"></span><span><?php $L->p('Remove cover image') ?></span></button>
				</div>
				<?php echo ui_input(array('name' => 'externalCoverImage', 'label' => $L->g('External cover image'), 'placeholder' => 'https://', 'tip' => $L->g('Set a cover image from external URL, such as a CDN or some server dedicated for images.'))); ?>
			</div>

			<?php if (!empty($customFieldDefs)): ?>
			<div class="ui-card space-y-5 p-5">
				<h2 class="text-sm font-semibold"><?php $L->p('Custom fields') ?></h2>
				<?php foreach ($customFieldDefs as $fieldName => $def):
					$value = isset($def['default']) ? $def['default'] : '';
					if ($def['type'] === 'checkbox') {
						echo ui_hidden('custom[' . $fieldName . ']', '0');
						echo ui_checkbox(array('name' => 'custom[' . $fieldName . ']', 'label' => ui_e($def['label']), 'checked' => !empty($value), 'id' => 'custom_' . $fieldName));
					} elseif ($def['type'] === 'textarea' || $def['type'] === 'html') {
						echo ui_textarea(array('name' => 'custom[' . $fieldName . ']', 'label' => ui_e($def['label']), 'value' => $value, 'rows' => 3, 'id' => 'custom_' . $fieldName));
					} elseif ($def['type'] === 'select') {
						echo ui_select(array('name' => 'custom[' . $fieldName . ']', 'label' => ui_e($def['label']), 'options' => array_combine($def['options'], $def['options']), 'selected' => $value, 'id' => 'custom_' . $fieldName));
					} else {
						echo ui_input(array('name' => 'custom[' . $fieldName . ']', 'type' => in_array($def['type'], array('number', 'date', 'url', 'email', 'color')) ? $def['type'] : 'text', 'label' => ui_e($def['label']), 'value' => $value, 'id' => 'custom_' . $fieldName));
					}
				endforeach; ?>
			</div>
			<?php endif; ?>

			<div class="ui-card space-y-4 p-5">
				<h2 class="text-sm font-semibold">Robots</h2>
				<?php
				echo ui_checkbox(array('name' => 'noindex', 'label' => $L->g('apply-code-noindex-code-to-this-page'), 'tip' => $L->g('This tells search engines not to show this page in their search results.')));
				echo ui_checkbox(array('name' => 'nofollow', 'label' => $L->g('apply-code-nofollow-code-to-this-page'), 'tip' => $L->g('This tells search engines not to follow links on this page.')));
				echo ui_checkbox(array('name' => 'noarchive', 'label' => $L->g('apply-code-noarchive-code-to-this-page'), 'tip' => $L->g('This tells search engines not to save a cached copy of this page.')));
				?>
			</div>
		</div>
	</div>
</form>

<?php include('html/media-picker.php'); ?>
<script>
(function () {
	var form = document.getElementById('jsform');
	var title = document.getElementById('jstitle');
	var editor = document.getElementById('jseditor');
	var contentInput = document.getElementById('jscontent');
	var typeInput = document.getElementById('jstype');
	var typeSelector = document.getElementById('jstypeSelector');
	var coverInput = document.getElementById('jscoverImage');
	var coverPreview = document.getElementById('jscoverImagePreview');
	var externalCover = document.getElementById('jsexternalCoverImage');
	var defaultCover = <?php echo json_encode(HTML_PATH_CORE_IMG . 'default.svg') ?>;

	if (typeof window.editorGetContent !== 'function') {
		window.editorGetContent = function () { return editor.value; };
	}
	if (typeof window.editorInsertMedia !== 'function') {
		window.editorInsertMedia = function (url, alt) {
			var tag = '<img src="' + url + '" alt="' + (alt || '') + '">';
			if (window.tinymce && tinymce.get('jseditor')) { tinymce.activeEditor.insertContent(tag); return; }
			var start = editor.selectionStart || 0;
			editor.value = editor.value.slice(0, start) + tag + editor.value.slice(start);
		};
	}

	function saveWithStatus(status) {
		var type = 'draft';
		if (status === 'publish') { type = typeSelector ? typeSelector.value : 'published'; }
		typeInput.value = type;
		try { contentInput.value = window.editorGetContent(); } catch (e) { contentInput.value = editor.value; }
		form.submit();
	}
	document.querySelectorAll('.jsSaveButton').forEach(function (btn) {
		btn.addEventListener('click', function () { saveWithStatus(btn.getAttribute('data-save-status')); });
	});
	document.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && !e.shiftKey && String(e.key).toLowerCase() === 's') {
			e.preventDefault();
			saveWithStatus('publish');
		}
	});

	function updateWordCount() {
		var text = '';
		try { text = window.editorGetContent(); } catch (e) { text = editor.value; }
		var words = text.replace(/<[^>]*>/g, ' ').trim().split(/\s+/).filter(Boolean).length;
		var el = document.getElementById('jswordCount');
		if (el) { el.textContent = words ? words + ' words' : ''; }
	}
	editor.addEventListener('input', updateWordCount);
	title.addEventListener('keyup', function () {
		if (window.tinymce && tinymce.get('jseditor')) { return; }
		if (!title.value) { return; }
		var slugInput = document.getElementById('jsslug');
		if (slugInput && !slugInput.dataset.touched) {
			slugInput.value = title.value.toLowerCase().trim().replace(/[^a-z0-9\u0600-\u06FF]+/g, '-').replace(/^-+|-+$/g, '');
		}
	});
	var slugInput = document.getElementById('jsslug');
	if (slugInput) { slugInput.addEventListener('input', function () { slugInput.dataset.touched = '1'; }); }

	document.getElementById('jscoverPick').addEventListener('click', function () {
		window.__mediaPickMode = 'cover';
		document.getElementById('mediaPickerModal').classList.add('open');
	});
	document.getElementById('jscoverRemove').addEventListener('click', function () {
		coverInput.value = ''; externalCover.value = ''; coverPreview.src = defaultCover;
	});
	externalCover.addEventListener('input', function () {
		coverInput.value = externalCover.value;
		coverPreview.src = externalCover.value || defaultCover;
	});
	document.querySelectorAll('[data-media-pick]').forEach(function (item) {
		item.addEventListener('click', function () {
			var url = item.getAttribute('data-url');
			if (window.__mediaPickMode === 'cover') {
				coverInput.value = url; externalCover.value = ''; coverPreview.src = url;
			} else {
				window.editorInsertMedia(url, item.getAttribute('data-alt'));
			}
			document.getElementById('mediaPickerModal').classList.remove('open');
			window.__mediaPickMode = null;
		});
	});
	updateWordCount();
})();
</script>
