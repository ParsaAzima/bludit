<!DOCTYPE html>
<html lang="<?php echo ui_e(str_replace('_', '-', $L->currentLanguage())) ?>" dir="<?php echo ui_e($L->direction()) ?>" data-admin-color-mode="<?php echo ui_e($site->adminColorMode()) ?>">
<head>
	<title><?php echo (defined('BLUDIT_PRO') ? ui_e($site->title()) : 'BLUDIT') ?> - <?php $L->p('Login') ?></title>
	<meta charset="<?php echo CHARSET ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<meta name="robots" content="noindex,nofollow">
	<link rel="shortcut icon" type="image/x-icon" href="<?php echo HTML_PATH_CORE_IMG . 'favicon.png?version=' . BLUDIT_VERSION ?>">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
	<?php echo Theme::cssLineAwesome(); ?>
	<link rel="stylesheet" href="<?php echo HTML_PATH_ADMIN_THEME ?>assets/app.css?version=<?php echo BLUDIT_VERSION ?>">
	<?php echo Theme::jquery(); ?>
	<script>
	(function () {
		try {
			var pref = localStorage.getItem('bluditAdminTheme');
			var mode = <?php echo json_encode($site->adminColorMode()) ?>;
			var dark = (pref === 'dark') || ((pref === 'system' || !pref) && mode === 'dark');
			if (!pref && mode === 'system') {
				dark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
			}
			if (dark) { document.documentElement.classList.add('dark'); }
			document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
		} catch (error) {}
	})();
	</script>
	<?php Theme::plugins('loginHead') ?>
</head>
<body class="relative flex min-h-svh items-center justify-center overflow-hidden bg-background p-4">
	<div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,var(--muted),transparent_60%)]"></div>
	<?php Theme::plugins('loginBodyBegin') ?>

	<div class="w-full max-w-sm">
		<?php if (Alert::defined()): ?>
		<div class="alert <?php echo (Alert::status() == ALERT_STATUS_FAIL) ? 'alert-danger' : 'alert-success' ?> mb-4" role="alert">
			<?php echo Alert::get() ?>
		</div>
		<?php endif; ?>

		<div class="ui-card gap-0 p-6 shadow-lg">
			<?php
			if (Sanitize::pathFile(PATH_ADMIN_VIEWS, $layout['view'] . '.php')) {
				include(PATH_ADMIN_VIEWS . $layout['view'] . '.php');
			}
			?>
		</div>

		<p class="mt-6 text-center text-xs text-muted-foreground">Bludit <?php echo BLUDIT_VERSION ?></p>
	</div>

	<?php Theme::plugins('loginBodyEnd') ?>
</body>
</html>
