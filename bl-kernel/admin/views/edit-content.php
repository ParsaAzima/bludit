<?php defined('BLUDIT') or die('Bludit CMS.');

$customFieldDefs = array();
$customFieldValues = array();
try {
	$customFieldDefs = app('customfields')->definitions();
	$customFieldValues = app('customfields')->pageValues($page->key());
	if (!is_array($customFieldValues)) { $customFieldValues = array(); }
} catch (Throwable $e) {}
$postTypes = array();
try { $postTypes = app('posttypes')->all(); } catch (Throwable $e) {}
if (empty($postTypes)) { $postTypes = array('post' => array('type_key' => 'post', 'name' => 'Post'), 'page' => array('type_key' => 'page', 'name' => 'Page')); }
$currentPostType = $page->getValue('post_type');
if (empty($currentPostType)) { $currentPostType = 'post'; }
$pageTags = $page->tags(true);
$pageKey = $page->key();
$saveStatus = ($page->draft() ? 'draft' : 'publish');
$publishLabel = ($page->draft() ? $L->g('Publish') : $L->g('Update'));
$draftLabel = ($page->draft() ? $L->g('Save as draft') : $L->g('Unpublish'));
$coverImage = $page->coverImage(false);
$externalCover = '';
if (filter_var($coverImage, FILTER_VALIDATE_URL)) {
	$externalCover = $coverImage;
	$coverImage = '';
}
$coverPreview = $page->coverImage() ? $page->coverImage() : (HTML_PATH_CORE_IMG . 'default.svg');
$typeOptions = array('published' => '- ' . $L->g('Default') . ' -', 'sticky' => $L->g('Sticky'), 'static' => $L->g('Static'));
$selectedType = in_array($page->type(), array('published', 'sticky', 'static')) ? $page->type() : 'published';
$parentOptions = array();
foreach ($pages->db as $key => $fields) {
	if ($key === $pageKey || $fields['type'] === 'autosave') { continue; }
	$parentOptions[$key] = empty($fields['title']) ? $key : Sanitize::htmlDecode($fields['title']);
}
$deleteConfirm = $L->g('Are you sure you want to delete this page');

