<?php defined('BLUDIT') or die('Bludit CMS.');
$sidebarSlug = $layout['slug'];
$sidebarIsProfile = in_array($sidebarSlug, array('edit-user', 'user-password')) && ($layout['parameters'] === $login->username());
$isAdmin = checkRole(array('admin'), false);
$isEditor = checkRole(array('admin', 'editor'), false) || $login->role() === 'author';
$sections = array(
	'dashboard' => array('dashboard'),
	'website' => array(),
	'new-content' => array('new-content'),
	'content' => array('content', 'edit-content'),
	'categories' => array('categories', 'new-category', 'edit-category'),
	'media' => array('media'),
	'revisions' => array('revisions'),
	'fields' => array('fields'),
	'posttypes' => array('posttypes'),
	'seo' => array('seo'),
	'languages' => array('languages'),
	'users' => $sidebarIsProfile ? array() : array('users', 'new-user', 'edit-user', 'user-password'),
	'settings' => array('settings'),
	'plugins' => array('plugins', 'plugins-position', 'configure-plugin', 'add-plugin'),
	'themes' => array('themes'),
	'profile' => $sidebarIsProfile ? array($sidebarSlug) : array()
);
$isActive = function ($key) use ($sidebarSlug, $sections) {
	$list = isset($sections[$key]) ? $sections[$key] : array();
	return in_array($sidebarSlug, $list) ? 'bg-sidebar-accent text-sidebar-accent-foreground font-medium' : 'text-muted-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground';
};
$nav = function ($key, $label, $icon, $href, $extra = '') use ($isActive) {
	return '<a class="flex items-center gap-3 rounded-md px-2.5 py-2 text-sm transition-colors ' . $isActive($key) . '" href="' . $href . '"' . $extra . '><span class="fa fa-' . $icon . ' w-4 text-center text-[15px]"></span><span>' . $label . '</span></a>';
};
?>
<div class="flex h-full flex-col">
	<div class="flex h-14 items-center gap-2 border-b px-4">
		<div class="flex size-8 items-center justify-center rounded-lg bg-primary">
			<img src="<?php echo HTML_PATH_CORE_IMG ?>logo.svg" width="18" height="18" alt="Bludit" class="brightness-0 invert">
		</div>
		<div class="grid leading-tight">
			<span class="text-sm font-semibold"><?php echo defined('BLUDIT_PRO') ? 'BLUDIT PRO' : 'BLUDIT' ?></span>
			<span class="text-[11px] text-muted-foreground"><?php echo ui_e($site->title()) ?></span>
		</div>
	</div>

	<nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
		<div class="space-y-1">
			<p class="px-2.5 pb-1 text-xs font-medium text-muted-foreground"><?php $L->p('General') ?></p>
			<?php
			echo $nav('dashboard', $L->g('Dashboard'), 'dashboard', HTML_PATH_ADMIN_ROOT . 'dashboard');
			echo $nav('website', $L->g('Website'), 'home', HTML_PATH_ROOT, ' target="_blank"');
			echo $nav('new-content', $L->g('New content'), 'plus-circle', HTML_PATH_ADMIN_ROOT . 'new-content');
			?>
		</div>

		<?php if ($isEditor): ?>
		<div class="space-y-1">
			<p class="px-2.5 pb-1 text-xs font-medium text-muted-foreground"><?php $L->p('Manage') ?></p>
			<?php
			echo $nav('content', $L->g('Content'), 'archive', HTML_PATH_ADMIN_ROOT . 'content');
			if ($isAdmin) {
				echo $nav('categories', $L->g('Categories'), 'bookmark', HTML_PATH_ADMIN_ROOT . 'categories');
			}
			echo $nav('media', $L->g('Media library'), 'picture-o', HTML_PATH_ADMIN_ROOT . 'media');
			echo $nav('revisions', $L->g('Revisions'), 'history', HTML_PATH_ADMIN_ROOT . 'revisions');
			if ($isAdmin) {
				echo $nav('fields', $L->g('Custom fields'), 'sliders', HTML_PATH_ADMIN_ROOT . 'fields');
				echo $nav('posttypes', $L->g('Post types'), 'cubes', HTML_PATH_ADMIN_ROOT . 'posttypes');
			}
			if ($isAdmin) {
				echo $nav('users', $L->g('Users'), 'users', HTML_PATH_ADMIN_ROOT . 'users');
			}
			?>
		</div>
		<?php endif; ?>

		<?php if ($isAdmin): ?>
		<div class="space-y-1">
			<p class="px-2.5 pb-1 text-xs font-medium text-muted-foreground"><?php $L->p('Settings') ?></p>
			<?php
			echo $nav('settings', $L->g('General'), 'cog', HTML_PATH_ADMIN_ROOT . 'settings');
			echo $nav('seo', 'SEO', 'search', HTML_PATH_ADMIN_ROOT . 'seo');
			echo $nav('languages', $L->g('Languages'), 'globe', HTML_PATH_ADMIN_ROOT . 'languages');
			echo $nav('plugins', $L->g('Plugins'), 'puzzle-piece', HTML_PATH_ADMIN_ROOT . 'plugins');
			echo $nav('themes', $L->g('Themes'), 'desktop', HTML_PATH_ADMIN_ROOT . 'themes');
			?>
		</div>
		<?php endif; ?>

		<?php
		if (!empty($plugins['adminSidebar'])) {
			echo '<div class="space-y-1">';
			echo '<p class="px-2.5 pb-1 text-xs font-medium text-muted-foreground">' . $L->g('plugins') . '</p>';
			foreach ($plugins['adminSidebar'] as $pluginSidebar) {
				echo '<div class="[&_a]:flex [&_a]:items-center [&_a]:gap-3 [&_a]:rounded-md [&_a]:px-2.5 [&_a]:py-2 [&_a]:text-sm [&_a]:text-muted-foreground hover:[&_a]:bg-sidebar-accent">' . $pluginSidebar->adminSidebar() . '</div>';
			}
			echo '</div>';
		}
		?>
	</nav>

	<div class="border-t p-3">
		<a class="flex items-center gap-3 rounded-md px-2.5 py-2 text-sm text-muted-foreground transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground" href="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-user/' . ui_e($login->username()) ?>">
			<span class="fa fa-user w-4 text-center"></span>
			<span class="truncate"><?php echo ui_e($login->username()) ?></span>
		</a>
		<a class="mt-1 flex items-center gap-3 rounded-md px-2.5 py-2 text-sm text-muted-foreground transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground" target="_blank" href="https://www.bludit.com">
			<span class="fa fa-info-circle w-4 text-center"></span>
			<span>Bludit <?php echo BLUDIT_VERSION ?></span>
		</a>
	</div>
</div>
