<?php defined('BLUDIT') or die('Bludit CMS.');

$pageOptions = array();
foreach ($pages->db as $pageKey => $fields) {
	if ($fields['type'] === 'autosave') { continue; }
	$pageOptions[$pageKey] = empty($fields['title']) ? $pageKey : Sanitize::htmlDecode($fields['title']);
}
$socialFields = array(
	'twitter' => 'Twitter', 'facebook' => 'Facebook', 'codepen' => 'CodePen', 'instagram' => 'Instagram',
	'gitlab' => 'GitLab', 'github' => 'GitHub', 'linkedin' => 'LinkedIn', 'xing' => 'Xing',
	'telegram' => 'Telegram', 'mastodon' => 'Mastodon', 'dribbble' => 'Dribbble', 'vk' => 'VK',
	'youtube' => 'Youtube', 'bluesky' => 'Bluesky'
);
echo ui_page_header($L->g('Settings'), '', ui_btn($L->g('Cancel'), array('href' => HTML_PATH_ADMIN_ROOT . 'dashboard', 'variant' => 'outline', 'size' => 'sm')));
?>
<form method="post" id="jsform" class="space-y-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">

	<div class="flex flex-wrap items-center justify-between gap-3">
		<div class="inline-flex max-w-full flex-wrap rounded-lg bg-muted p-1" data-tab-group="settings">
			<?php
			$tabs = array(
				'general' => $L->g('General'),
				'advanced' => $L->g('Advanced'),
				'seo' => $L->g('SEO'),
				'social' => $L->g('Social Networks'),
				'images' => $L->g('Images'),
				'language' => $L->g('Language'),
				'custom-fields' => $L->g('Custom fields'),
				'logo' => $L->g('Logo')
			);
			$first = true;
			foreach ($tabs as $key => $label): ?>
			<button type="button" class="ui-tab-trigger rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground transition-colors <?php echo $first ? 'active' : '' ?>" data-tab="<?php echo $key ?>"><?php echo ui_e($label) ?></button>
			<?php $first = false; endforeach; ?>
		</div>
		<?php echo ui_btn($L->g('Save'), array('name' => 'save', 'icon' => 'check', 'size' => 'sm')) ?>
	</div>

	<div class="ui-card active p-6" data-tab-panel-group="settings" data-tab-panel="general">
		<h2 class="mb-4 text-base font-semibold"><?php $L->p('Site') ?></h2>
		<div class="grid gap-5 md:grid-cols-2">
			<?php
			echo ui_input(array('name' => 'title', 'label' => $L->g('Site title'), 'value' => $site->title(), 'tip' => $L->g('use-this-field-to-name-your-site')));
			echo ui_input(array('name' => 'slogan', 'label' => $L->g('Site slogan'), 'value' => $site->slogan(), 'tip' => $L->g('use-this-field-to-add-a-catchy-phrase')));
			echo ui_input(array('name' => 'description', 'label' => $L->g('Site description'), 'value' => $site->description(), 'tip' => $L->g('you-can-add-a-site-description-to-provide')));
			echo ui_input(array('name' => 'footer', 'label' => $L->g('Footer text'), 'value' => $site->footer(), 'tip' => $L->g('you-can-add-a-small-text-on-the-bottom')));
			?>
		</div>
		<h2 class="mb-4 mt-8 border-t pt-6 text-base font-semibold"><?php $L->p('Admin area') ?></h2>
		<div class="grid gap-5 md:grid-cols-2">
			<?php
			echo ui_select(array('name' => 'adminColorMode', 'label' => $L->g('Color mode'), 'options' => array('system' => $L->g('System'), 'light' => $L->g('Light'), 'dark' => $L->g('Dark')), 'selected' => $site->adminColorMode(), 'tip' => $L->g('Dark mode for the admin area. System follows the operating system preference.')));
			echo ui_select(array('name' => 'loginBackground', 'label' => $L->g('Login background'), 'options' => array('true' => $L->g('Enabled'), 'false' => $L->g('Disabled')), 'selected' => ($site->loginBackground() ? 'true' : 'false'), 'tip' => $L->g('Shows a photo of the time of day behind the login form.')));
			echo ui_select(array('name' => 'loginCardStyle', 'label' => $L->g('Login form style'), 'options' => array('glass' => $L->g('Glass'), 'solid' => $L->g('Solid'), 'dark-glass' => $L->g('Dark glass')), 'selected' => $site->loginCardStyle(), 'tip' => $L->g('How the login form looks over the background photo. Glass lets the photo show through.')));
			?>
		</div>
	</div>

	<div class="ui-card p-6" data-tab-panel-group="settings" data-tab-panel="advanced">
		<h2 class="mb-4 text-base font-semibold"><?php $L->p('Content') ?></h2>
		<div class="grid gap-5 md:grid-cols-2">
			<?php
			echo ui_input(array('name' => 'itemsPerPage', 'label' => $L->g('Items per page'), 'value' => $site->itemsPerPage(), 'tip' => $L->g('Number of items to show per page')));
			echo ui_select(array('name' => 'orderBy', 'label' => $L->g('Order content by'), 'options' => array('date' => $L->g('Date'), 'position' => $L->g('Position')), 'selected' => $site->orderBy(), 'tip' => $L->g('order-the-content-by-date-to-build-a-blog')));
			echo ui_select(array('name' => 'defaultContentStatus', 'label' => $L->g('Default content status'), 'options' => array('published' => $L->g('Published'), 'draft' => $L->g('Draft')), 'selected' => $site->defaultContentStatus(), 'tip' => $L->g('default-status-for-new-content')));
			echo ui_input(array('name' => 'autosaveInterval', 'label' => $L->g('Interval'), 'value' => $site->autosaveInterval(), 'tip' => $L->g('Number in minutes for every execution of autosave')));
			?>
		</div>
		<h2 class="mb-4 mt-8 border-t pt-6 text-base font-semibold"><?php $L->p('Predefined pages') ?></h2>
		<div class="grid gap-5 md:grid-cols-2">
			<?php
			echo ui_select(array('name' => 'homepage', 'label' => $L->g('Homepage'), 'options' => $pageOptions, 'selected' => $site->homepage(), 'emptyOption' => '- ' . $L->g('None') . ' -', 'tip' => $L->g('Returning page for the main page')));
			echo ui_select(array('name' => 'pageNotFound', 'label' => $L->g('Page not found'), 'options' => $pageOptions, 'selected' => $site->pageNotFound(), 'emptyOption' => '- ' . $L->g('None') . ' -', 'tip' => $L->g('Returning page when the page doesnt exist')));
			?>
		</div>
		<h2 class="mb-4 mt-8 border-t pt-6 text-base font-semibold"><?php $L->p('Site URL') ?></h2>
		<div class="grid gap-5 md:grid-cols-2">
			<?php
			echo ui_input(array('name' => 'url', 'label' => 'URL', 'value' => $site->url(), 'placeholder' => 'https://', 'tip' => $L->g('full-url-of-your-site')));
			echo ui_input(array('name' => 'emailFrom', 'type' => 'email', 'label' => $L->g('Sender email'), 'value' => $site->emailFrom(), 'tip' => $L->g('Emails will be sent from this address')));
			echo ui_select(array('name' => 'markdownParser', 'label' => $L->g('Markdown parser'), 'options' => array('true' => $L->g('Enabled'), 'false' => $L->g('Disabled')), 'selected' => ($site->markdownParser() ? 'true' : 'false'), 'tip' => $L->g('Enable the markdown parser for the content of the page.')));
			?>
		</div>
		<h2 class="mb-4 mt-8 border-t pt-6 text-base font-semibold"><?php $L->p('URL Filters') ?></h2>
		<div class="grid gap-5 md:grid-cols-2">
			<?php
			echo ui_input(array('name' => 'uriPage', 'label' => $L->g('Pages'), 'value' => $site->uriFilters('page'), 'tip' => DOMAIN_PAGES));
			echo ui_input(array('name' => 'uriTag', 'label' => $L->g('Tags'), 'value' => $site->uriFilters('tag'), 'tip' => DOMAIN_TAGS));
			echo ui_input(array('name' => 'uriCategory', 'label' => $L->g('Category'), 'value' => $site->uriFilters('category'), 'tip' => DOMAIN_CATEGORIES));
			echo ui_input(array('name' => 'uriBlog', 'label' => $L->g('Blog'), 'value' => $site->uriFilters('blog'), 'tip' => DOMAIN . $site->uriFilters('blog'), 'disabled' => Text::isEmpty($site->uriFilters('blog'))));
			?>
		</div>
	</div>

	<div class="ui-card p-6" data-tab-panel-group="settings" data-tab-panel="seo">
		<h2 class="mb-4 text-base font-semibold"><?php $L->p('Extreme friendly URL') ?></h2>
		<?php echo ui_select(array('name' => 'extremeFriendly', 'label' => $L->g('Allow Unicode'), 'options' => array('true' => $L->g('Enabled'), 'false' => $L->g('Disabled')), 'selected' => ($site->extremeFriendly() ? 'true' : 'false'), 'tip' => $L->g('Allow unicode characters in the URL and some part of the system.'))); ?>
		<h2 class="mb-4 mt-8 border-t pt-6 text-base font-semibold"><?php $L->p('Title formats') ?></h2>
		<div class="grid gap-5 md:grid-cols-2">
			<?php
			echo ui_input(array('name' => 'titleFormatHomepage', 'label' => $L->g('Homepage'), 'value' => $site->titleFormatHomepage(), 'tip' => $L->g('Variables allowed') . ' <code>{{site-title}}</code> <code>{{site-slogan}}</code> <code>{{site-description}}</code>'));
			echo ui_input(array('name' => 'titleFormatPages', 'label' => $L->g('Pages'), 'value' => $site->titleFormatPages(), 'tip' => $L->g('Variables allowed') . ' <code>{{page-title}}</code> <code>{{page-description}}</code> <code>{{site-title}}</code> <code>{{site-slogan}}</code> <code>{{site-description}}</code>'));
			echo ui_input(array('name' => 'titleFormatCategory', 'label' => $L->g('Category'), 'value' => $site->titleFormatCategory(), 'tip' => $L->g('Variables allowed') . ' <code>{{category-name}}</code> <code>{{site-title}}</code> <code>{{site-slogan}}</code> <code>{{site-description}}</code>'));
			echo ui_input(array('name' => 'titleFormatTag', 'label' => $L->g('Tag'), 'value' => $site->titleFormatTag(), 'tip' => $L->g('Variables allowed') . ' <code>{{tag-name}}</code> <code>{{site-title}}</code> <code>{{site-slogan}}</code> <code>{{site-description}}</code>'));
			?>
		</div>
	</div>

	<div class="ui-card p-6" data-tab-panel-group="settings" data-tab-panel="social">
		<h2 class="mb-4 text-base font-semibold"><?php $L->p('Social Networks') ?></h2>
		<div class="grid gap-5 md:grid-cols-2">
			<?php foreach ($socialFields as $field => $label): echo ui_input(array('name' => $field, 'label' => $label, 'value' => $site->{$field}(), 'placeholder' => 'https://')); endforeach; ?>
		</div>
	</div>

	<div class="ui-card p-6" data-tab-panel-group="settings" data-tab-panel="images">
		<h2 class="mb-4 text-base font-semibold"><?php $L->p('Thumbnails') ?></h2>
		<div class="grid gap-5 md:grid-cols-2">
			<?php
			echo ui_select(array('name' => 'thumbnailEnable', 'label' => $L->g('Thumbnail generation'), 'options' => array('true' => $L->g('Enabled'), 'false' => $L->g('Disabled')), 'selected' => ($site->thumbnailEnable() ? 'true' : 'false'), 'tip' => $L->g('Enable or disable automatic thumbnail generation on image upload.')));
			echo ui_input(array('name' => 'thumbnailWidth', 'label' => $L->g('Width'), 'value' => $site->thumbnailWidth(), 'tip' => $L->g('Thumbnail width in pixels')));
			echo ui_input(array('name' => 'thumbnailHeight', 'label' => $L->g('Height'), 'value' => $site->thumbnailHeight(), 'tip' => $L->g('Thumbnail height in pixels')));
			echo ui_input(array('name' => 'thumbnailQuality', 'label' => $L->g('Quality'), 'value' => $site->thumbnailQuality(), 'tip' => $L->g('Thumbnail quality in percentage')));
			?>
		</div>
	</div>

	<div class="ui-card p-6" data-tab-panel-group="settings" data-tab-panel="language">
		<h2 class="mb-4 text-base font-semibold"><?php $L->p('Language and timezone') ?></h2>
		<div class="grid gap-5 md:grid-cols-2">
			<?php
			echo ui_select(array('name' => 'language', 'label' => $L->g('Language'), 'options' => $L->getLanguageList(), 'selected' => $site->language(), 'tip' => $L->g('select-your-sites-language')));
			echo ui_select(array('name' => 'timezone', 'label' => $L->g('Timezone'), 'options' => Date::timezoneList(), 'selected' => $site->timezone(), 'tip' => $L->g('select-a-timezone-for-a-correct')));
			echo ui_input(array('name' => 'locale', 'label' => $L->g('Locale'), 'value' => $site->locale(), 'tip' => $L->g('with-the-locales-you-can-set-the-regional-user-interface')));
			echo ui_input(array('name' => 'dateFormat', 'label' => $L->g('Date format'), 'value' => $site->dateFormat(), 'tip' => $L->g('Current format') . ': ' . Date::current($site->dateFormat())));
			?>
		</div>
	</div>

	<div class="ui-card p-6" data-tab-panel-group="settings" data-tab-panel="custom-fields">
		<h2 class="mb-2 text-base font-semibold"><?php $L->p('Custom fields') ?></h2>
		<p class="mb-4 text-sm text-muted-foreground"><?php $L->g('define-custom-fields-for-the-content') ?></p>
		<?php echo ui_textarea(array('name' => 'customFields', 'label' => 'JSON', 'value' => json_encode($site->customFields(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'rows' => 15, 'class' => 'font-mono text-xs')); ?>
	</div>

	<div class="ui-card p-6" data-tab-panel-group="settings" data-tab-panel="logo">
		<h2 class="mb-4 text-base font-semibold"><?php $L->p('Site logo') ?></h2>
		<div class="grid items-start gap-6 md:grid-cols-[1fr_auto]">
			<div class="space-y-4">
				<div class="grid gap-2">
					<label class="ui-label" for="jssiteLogoInputFile"><?php $L->p('Upload image') ?></label>
					<input type="file" id="jssiteLogoInputFile" name="inputFile" accept="image/*" class="ui-input py-1.5 file:me-3 file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1 file:text-xs file:font-medium">
				</div>
				<button type="button" id="jsbuttonRemoveLogo" class="ui-btn ui-btn-destructive h-9 px-4"><span class="fa fa-trash"></span><span><?php $L->p('Remove logo') ?></span></button>
			</div>
			<div class="flex size-36 items-center justify-center rounded-xl border bg-muted/40 p-4">
				<img id="jssiteLogoPreview" class="max-h-full max-w-full object-contain" alt="<?php $L->p('Site logo') ?>" src="<?php echo ($site->logo() ? DOMAIN_UPLOADS . ui_e($site->logo(false)) . '?version=' . time() : HTML_PATH_CORE_IMG . 'default.svg') ?>">
			</div>
		</div>
	</div>
</form>

<script>
(function () {
	var csrf = <?php echo json_encode($security->getTokenCSRF()) ?>;
	var adminRoot = <?php echo json_encode(HTML_PATH_ADMIN_ROOT) ?>;
	var defaultLogo = <?php echo json_encode(HTML_PATH_CORE_IMG . 'default.svg') ?>;
	var input = document.getElementById('jssiteLogoInputFile');
	var preview = document.getElementById('jssiteLogoPreview');
	input.addEventListener('change', function () {
		if (!input.files.length) { return; }
		var data = new FormData();
		data.append('tokenCSRF', csrf);
		data.append('inputFile', input.files[0]);
		fetch(adminRoot + 'ajax/logo-upload', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res.status === 0) { preview.src = res.absoluteURL + '?t=' + Date.now(); }
				else { showAlert(res.message, 'fail'); }
			});
	});
	document.getElementById('jsbuttonRemoveLogo').addEventListener('click', function () {
		var data = new FormData();
		data.append('tokenCSRF', csrf);
		fetch(adminRoot + 'ajax/logo-remove', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res.status === 0) { preview.src = defaultLogo; input.value = ''; }
				else { showAlert(res.message, 'fail'); }
			});
	});
})();
</script>
