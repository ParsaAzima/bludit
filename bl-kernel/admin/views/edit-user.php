<?php defined('BLUDIT') or die('Bludit CMS.');

$isAdmin = checkRole(array('admin'), false);
echo ui_page_header($L->g('Edit user'), ui_e($user->username()), ui_btn($L->g('Change password'), array('href' => HTML_PATH_ADMIN_ROOT . 'user-password/' . ui_e($user->username()), 'variant' => 'outline', 'size' => 'sm', 'icon' => 'key')));
?>
<form method="post" id="jsform" class="space-y-6">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">
	<input type="hidden" name="username" value="<?php echo ui_e($user->username()) ?>">

	<div class="flex flex-wrap items-center gap-2">
		<?php echo ui_btn($L->g('Save'), array('name' => 'save', 'icon' => 'check')) ?>
		<?php echo ui_btn($L->g('Cancel'), array('href' => HTML_PATH_ADMIN_ROOT . ($isAdmin ? 'users' : 'dashboard'), 'variant' => 'outline')) ?>
	</div>

	<div class="inline-flex flex-wrap rounded-lg bg-muted p-1" data-tab-group="user">
		<button type="button" class="ui-tab-trigger active rounded-md px-3 py-1.5 text-sm font-medium" data-tab="profile"><?php $L->p('Profile') ?></button>
		<button type="button" class="ui-tab-trigger rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground" data-tab="picture"><?php $L->p('Profile picture') ?></button>
		<button type="button" class="ui-tab-trigger rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground" data-tab="security"><?php $L->p('Security') ?></button>
		<button type="button" class="ui-tab-trigger rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground" data-tab="social"><?php $L->p('Social Networks') ?></button>
	</div>

	<div class="ui-card active p-6" data-tab-panel-group="user" data-tab-panel="profile">
		<div class="grid gap-5 md:grid-cols-2">
			<div class="md:col-span-2">
				<?php echo ui_input(array('name' => 'usernameDisabled', 'label' => $L->g('Username'), 'value' => $user->username(), 'disabled' => true)); ?>
			</div>
			<?php if ($isAdmin): ?>
			<div class="md:col-span-2">
				<?php echo ui_select(array('name' => 'role', 'label' => $L->g('Role'), 'options' => array('author' => $L->g('Author'), 'editor' => $L->g('Editor'), 'admin' => $L->g('Administrator')), 'selected' => $user->role(), 'tip' => $L->g('author-can-write-and-edit-their-own-content'))); ?>
			</div>
			<?php endif; ?>
			<?php
			echo ui_input(array('name' => 'email', 'type' => 'email', 'label' => $L->g('Email'), 'value' => $user->email()));
			echo ui_input(array('name' => 'nickname', 'label' => $L->g('Nickname'), 'value' => $user->nickname(), 'tip' => $L->g('The nickname is almost used in the themes to display the author of the content')));
			echo ui_input(array('name' => 'firstName', 'label' => $L->g('First Name'), 'value' => $user->firstName()));
			echo ui_input(array('name' => 'lastName', 'label' => $L->g('Last Name'), 'value' => $user->lastName()));
			echo ui_input(array('name' => 'website', 'label' => $L->g('Website'), 'value' => $user->website(), 'placeholder' => 'https://'));
			echo ui_input(array('name' => 'picture', 'label' => $L->g('Profile picture'), 'value' => $user->profilePicture(), 'noAutocomplete' => true));
			?>
			<div class="md:col-span-2">
				<?php echo ui_textarea(array('name' => 'description', 'label' => $L->g('Biography'), 'value' => $user->description(), 'rows' => 4, 'tip' => $L->g('a-short-text-about-the-user-some-themes-display-it-next-to-the-content'))); ?>
			</div>
		</div>
	</div>

	<div class="ui-card p-6" data-tab-panel-group="user" data-tab-panel="picture">
		<div class="grid items-start gap-6 md:grid-cols-[1fr_auto]">
			<div class="space-y-4">
				<div class="grid gap-2">
					<label class="ui-label" for="jsprofilePictureInputFile"><?php $L->p('Upload image') ?></label>
					<input type="file" id="jsprofilePictureInputFile" name="profilePictureInputFile" accept="image/*" class="ui-input py-1.5 file:me-3 file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1 file:text-xs file:font-medium">
				</div>
				<button type="button" id="jsbuttonRemovePicture" class="ui-btn ui-btn-outline h-9 px-4 <?php echo $user->profilePicture() ? '' : 'hidden' ?>"><span class="fa fa-trash"></span><span><?php $L->p('Remove profile picture') ?></span></button>
			</div>
			<div class="text-center">
				<img id="jsprofilePicturePreview" src="<?php echo ui_e($user->profilePicture() ? $user->profilePicture() . '?version=' . time() : HTML_PATH_CORE_IMG . 'default.svg') ?>" alt="<?php $L->p('Profile picture') ?>" class="size-40 rounded-full border bg-muted object-cover">
			</div>
		</div>
	</div>

	<div class="ui-card p-6" data-tab-panel-group="user" data-tab-panel="security">
		<div class="grid gap-5">
			<?php
			echo ui_input(array('name' => 'tokenAuth', 'label' => $L->g('Token'), 'value' => $user->tokenAuth(), 'disabled' => true, 'tip' => $L->g('this-token-is-similar-to-a-password-it-should-not-be-shared')));
			if ($isAdmin) {
				echo ui_input(array('name' => 'status', 'label' => $L->g('Current status'), 'value' => $user->enabled() ? $L->g('Enabled') : $L->g('Disabled'), 'disabled' => true, 'tip' => $user->enabled() ? '' : $L->g('To enable the user you must set a new password')));
				if ($user->enabled()) {
					echo '<div class="flex flex-wrap gap-2 border-t pt-4">';
					echo '<button type="submit" class="ui-btn ui-btn-outline h-9 px-4" name="disableUser"><span class="fa fa-ban"></span><span>' . $L->g('Disable user') . '</span></button>';
					echo '<button type="submit" class="ui-btn ui-btn-destructive h-9 px-4" name="deleteUserAndKeepContent" onclick="return confirm(' . ui_e(json_encode($L->g('Are you sure you want to delete this user?'))) . ')"><span class="fa fa-trash"></span><span>' . $L->g('Delete user and keep content') . '</span></button>';
					echo '<button type="submit" class="ui-btn ui-btn-destructive h-9 px-4" name="deleteUserAndDeleteContent" onclick="return confirm(' . ui_e(json_encode($L->g('Are you sure you want to delete this user and all their content?'))) . ')"><span class="fa fa-trash"></span><span>' . $L->g('Delete user and delete content') . '</span></button>';
					echo '</div>';
				}
			}
			?>
		</div>
	</div>

	<div class="ui-card p-6" data-tab-panel-group="user" data-tab-panel="social">
		<?php
		$socialNetworks = array(
			'twitter' => 'X', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'threads' => 'Threads',
			'bluesky' => 'Bluesky', 'mastodon' => 'Mastodon', 'linkedin' => 'LinkedIn', 'xing' => 'Xing',
			'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'twitch' => 'Twitch', 'reddit' => 'Reddit',
			'pinterest' => 'Pinterest', 'telegram' => 'Telegram', 'vk' => 'VK', 'github' => 'GitHub',
			'gitlab' => 'GitLab', 'codepen' => 'CodePen'
		);
		echo '<div class="grid gap-5 md:grid-cols-2">';
		foreach ($socialNetworks as $field => $label) {
			echo ui_input(array('name' => $field, 'label' => $label, 'value' => $user->getValue($field), 'placeholder' => 'https://'));
		}
		echo '</div>';
		?>
	</div>
