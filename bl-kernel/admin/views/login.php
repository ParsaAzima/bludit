<?php defined('BLUDIT') or die('Bludit CMS.'); ?>

<div class="mb-6 flex flex-col items-center gap-3 text-center">
	<div class="flex size-11 items-center justify-center rounded-xl bg-primary shadow-sm">
		<img src="<?php echo HTML_PATH_CORE_IMG ?>logo.svg" alt="Bludit" width="24" height="24" class="brightness-0 invert">
	</div>
	<div class="space-y-1">
		<h1 class="text-xl font-semibold tracking-tight"><?php echo (defined('BLUDIT_PRO') ? ui_e($site->title()) : 'BLUDIT') ?></h1>
		<p class="text-sm text-muted-foreground"><?php $L->p('Login') ?></p>
	</div>
</div>

<form method="post" class="space-y-4" autocomplete="off">
	<input type="hidden" name="tokenCSRF" value="<?php echo ui_e($security->getTokenCSRF()) ?>">

	<div class="grid gap-2">
		<label class="ui-label" for="jsusername"><?php $L->p('Username') ?></label>
		<input type="text" id="jsusername" name="username" class="ui-input h-10" dir="auto" autocapitalize="none" autocorrect="off" spellcheck="false" value="<?php echo isset($_POST['username']) ? ui_e(Sanitize::html($_POST['username'])) : '' ?>" autocomplete="username" autofocus required>
	</div>

	<div class="grid gap-2">
		<label class="ui-label" for="jspassword"><?php $L->p('Password') ?></label>
		<div class="relative">
			<input type="password" id="jspassword" name="password" class="ui-input h-10 pe-10" autocomplete="current-password" required>
			<button type="button" id="jspasswordToggle" class="absolute end-1 top-1/2 flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground hover:bg-accent" aria-label="<?php echo ui_e($L->g('Show password')) ?>">
				<span class="fa fa-eye"></span>
			</button>
		</div>
	</div>

	<div class="flex items-center justify-between gap-3">
		<label class="flex items-center gap-2 text-sm text-muted-foreground" for="jsremember">
			<input type="checkbox" id="jsremember" name="remember" value="true" class="size-4 rounded border-input accent-primary">
			<?php $L->p('Remember me') ?>
		</label>
	</div>

	<button type="submit" class="ui-btn ui-btn-primary h-10 w-full" name="save">
		<span><?php $L->p('Login') ?></span>
		<span class="fa fa-arrow-right rtl:rotate-180"></span>
	</button>
</form>

<script>
(function () {
	var input = document.getElementById('jspassword');
	var button = document.getElementById('jspasswordToggle');
	if (!input || !button) { return; }
	button.addEventListener('click', function () {
		var show = input.type === 'password';
		input.type = show ? 'text' : 'password';
		button.innerHTML = show ? '<span class="fa fa-eye-slash"></span>' : '<span class="fa fa-eye"></span>';
		button.setAttribute('aria-label', show ? <?php echo json_encode($L->g('Hide password'), JSON_HEX_TAG | JSON_HEX_AMP) ?> : <?php echo json_encode($L->g('Show password'), JSON_HEX_TAG | JSON_HEX_AMP) ?>);
	});
})();
</script>
