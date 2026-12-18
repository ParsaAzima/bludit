<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Add a new user'));
?>
<form method="post" class="ui-card max-w-2xl p-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<?php
	echo ui_input(array(
		'name' => 'new_username',
		'label' => $L->g('Username'),
		'value' => isset($_POST['new_username']) ? Sanitize::html($_POST['new_username']) : '',
		'required' => true
	));
	echo ui_input(array(
		'name' => 'nickname',
		'label' => $L->g('Nickname'),
		'value' => isset($_POST['nickname']) ? Sanitize::html($_POST['nickname']) : '',
		'tip' => $L->g('The nickname is almost used in the themes to display the author of the content')
	));
	echo ui_input(array(
		'name' => 'new_password',
		'type' => 'password',
		'label' => $L->g('Password'),
		'required' => true,
		'noAutocomplete' => true
	));
	echo ui_input(array(
		'name' => 'confirm_password',
		'type' => 'password',
		'label' => $L->g('Confirm Password'),
		'required' => true,
		'noAutocomplete' => true
	));
	echo ui_select(array(
		'name' => 'role',
		'label' => $L->g('Role'),
		'options' => array('author' => $L->g('Author'), 'editor' => $L->g('Editor'), 'admin' => $L->g('Administrator')),
		'selected' => 'author',
		'tip' => $L->g('author-can-write-and-edit-their-own-content')
	));
	echo ui_input(array(
		'name' => 'email',
		'type' => 'email',
		'label' => $L->g('Email'),
		'value' => isset($_POST['email']) ? Sanitize::html($_POST['email']) : ''
	));
	?>
	<div class="flex flex-wrap items-center gap-2">
		<?php echo ui_btn($L->g('Save'), array('name' => 'save', 'icon' => 'check')) ?>
		<?php echo ui_btn($L->g('Cancel'), array('href' => HTML_PATH_ADMIN_ROOT . 'users', 'variant' => 'outline')) ?>
	</div>
</form>
