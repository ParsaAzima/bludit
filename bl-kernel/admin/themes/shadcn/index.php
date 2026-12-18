<?php defined('BLUDIT') or die('Bludit CMS.');
$colorMode = $site->adminColorMode();
$username = $login->username();
$role = $login->role();
$roleLabels = array('admin' => $L->g('Administrator'), 'editor' => $L->g('Editor'), 'author' => $L->g('Author'));
$roleLabel = isset($roleLabels[$role]) ? $roleLabels[$role] : $role;
?>
<!DOCTYPE html>
<html lang="<?php echo ui_e(str_replace('_', '-', $L->currentLanguage())) ?>" dir="<?php echo ui_e($L->direction()) ?>" data-admin-color-mode="<?php echo ui_e($colorMode) ?>" class="scroll-smooth">
<head>
	<title><?php echo ui_e($layout['title']) ?></title>
	<meta charset="<?php echo CHARSET ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<meta name="robots" content="noindex,nofollow">
	<meta name="generator" content="Bludit">
	<link rel="shortcut icon" type="image/x-icon" href="<?php echo HTML_PATH_CORE_IMG . 'favicon.png?version=' . BLUDIT_VERSION ?>">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
	<?php echo Theme::cssLineAwesome(); ?>
	<link rel="stylesheet" href="<?php echo HTML_PATH_ADMIN_THEME ?>assets/app.css?version=<?php echo BLUDIT_VERSION ?>">
	<?php echo Theme::jquery(); ?>
	<script charset="utf-8">
		<?php include(PATH_CORE_JS . 'variables.php'); ?>
	</script>
	<script>
	(function () {
		try {
			var pref = localStorage.getItem('bluditAdminTheme');
			var mode = <?php echo json_encode($colorMode) ?>;
			var dark = (pref === 'dark') || ((pref === 'system' || !pref) && mode === 'dark');
			if (!pref && mode === 'system') {
				dark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
			}
			if (dark) { document.documentElement.classList.add('dark'); }
			document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
		} catch (error) {}
	})();
	</script>
	<?php Theme::plugins('adminHead') ?>
</head>
<body class="min-h-svh bg-background text-foreground">
<?php Theme::plugins('adminBodyBegin') ?>

<div id="sidebarOverlay" class="sidebar-overlay" data-sidebar-close></div>
<aside id="sidebar" class="sidebar-shell">
	<?php include('html/sidebar.php'); ?>
</aside>

<div class="min-h-svh lg:ps-64">
	<header class="sticky top-0 z-20 flex h-14 items-center gap-2 border-b bg-background/85 px-4 backdrop-blur lg:px-6">
		<button type="button" class="ui-btn ui-btn-ghost size-9 lg:hidden" data-sidebar-toggle aria-label="Menu">
			<span class="fa fa-bars"></span>
		</button>

		<?php include('html/quick-search.php'); ?>

		<div class="ms-auto flex items-center gap-1">
			<button type="button" class="ui-btn ui-btn-ghost size-9" id="themeToggle" title="Theme">
				<span class="fa fa-sun-o dark:hidden"></span>
				<span class="fa fa-moon-o hidden dark:inline"></span>
			</button>

			<div class="relative">
				<button type="button" class="ui-btn ui-btn-ghost h-9 gap-2 px-2" data-menu-toggle="userMenu">
					<span class="flex size-7 items-center justify-center rounded-full bg-primary text-xs font-semibold text-primary-foreground"><?php echo ui_e(strtoupper(substr($username, 0, 1))) ?></span>
					<span class="hidden text-sm font-medium sm:inline"><?php echo ui_e($username) ?></span>
					<span class="fa fa-chevron-down text-[10px] text-muted-foreground"></span>
				</button>
				<div id="userMenu" class="ui-menu end-0 mt-1 w-52">
					<div class="border-b px-2 py-2">
						<p class="text-sm font-medium"><?php echo ui_e($username) ?></p>
						<p class="text-xs text-muted-foreground"><?php echo ui_e($roleLabel) ?></p>
					</div>
					<a class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-accent" href="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-user/' . ui_e($username) ?>"><span class="fa fa-user text-muted-foreground"></span><?php $L->p('Profile') ?></a>
					<a class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm hover:bg-accent" target="_blank" href="<?php echo HTML_PATH_ROOT ?>"><span class="fa fa-home text-muted-foreground"></span><?php $L->p('Website') ?></a>
					<div class="my-1 border-t"></div>
					<button type="submit" form="jsformLogout" class="flex w-full items-center gap-2 rounded-sm px-2 py-1.5 text-sm text-destructive hover:bg-destructive/10"><span class="fa fa-sign-out"></span><?php $L->p('Logout') ?></button>
				</div>
			</div>
		</div>
	</header>

	<main class="mx-auto w-full max-w-[1400px] p-4 lg:p-6">
		<?php
		if (Sanitize::pathFile(PATH_ADMIN_VIEWS, $layout['view'] . '.php')) {
			include(PATH_ADMIN_VIEWS . $layout['view'] . '.php');
		} elseif ($layout['plugin'] && method_exists($layout['plugin'], 'adminView')) {
			echo $layout['plugin']->adminView();
		} else {
			echo ui_page_header($L->g('Page not found'), $L->g('Choose a page from the sidebar.'));
		}
		?>
	</main>
</div>

<form id="jsformLogout" method="post" action="<?php echo HTML_PATH_ADMIN_ROOT . 'logout' ?>" class="hidden">
	<input type="hidden" name="tokenCSRF" value="<?php echo $security->getTokenCSRF() ?>">
</form>

<div id="toast" class="fixed bottom-4 end-4 z-[60] hidden max-w-sm rounded-lg border bg-popover p-4 text-sm text-popover-foreground shadow-lg" role="status"></div>

<?php include('html/alert.php'); ?>

<script charset="utf-8">
	<?php include(PATH_CORE_JS . 'bludit-ajax.php'); ?>
</script>
<script src="<?php echo HTML_PATH_ADMIN_THEME ?>assets/app.js?version=<?php echo BLUDIT_VERSION ?>"></script>
<?php Theme::plugins('adminBodyEnd') ?>
</body>
</html>
