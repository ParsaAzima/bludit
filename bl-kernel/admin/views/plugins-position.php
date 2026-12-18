<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Plugins position'), $L->g('Drag and Drop to sort the plugins'));
?>
<form method="post" id="jsform" class="ui-card max-w-2xl p-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<input type="hidden" name="plugin-list" id="jsplugin-list" value="">
	<ul class="list-group-sortable space-y-2">
		<?php foreach ($plugins['siteSidebar'] as $Plugin): ?>
		<li class="flex cursor-move items-center gap-3 rounded-lg border bg-card px-4 py-3 text-sm shadow-xs" data-plugin="<?php echo ui_e($Plugin->className()) ?>">
			<span class="fa fa-arrows-v text-muted-foreground"></span>
			<span class="font-medium"><?php echo ui_e($Plugin->name()) ?></span>
		</li>
		<?php endforeach; ?>
	</ul>
	<div class="mt-5 flex flex-wrap items-center gap-2">
		<button type="button" class="ui-btn ui-btn-primary h-9 px-4 jsbuttonSave" name="save"><span class="fa fa-check"></span><span><?php $L->p('Save') ?></span></button>
		<?php echo ui_btn($L->g('Cancel'), array('href' => HTML_PATH_ADMIN_ROOT . 'plugins', 'variant' => 'outline')) ?>
	</div>
</form>
<script src="<?php echo HTML_PATH_CORE_JS ?>jquery.sortable.min.js"></script>
<script>
$(document).ready(function () {
	$('.list-group-sortable').sortable({ placeholderClass: 'list-group-item' });
	$('.jsbuttonSave').on('click', function () {
		var list = [];
		$('li[data-plugin]').each(function () { list.push($(this).attr('data-plugin')); });
		$('#jsplugin-list').val(list.join(','));
		$('#jsform').submit();
	});
});
</script>
