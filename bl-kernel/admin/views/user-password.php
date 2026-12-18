<?php defined('BLUDIT') or die('Bludit CMS.');

echo ui_page_header($L->g('Change password'), ui_e($user->username()));
?>
<form method="post" class="ui-card max-w-2xl p-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<input type="hidden" name="username" value="<?php echo ui_e($user->username()) ?>">
	<?php
	echo ui_input(array('name' => 'usernameDisabled', 'label' => $L->g('Username'), 'value' => $user->username(), 'disabled' => true));
	if ($login->username() === $user->username()) {
		echo ui_input(array('name' => 'currentPassword', 'type' => 'password', 'label' => $L->g('Current password'), 'noAutocomplete' => true));
	}
	echo ui_input(array('name' => 'newPassword', 'type' => 'password', 'label' => $L->g('New password'), 'noAutocomplete' => true, 'required' => true));
	echo ui_input(array('name' => 'confirmPassword', 'type' => 'password', 'label' => $L->g('Confirm new password'), 'noAutocomplete' => true, 'required' => true));
	?>
	<div class="flex flex-wrap items-center gap-2">
		<?php echo ui_btn($L->g('Save'), array('name' => 'save', 'icon' => 'check')) ?>
		<?php echo ui_btn($L->g('Cancel'), array('href' => HTML_PATH_ADMIN_ROOT . 'edit-user/' . ui_e($user->username()), 'variant' => 'outline')) ?>
	</div>
</form>