echo ui_page_header($L->g('Edit content'), ui_e(Sanitize::htmlDecode($page->title()) ?: $pageKey), (in_array($page->type(), array('published', 'sticky', 'static')) ? ui_btn($L->g('View'), array('href' => $page->permalink(), 'target' => '_blank', 'variant' => 'outline', 'size' => 'sm', 'icon' => 'external-link')) : ''));
?>
<form method="post" id="jsform" class="space-y-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<input type="hidden" name="uuid" value="<?php echo ui_e($page->uuid()) ?>">
	<input type="hidden" name="key" value="<?php echo ui_e($pageKey) ?>">
	<input type="hidden" name="type" id="jstype" value="<?php echo ui_e($page->type()) ?>">
	<input type="hidden" name="coverImage" id="jscoverImage" value="<?php echo ui_e($coverImage) ?>">
	<input type="hidden" name="content" id="jscontent" value="">

	<div class="flex flex-wrap items-center justify-between gap-3">
		<div class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
			<?php echo ui_status_badge($page->type(), $L->g(ucfirst($page->type()))) ?>
			<span><?php echo ui_e($page->date(MANAGE_CONTENT_DATE_FORMAT)) ?></span>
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
			<input id="jstitle" name="title" type="text" dir="auto" class="w-full border-b bg-transparent px-5 py-4 text-2xl font-semibold tracking-tight outline-none placeholder:text-muted-foreground" placeholder="<?php $L->p('Enter title') ?>" value="<?php echo $page->title() ?>">
			<textarea id="jseditor" class="min-h-[520px] w-full resize-y bg-transparent px-5 py-4 font-mono text-sm leading-relaxed outline-none" placeholder="<?php $L->p('Write your content here') ?>"><?php echo $page->contentRaw(true) ?></textarea>
		</div>

		<div class="space-y-6">
			<div class="ui-card space-y-5 p-5">
				<h2 class="text-sm font-semibold"><?php $L->p('Publish') ?></h2>
				<?php
				echo ui_select(array('name' => 'typeSelector', 'label' => $L->g('Type'), 'options' => $typeOptions, 'selected' => $selectedType));
				echo ui_input(array('name' => 'date', 'label' => $L->g('Date'), 'value' => $page->dateRaw(), 'tip' => $L->g('date-format-format')));
				echo ui_select(array('name' => 'post_type', 'label' => $L->g('Post type'), 'options' => array_map(function ($t) { return $t['name']; }, $postTypes), 'selected' => $currentPostType));
				?>
			</div>

			<div class="ui-card space-y-5 p-5">
				<h2 class="text-sm font-semibold"><?php $L->p('URL') ?></h2>
				<?php
				echo ui_input(array('name' => 'slug', 'label' => $L->g('Friendly URL'), 'value' => $page->slug(), 'placeholder' => $L->g('Leave empty for autocomplete by Bludit.'), 'tip' => $L->g('URL associated with the content')));
				echo ui_textarea(array('name' => 'description', 'label' => $L->g('Meta description'), 'value' => $page->description(), 'rows' => 3, 'tip' => $L->g('meta-description-tip')));
				?>
			</div>

			<div class="ui-card space-y-5 p-5">
				<h2 class="text-sm font-semibold"><?php $L->p('Organization') ?></h2>
				<?php
				echo ui_select(array('name' => 'category', 'label' => $L->g('Category'), 'options' => $categories->getKeyNameArray(), 'selected' => $page->categoryKey(), 'emptyOption' => '- ' . $L->g('Uncategorized') . '-', 'tip' => $L->g('choose-a-category-to-organize-your-content')));
				echo ui_input(array('name' => 'tags', 'label' => $L->g('Tags'), 'value' => implode(',', $pageTags), 'placeholder' => $L->g('Write the tags separated by commas'), 'tip' => $L->g('Write the tags separated by commas')));
				echo ui_select(array('name' => 'parent', 'label' => $L->g('Parent'), 'options' => $parentOptions, 'selected' => $page->parent(), 'emptyOption' => '- ' . $L->g('None') . ' -', 'tip' => $L->g('Start typing a page title to see a list of suggestions.')));
				echo ui_input(array('name' => 'template', 'label' => $L->g('Template'), 'value' => $page->template(), 'tip' => $L->g('Write a template name to filter the page in the theme and change the style of the page.')));
				echo ui_input(array('name' => 'position', 'label' => $L->g('Position'), 'value' => $page->position(), 'tip' => $L->g('Field used when ordering content by position')));
				echo ui_input(array('name' => 'author', 'label' => $L->g('Author'), 'value' => $page->username(), 'disabled' => true));
				?>
			</div>

			<div class="ui-card space-y-4 p-5">
				<h2 class="text-sm font-semibold"><?php $L->p('Cover Image') ?></h2>
				<div class="overflow-hidden rounded-lg border bg-muted/30">
					<img id="jscoverImagePreview" src="<?php echo ui_e($coverPreview) ?>" alt="<?php $L->p('Cover image') ?>" class="h-36 w-full object-cover">
				</div>
				<div class="flex flex-wrap gap-2">
					<button type="button" class="ui-btn ui-btn-outline h-8 px-3 text-xs" id="jscoverPick"><span class="fa fa-image"></span><span><?php $L->p('Select cover image') ?></span></button>
					<button type="button" class="ui-btn ui-btn-ghost h-8 px-3 text-xs" id="jscoverRemove"><span class="fa fa-trash"></span><span><?php $L->p('Remove cover image') ?></span></button>
				</div>
				<?php echo ui_input(array('name' => 'externalCoverImage', 'label' => $L->g('External cover image'), 'value' => $externalCover, 'placeholder' => 'https://', 'tip' => $L->g('Set a cover image from external URL, such as a CDN or some server dedicated for images.'))); ?>
			</div>

			<?php if (!empty($customFieldDefs)): ?>
			<div class="ui-card space-y-5 p-5">
				<h2 class="text-sm font-semibold"><?php $L->p('Custom fields') ?></h2>
				<?php foreach ($customFieldDefs as $fieldName => $def):
					$value = array_key_exists($fieldName, $customFieldValues) ? $customFieldValues[$fieldName] : (isset($def['default']) ? $def['default'] : '');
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
				echo ui_checkbox(array('name' => 'noindex', 'label' => $L->g('apply-code-noindex-code-to-this-page'), 'checked' => $page->noindex(), 'tip' => $L->g('This tells search engines not to show this page in their search results.')));
				echo ui_checkbox(array('name' => 'nofollow', 'label' => $L->g('apply-code-nofollow-code-to-this-page'), 'checked' => $page->nofollow(), 'tip' => $L->g('This tells search engines not to follow links on this page.')));
				echo ui_checkbox(array('name' => 'noarchive', 'label' => $L->g('apply-code-noarchive-code-to-this-page'), 'checked' => $page->noarchive(), 'tip' => $L->g('This tells search engines not to save a cached copy of this page.')));
				?>
			</div>

			<div class="ui-card p-5">
				<h2 class="mb-3 text-sm font-semibold text-destructive"><?php $L->p('Danger zone') ?></h2>
				<button type="button" class="ui-btn ui-btn-destructive h-9 px-4" data-bs-toggle="modal" data-bs-target="#jsdeletePageModal"><span class="fa fa-trash"></span><span><?php $L->p('Delete') ?></span></button>
			</div>
		</div>
	</div>
</form>

<form method="post" id="jsdeletePageForm" action="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-content/' . ui_e($pageKey) ?>" class="hidden">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<input type="hidden" name="key" value="<?php echo ui_e($pageKey) ?>">
	<input type="hidden" name="type" value="delete">
</form>

<?php echo Bootstrap::modal(array(
	'buttonPrimary' => $L->g('Delete'),
	'buttonPrimaryClass' => 'btn-danger jsbuttonDeleteAccept',
	'buttonSecondary' => $L->g('Cancel'),
	'buttonSecondaryClass' => 'btn-link',
	'modalTitle' => $L->g('Delete content'),
	'modalText' => $deleteConfirm,
	'modalId' => 'jsdeletePageModal'
)); ?>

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

	document.querySelector('.jsbuttonDeleteAccept').addEventListener('click', function () {
		document.getElementById('jsdeletePageForm').submit();
	});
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