</form>

<script>
(function () {
	var csrf = <?php echo json_encode($security->getTokenCSRF()) ?>;
	var username = <?php echo json_encode($user->username()) ?>;
	var adminRoot = <?php echo json_encode(HTML_PATH_ADMIN_ROOT) ?>;
	var defaultPic = <?php echo json_encode(HTML_PATH_CORE_IMG . 'default.svg') ?>;
	var input = document.getElementById('jsprofilePictureInputFile');
	var preview = document.getElementById('jsprofilePicturePreview');
	var removeBtn = document.getElementById('jsbuttonRemovePicture');

	input.addEventListener('change', function () {
		if (!input.files.length) { return; }
		var data = new FormData();
		data.append('tokenCSRF', csrf);
		data.append('username', username);
		data.append('profilePictureInputFile', input.files[0]);
		fetch(adminRoot + 'ajax/profile-picture-upload', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res.status === 0) {
					preview.src = res.absoluteURL + '?t=' + Date.now();
					removeBtn.classList.remove('hidden');
				} else { showAlert(res.message, 'fail'); }
			});
	});
	removeBtn.addEventListener('click', function () {
		var data = new FormData();
		data.append('tokenCSRF', csrf);
		data.append('username', username);
		fetch(adminRoot + 'ajax/profile-picture-remove', { method: 'POST', body: data, credentials: 'same-origin' })
			.then(function (r) { return r.json(); })
			.then(function (res) {
				if (res.status === 0) {
					preview.src = defaultPic;
					input.value = '';
					removeBtn.classList.add('hidden');
				} else { showAlert(res.message, 'fail'); }
			});
	});
})();
</script>
