<?php defined('BLUDIT') or die('Bludit CMS.');

/*
 * shadcn admin theme helpers.
 * The visual language follows the shadcn-admin template (Tailwind CSS + shadcn tokens).
 */

function ui_e($value)
{
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function ui_icon($name, $class = '')
{
	return '<span class="fa fa-' . ui_e($name) . ($class !== '' ? ' ' . ui_e($class) : '') . '"></span>';
}

function ui_btn($label, $args = array())
{
	$variant = isset($args['variant']) ? $args['variant'] : 'primary';
	$size = isset($args['size']) ? $args['size'] : 'default';
	$class = 'ui-btn ui-btn-' . $variant;
	if ($size === 'sm') {
		$class .= ' h-8 px-3 text-xs gap-1.5';
	} elseif ($size === 'lg') {
		$class .= ' h-10 px-6';
	} elseif ($size === 'icon') {
		$class .= ' size-9';
	} else {
		$class .= ' h-9 px-4 py-2';
	}
	if (!empty($args['class'])) {
		$class .= ' ' . $args['class'];
	}
	$icon = !empty($args['icon']) ? ui_icon($args['icon']) : '';
	$attrs = '';
	if (!empty($args['href'])) {
		$attrs .= ' href="' . ui_e($args['href']) . '"';
		if (!empty($args['target'])) {
			$attrs .= ' target="' . ui_e($args['target']) . '" rel="noopener"';
		}
		$tag = 'a';
	} else {
		$tag = 'button';
		$attrs .= ' type="' . (isset($args['type']) ? ui_e($args['type']) : 'submit') . '"';
		if (!empty($args['name'])) {
			$attrs .= ' name="' . ui_e($args['name']) . '"';
		}
	}
	if (!empty($args['id'])) {
		$attrs .= ' id="' . ui_e($args['id']) . '"';
	}
	if (!empty($args['title'])) {
		$attrs .= ' title="' . ui_e($args['title']) . '"';
	}
	if (!empty($args['onclick'])) {
		$attrs .= ' onclick="' . ui_e($args['onclick']) . '"';
	}
	if (!empty($args['data'])) {
		foreach ($args['data'] as $key => $value) {
			$attrs .= ' data-' . ui_e($key) . '="' . ui_e($value) . '"';
		}
	}
	return '<' . $tag . ' class="' . ui_e($class) . '"' . $attrs . '>' . $icon . '<span>' . $label . '</span></' . $tag . '>';
}

function ui_badge($label, $variant = 'secondary')
{
	$classes = array(
		'default' => 'border-transparent bg-primary text-primary-foreground',
		'secondary' => 'border-transparent bg-secondary text-secondary-foreground',
		'outline' => 'text-foreground',
		'success' => 'border-transparent bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
		'warning' => 'border-transparent bg-amber-500/15 text-amber-700 dark:text-amber-300',
		'destructive' => 'border-transparent bg-destructive/15 text-destructive dark:text-red-300',
		'info' => 'border-transparent bg-sky-500/15 text-sky-700 dark:text-sky-300',
		'muted' => 'border-transparent bg-muted text-muted-foreground'
	);
	$class = isset($classes[$variant]) ? $classes[$variant] : $classes['secondary'];
	return '<span class="ui-badge ' . $class . '">' . $label . '</span>';
}

function ui_page_header($title, $description = '', $actions = '')
{
	$html = '<div class="mb-6 flex flex-wrap items-start justify-between gap-3">';
	$html .= '<div class="space-y-1"><h1 class="text-2xl font-semibold tracking-tight">' . ui_e($title) . '</h1>';
	if ($description !== '') {
		$html .= '<p class="text-sm text-muted-foreground">' . $description . '</p>';
	}
	$html .= '</div>';
	if ($actions !== '') {
		$html .= '<div class="flex flex-wrap items-center gap-2">' . $actions . '</div>';
	}
	$html .= '</div>';
	return $html;
}

function ui_field($label, $control, $tip = '', $for = '')
{
	$html = '<div class="grid gap-2">';
	if ($label !== '') {
		$html .= '<label class="ui-label"' . ($for !== '' ? ' for="' . ui_e($for) . '"' : '') . '>' . $label . '</label>';
	}
	$html .= $control;
	if ($tip !== '') {
		$html .= '<p class="text-xs text-muted-foreground">' . $tip . '</p>';
	}
	$html .= '</div>';
	return $html;
}

function ui_input($args)
{
	$name = isset($args['name']) ? $args['name'] : '';
	$id = isset($args['id']) ? $args['id'] : 'js' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
	$type = isset($args['type']) ? $args['type'] : 'text';
	$value = isset($args['value']) ? $args['value'] : '';
	$attrs = ' class="ui-input' . (!empty($args['class']) ? ' ' . ui_e($args['class']) : '') . '"';
	$attrs .= ' id="' . ui_e($id) . '"';
	if ($name !== '') {
		$attrs .= ' name="' . ui_e($name) . '"';
	}
	$attrs .= ' type="' . ui_e($type) . '" value="' . ui_e($value) . '"';
	if (isset($args['placeholder'])) {
		$attrs .= ' placeholder="' . ui_e($args['placeholder']) . '"';
	}
	if (!empty($args['disabled'])) {
		$attrs .= ' disabled';
	}
	if (!empty($args['readonly'])) {
		$attrs .= ' readonly';
	}
	if (!empty($args['required'])) {
		$attrs .= ' required';
	}
	if (empty($args['noAutocomplete'])) {
		$attrs .= ' autocomplete="off"';
	}
	if (isset($args['dir'])) {
		$attrs .= ' dir="' . ui_e($args['dir']) . '"';
	}
	$control = '<input' . $attrs . '>';
	return ui_field(isset($args['label']) ? $args['label'] : '', $control, isset($args['tip']) ? $args['tip'] : '', $id);
}

function ui_textarea($args)
{
	$name = isset($args['name']) ? $args['name'] : '';
	$id = isset($args['id']) ? $args['id'] : 'js' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
	$value = isset($args['value']) ? $args['value'] : '';
	$rows = isset($args['rows']) ? (int) $args['rows'] : 4;
	$attrs = ' class="ui-input' . (!empty($args['class']) ? ' ' . ui_e($args['class']) : '') . '"';
	$attrs .= ' id="' . ui_e($id) . '"';
	if ($name !== '') {
		$attrs .= ' name="' . ui_e($name) . '"';
	}
	$attrs .= ' rows="' . $rows . '"';
	if (isset($args['placeholder'])) {
		$attrs .= ' placeholder="' . ui_e($args['placeholder']) . '"';
	}
	if (!empty($args['disabled'])) {
		$attrs .= ' disabled';
	}
	if (!empty($args['readonly'])) {
		$attrs .= ' readonly';
	}
	if (!empty($args['required'])) {
		$attrs .= ' required';
	}
	$control = '<textarea' . $attrs . '>' . ui_e($value) . '</textarea>';
	return ui_field(isset($args['label']) ? $args['label'] : '', $control, isset($args['tip']) ? $args['tip'] : '', $id);
}

function ui_select($args)
{
	$name = isset($args['name']) ? $args['name'] : '';
	$id = isset($args['id']) ? $args['id'] : 'js' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
	$options = isset($args['options']) && is_array($args['options']) ? $args['options'] : array();
	$selected = isset($args['selected']) ? $args['selected'] : '';
	$attrs = ' class="ui-input' . (!empty($args['class']) ? ' ' . ui_e($args['class']) : '') . '"';
	$attrs .= ' id="' . ui_e($id) . '"';
	if ($name !== '') {
		$attrs .= ' name="' . ui_e($name) . '"';
	}
	if (!empty($args['disabled'])) {
		$attrs .= ' disabled';
	}
	$html = '<select' . $attrs . '>';
	if (isset($args['emptyOption'])) {
		$html .= '<option value="">' . ui_e($args['emptyOption']) . '</option>';
	}
	foreach ($options as $key => $label) {
		$isSelected = ((string) $key === (string) $selected) ? ' selected' : '';
		$html .= '<option value="' . ui_e($key) . '"' . $isSelected . '>' . ui_e($label) . '</option>';
	}
	$html .= '</select>';
	return ui_field(isset($args['label']) ? $args['label'] : '', $html, isset($args['tip']) ? $args['tip'] : '', $id);
}

function ui_checkbox($args)
{
	$name = isset($args['name']) ? $args['name'] : '';
	$id = isset($args['id']) ? $args['id'] : 'js' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
	$value = isset($args['value']) ? $args['value'] : '1';
	$checked = !empty($args['checked']) ? ' checked' : '';
	$label = isset($args['label']) ? $args['label'] : '';
	$desc = isset($args['description']) ? $args['description'] : '';
	$tip = isset($args['tip']) ? $args['tip'] : '';
	$html = '<div class="flex items-start gap-3">';
	$html .= '<input type="checkbox" class="mt-0.5 size-4 rounded border-input accent-primary" id="' . ui_e($id) . '" name="' . ui_e($name) . '" value="' . ui_e($value) . '"' . $checked . '>';
	$html .= '<div class="grid gap-1 leading-none"><label class="text-sm font-medium" for="' . ui_e($id) . '">' . $label . '</label>';
	if ($desc !== '') {
		$html .= '<p class="text-xs text-muted-foreground">' . $desc . '</p>';
	}
	if ($tip !== '') {
		$html .= '<p class="text-xs text-muted-foreground">' . $tip . '</p>';
	}
	$html .= '</div></div>';
	return $html;
}

function ui_hidden($name, $value)
{
	return '<input type="hidden" name="' . ui_e($name) . '" value="' . ui_e($value) . '">';
}

function ui_alert($text, $variant = 'info')
{
	return '<div class="alert alert-' . ui_e($variant) . '">' . $text . '</div>';
}

function ui_empty($text)
{
	return '<div class="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">' . $text . '</div>';
}

function ui_status_badge($type, $label)
{
	$map = array(
		'published' => 'success',
		'sticky' => 'success',
		'static' => 'info',
		'scheduled' => 'warning',
		'draft' => 'muted',
		'autosave' => 'outline'
	);
	$variant = isset($map[$type]) ? $map[$type] : 'secondary';
	return ui_badge(ui_e($label), $variant);
}

/*
 * Bootstrap compatibility layer. Old admin views and plugins call these static
 * helpers; the output now uses the shadcn design system.
 */
class Bootstrap
{
	public static function pageTitle($args)
	{
		return ui_page_header(isset($args['title']) ? $args['title'] : '', '', '');
	}

	public static function link($args)
	{
		return ui_btn(isset($args['title']) ? $args['title'] : '', array(
			'href' => isset($args['href']) ? $args['href'] : '#',
			'icon' => isset($args['icon']) ? $args['icon'] : '',
			'variant' => 'outline',
			'size' => 'sm',
			'target' => isset($args['target']) ? $args['target'] : ''
		)) . ' ';
	}

	public static function formOpen($args)
	{
		$id = !empty($args['id']) ? ' id="' . ui_e($args['id']) . '"' : '';
		$class = !empty($args['class']) ? ' ' . ui_e($args['class']) : '';
		$enctype = !empty($args['enctype']) ? ' enctype="' . ui_e($args['enctype']) . '"' : '';
		$action = !empty($args['action']) ? ' action="' . ui_e($args['action']) . '"' : '';
		$method = !empty($args['method']) ? ui_e($args['method']) : 'post';
		$style = !empty($args['style']) ? ' style="' . ui_e($args['style']) . '"' : '';
		return '<form class="space-y-6' . $class . '"' . $id . $enctype . $action . ' method="' . $method . '"' . $style . ' autocomplete="off">';
	}

	public static function formClose()
	{
		return '</form>';
	}

	public static function formTitle($args)
	{
		return '<h3 class="border-b pb-2 text-base font-semibold tracking-tight">' . (isset($args['title']) ? $args['title'] : '') . '</h3>';
	}

	public static function formInputText($args)
	{
		return ui_input($args);
	}

	public static function formInputTextBlock($args)
	{
		return ui_input($args);
	}

	public static function formTextarea($args)
	{
		return ui_textarea($args);
	}

	public static function formTextareaBlock($args)
	{
		return ui_textarea($args);
	}

	public static function formSelect($args)
	{
		return ui_select($args);
	}

	public static function formSelectBlock($args)
	{
		return ui_select($args);
	}

	public static function formCheckbox($args)
	{
		$args['label'] = isset($args['label']) && $args['label'] !== '' ? $args['label'] : (isset($args['labelForCheckbox']) ? $args['labelForCheckbox'] : '');
		$args['description'] = isset($args['labelForCheckbox']) && isset($args['label']) && $args['label'] !== '' ? $args['labelForCheckbox'] : '';
		return ui_checkbox($args);
	}

	public static function formInputHidden($args)
	{
		return ui_hidden(isset($args['name']) ? $args['name'] : '', isset($args['value']) ? $args['value'] : '');
	}

	public static function formInputFile($args)
	{
		$name = isset($args['name']) ? $args['name'] : '';
		$id = !empty($args['id']) ? $args['id'] : 'js' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);
		$control = '<input type="file" class="ui-input py-1.5 file:me-3 file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1 file:text-xs file:font-medium file:text-secondary-foreground" id="' . ui_e($id) . '" name="' . ui_e($name) . '">';
		return ui_field(isset($args['label']) ? $args['label'] : '', $control, '', $id);
	}

	public static function alert($args)
	{
		$class = isset($args['class']) ? $args['class'] : 'alert-info';
		$variant = 'info';
		if (strpos($class, 'danger') !== false) {
			$variant = 'danger';
		} elseif (strpos($class, 'warning') !== false) {
			$variant = 'warning';
		} elseif (strpos($class, 'success') !== false) {
			$variant = 'success';
		}
		return ui_alert(isset($args['text']) ? $args['text'] : '', $variant);
	}

	public static function modal($args)
	{
		$id = isset($args['modalId']) ? $args['modalId'] : 'jsmodal';
		$title = isset($args['modalTitle']) ? $args['modalTitle'] : '';
		$text = isset($args['modalText']) ? $args['modalText'] : '';
		$primary = isset($args['buttonPrimary']) ? $args['buttonPrimary'] : '';
		$primaryClass = isset($args['buttonPrimaryClass']) ? $args['buttonPrimaryClass'] : 'btn-primary';
		$secondary = isset($args['buttonSecondary']) ? $args['buttonSecondary'] : '';
		$secondaryClass = isset($args['buttonSecondaryClass']) ? $args['buttonSecondaryClass'] : 'btn-secondary';
		$html = '<div id="' . ui_e($id) . '" class="ui-modal" role="dialog" aria-modal="true">';
		$html .= '<div class="ui-modal-backdrop" data-bs-dismiss="modal"></div>';
		$html .= '<div class="ui-modal-panel">';
		$html .= '<h3 class="text-lg font-semibold">' . $title . '</h3>';
		$html .= '<p class="mt-2 text-sm text-muted-foreground">' . $text . '</p>';
		$html .= '<div class="mt-5 flex justify-end gap-2">';
		if ($secondary !== '') {
			$html .= '<button type="button" class="ui-btn ' . ($secondaryClass === 'btn-link' ? 'ui-btn-ghost h-9 px-4' : 'ui-btn-secondary h-9 px-4') . '" data-bs-dismiss="modal">' . $secondary . '</button>';
		}
		if ($primary !== '') {
			$btnVariant = 'ui-btn-primary';
			if (strpos($primaryClass, 'danger') !== false) {
				$btnVariant = 'ui-btn-destructive';
			}
			$html .= '<button type="button" class="ui-btn ' . $btnVariant . ' h-9 px-4 ' . ui_e($primaryClass) . '">' . $primary . '</button>';
		}
		$html .= '</div></div></div>';
		return $html;
	}
}
