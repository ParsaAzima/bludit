<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Blocks'), '', ui_btn($L->g('Themes'), array('href' => HTML_PATH_ADMIN_ROOT . 'themes', 'icon' => 'arrow-left', 'variant' => 'outline', 'size' => 'sm')));
?>
<form method="post" id="jsform" class="space-y-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<?php $blockList = (isset($blocks) && is_object($blocks)) ? $blocks->getAll() : array(); ?>
	<?php foreach ($blockList as $block): ?>
	<div class="ui-card p-6">
		<h2 class="mb-1 text-base font-semibold"><?php echo ui_e($block->title()) ?></h2>
		<?php if (Text::isNotEmpty($block->description())): ?><p class="mb-4 text-sm text-muted-foreground"><?php echo ui_e($block->description()) ?></p><?php endif; ?>
		<div class="space-y-4">
			<?php
			echo ui_input(array('name' => 'key[]', 'label' => $L->g('Key'), 'value' => $block->key(), 'readonly' => true));
			echo ui_input(array('name' => 'title[]', 'label' => $L->g('title'), 'value' => $block->title()));
			echo ui_textarea(array('name' => 'value[]', 'label' => $L->g('Value'), 'value' => $block->value(), 'rows' => 5));
			?>
		</div>
	</div>
	<?php endforeach; ?>
	<div class="flex flex-wrap items-center gap-2">
		<?php echo ui_btn($L->g('Save'), array('name' => 'save', 'icon' => 'check')) ?>
		<?php echo ui_btn($L->g('Cancel'), array('href' => HTML_PATH_ADMIN_ROOT . 'themes', 'variant' => 'outline')) ?>
	</div>
</form>
