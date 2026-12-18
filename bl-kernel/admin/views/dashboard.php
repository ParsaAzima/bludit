<?php defined('BLUDIT') or die('Bludit CMS.');

$username = $login->username();
$name = '';
try {
	$user = new User($username);
	$name = $user->nickname() ? $user->nickname() : $user->firstName();
} catch (Exception $e) {
	$name = $username;
}

$isAuthor = checkRole(array('author'), false);
$isAdmin = checkRole(array('admin'), false);

$countPublished = 0;
$countDrafts = 0;
$countScheduled = 0;
$recentContent = array();
foreach ($pages->db as $pageKey => $fields) {
	if ($fields['type'] === 'autosave') {
		continue;
	}
	if ($isAuthor && $fields['username'] !== $username) {
		continue;
	}
	if ($fields['type'] === 'published' || $fields['type'] === 'sticky') {
		$countPublished++;
	} elseif ($fields['type'] === 'draft') {
		$countDrafts++;
	} elseif ($fields['type'] === 'scheduled') {
		$countScheduled++;
	}
	$recentContent[$pageKey] = empty($fields['dateModified']) ? $fields['date'] : $fields['dateModified'];
}
arsort($recentContent);
$recentContent = array_slice($recentContent, 0, 8, true);

$mediaStats = array('files' => 0, 'bytes' => 0);
$revisionCount = 0;
try {
	$mediaStats = app('media')->stats();
	$revisionCount = app('revisions')->count();
} catch (Throwable $e) {
	// Migrations not applied yet
}

// Visits Stats plugin
$visitsStats = getPlugin('pluginVisitsStats');
$showVisits = ($visitsStats && $visitsStats->installed());
if ($showVisits) {
	$currentDate = Date::current('Y-m-d');
	$visitsToday = $visitsStats->visits($currentDate);
	$uniqueVisitors = $visitsStats->uniqueVisitors($currentDate);
	$weekData = $visitsStats->getLastDaysData(7);
	$weekMax = max(1, max($weekData['visits']));
}

$showCategories = pluginActivated('pluginCategories');
$showTags = pluginActivated('pluginTags');
$categoryCounts = array();
if ($showCategories) {
	foreach ($categories->db as $key => $fields) {
		$categoryCounts[$key] = count($fields['list']);
	}
	arsort($categoryCounts);
}
$tagCounts = array();
if ($showTags) {
	foreach ($tags->db as $key => $fields) {
		$tagCounts[$key] = count($fields['list']);
	}
	arsort($tagCounts);
}

$greeting = $name ? $L->g('welcome') . ', ' . $name : $L->g('welcome');
echo ui_page_header(ui_e($greeting), '', ui_btn($L->g('New content'), array('href' => HTML_PATH_ADMIN_ROOT . 'new-content', 'icon' => 'plus')));
?>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
	<a href="<?php echo HTML_PATH_ADMIN_ROOT . 'content' ?>" class="ui-card p-5 transition-colors hover:bg-accent/40">
		<div class="flex items-center justify-between">
			<p class="text-sm font-medium text-muted-foreground"><?php $L->p('Published') ?></p>
			<span class="fa fa-file-text-o text-muted-foreground"></span>
		</div>
		<p class="mt-2 text-3xl font-bold"><?php echo $countPublished ?></p>
		<p class="mt-1 text-xs text-muted-foreground"><?php echo $countDrafts . ' ' . $L->g('Drafts') . ' · ' . $countScheduled . ' ' . $L->g('Scheduled') ?></p>
	</a>
	<a href="<?php echo HTML_PATH_ADMIN_ROOT . 'media' ?>" class="ui-card p-5 transition-colors hover:bg-accent/40">
		<div class="flex items-center justify-between">
			<p class="text-sm font-medium text-muted-foreground"><?php $L->p('Media library') ?></p>
			<span class="fa fa-picture-o text-muted-foreground"></span>
		</div>
		<p class="mt-2 text-3xl font-bold"><?php echo (int) $mediaStats['files'] ?></p>
		<p class="mt-1 text-xs text-muted-foreground"><?php echo ui_e(Filesystem::bytesToHumanFileSize($mediaStats['bytes'])) ?></p>
	</a>
	<a href="<?php echo HTML_PATH_ADMIN_ROOT . 'revisions' ?>" class="ui-card p-5 transition-colors hover:bg-accent/40">
		<div class="flex items-center justify-between">
			<p class="text-sm font-medium text-muted-foreground"><?php $L->p('Revisions') ?></p>
			<span class="fa fa-history text-muted-foreground"></span>
		</div>
		<p class="mt-2 text-3xl font-bold"><?php echo (int) $revisionCount ?></p>
		<p class="mt-1 text-xs text-muted-foreground"><?php echo ui_e($site->title()) ?></p>
	</a>
	<?php if ($isAdmin): ?>
	<a href="<?php echo HTML_PATH_ADMIN_ROOT . 'users' ?>" class="ui-card p-5 transition-colors hover:bg-accent/40">
		<div class="flex items-center justify-between">
			<p class="text-sm font-medium text-muted-foreground"><?php $L->p('Users') ?></p>
			<span class="fa fa-users text-muted-foreground"></span>
		</div>
		<p class="mt-2 text-3xl font-bold"><?php echo count($users->keys()) ?></p>
		<p class="mt-1 text-xs text-muted-foreground"><?php echo ui_e($L->g('Administrator')) ?></p>
	</a>
	<?php else: ?>
	<div class="ui-card p-5">
		<div class="flex items-center justify-between">
			<p class="text-sm font-medium text-muted-foreground"><?php $L->p('Categories') ?></p>
			<span class="fa fa-bookmark text-muted-foreground"></span>
		</div>
		<p class="mt-2 text-3xl font-bold"><?php echo count($categories->keys()) ?></p>
	</div>
	<?php endif; ?>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
	<div class="ui-card lg:col-span-2">
		<div class="flex items-center justify-between border-b px-5 py-4">
			<div>
				<h2 class="font-semibold"><?php $L->p('Continue writing') ?></h2>
				<p class="text-sm text-muted-foreground"><?php $L->p('Recently modified content') ?></p>
			</div>
			<a class="text-sm font-medium text-muted-foreground hover:text-foreground" href="<?php echo HTML_PATH_ADMIN_ROOT . 'content' ?>"><?php $L->p('Manage') ?></a>
		</div>
		<?php if (empty($recentContent)): ?>
		<div class="p-10 text-center">
			<p class="text-sm text-muted-foreground"><?php $L->p('no-content-yet') ?></p>
			<div class="mt-4"><?php echo ui_btn($L->g('New content'), array('href' => HTML_PATH_ADMIN_ROOT . 'new-content', 'icon' => 'plus', 'size' => 'sm')) ?></div>
		</div>
		<?php else: ?>
		<div class="divide-y">
			<?php foreach ($recentContent as $pageKey => $modified):
				$fields = $pages->db[$pageKey];
				$title = empty($fields['title']) ? $pageKey : Sanitize::htmlDecode($fields['title']);
				$isPublic = in_array($fields['type'], array('published', 'sticky', 'static'));
			?>
			<div class="flex flex-wrap items-center gap-3 px-5 py-3">
				<?php echo ui_status_badge($fields['type'], $L->g(ucfirst($fields['type']))) ?>
				<a class="min-w-0 flex-1 truncate text-sm font-medium hover:underline" href="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-content/' . ui_e($pageKey) ?>"><?php echo ui_e($title) ?></a>
				<span class="text-xs text-muted-foreground"><?php echo ui_e(Date::format($modified, DB_DATE_FORMAT, NOTIFICATIONS_DATE_FORMAT)) ?></span>
				<div class="flex items-center gap-3 text-xs">
					<?php if ($isPublic): ?><a class="text-muted-foreground hover:text-foreground" target="_blank" href="<?php echo DOMAIN_PAGES . ui_e($pageKey) ?>"><?php $L->p('View') ?></a><?php endif; ?>
					<a class="font-medium hover:underline" href="<?php echo HTML_PATH_ADMIN_ROOT . 'edit-content/' . ui_e($pageKey) ?>"><?php $L->p('Edit') ?></a>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</div>

	<div class="space-y-6">
		<?php if ($showVisits): ?>
		<div class="ui-card p-5">
			<h2 class="font-semibold"><?php $L->p('Visits last 7 days') ?></h2>
			<div class="mt-3 flex items-end justify-between gap-4">
				<div>
					<p class="text-3xl font-bold"><?php echo $weekData['total'] ?></p>
					<p class="mt-1 text-xs text-muted-foreground"><?php echo $L->g('Today') . ': ' . $visitsToday . ' · ' . $L->g('Unique Visitors') . ': ' . $uniqueVisitors ?></p>
				</div>
				<div class="flex h-14 items-end gap-1">
					<?php foreach ($weekData['visits'] as $i => $visits): ?>
					<span class="w-2 rounded-sm bg-primary/80 <?php echo ($i === count($weekData['visits']) - 1) ? 'bg-primary' : '' ?>" style="height: <?php echo max(8, round($visits * 100 / $weekMax)) ?>%" title="<?php echo ui_e($weekData['labels'][$i] . ': ' . $visits) ?>"></span>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php endif; ?>

		<?php if ($showCategories): ?>
		<div class="ui-card p-5">
			<div class="flex items-center justify-between">
				<h2 class="font-semibold"><?php $L->p('Categories') ?></h2>
				<?php if ($isAdmin): ?><a class="text-xs text-muted-foreground hover:text-foreground" href="<?php echo HTML_PATH_ADMIN_ROOT . 'categories' ?>"><?php $L->p('Manage') ?></a><?php endif; ?>
			</div>
			<?php if (empty($categoryCounts)): ?>
			<p class="mt-3 text-sm text-muted-foreground"><?php $L->p('No categories') ?></p>
			<?php else: ?>
			<div class="mt-3 space-y-1">
				<?php foreach (array_slice($categoryCounts, 0, 8, true) as $categoryKey => $pageCount): $category = new Category($categoryKey); ?>
				<a class="flex items-center justify-between rounded-md px-2 py-1.5 text-sm hover:bg-accent" href="<?php echo $isAdmin ? HTML_PATH_ADMIN_ROOT . 'edit-category/' . ui_e($categoryKey) : $category->permalink() ?>"<?php echo $isAdmin ? '' : ' target="_blank"' ?>>
					<span class="truncate"><?php echo ui_e(Sanitize::htmlDecode($category->name())) ?></span>
					<span class="ui-badge border-transparent bg-muted text-muted-foreground"><?php echo $pageCount ?></span>
				</a>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<?php if ($showTags): ?>
		<div class="ui-card p-5">
			<h2 class="font-semibold"><?php $L->p('Tags') ?></h2>
			<?php if (empty($tagCounts)): ?>
			<p class="mt-3 text-sm text-muted-foreground"><?php $L->p('No tags') ?></p>
			<?php else: ?>
			<div class="mt-3 flex flex-wrap gap-2">
				<?php foreach (array_slice($tagCounts, 0, 12, true) as $tagKey => $pageCount): $tag = new Tag($tagKey); ?>
				<a class="ui-badge border-border hover:bg-accent" target="_blank" href="<?php echo $tag->permalink() ?>"><?php echo ui_e(Sanitize::htmlDecode($tag->name())) ?> <span class="text-muted-foreground"><?php echo $pageCount ?></span></a>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>
	</div>
</div>

<div class="ui-card mt-6">
	<div class="border-b px-5 py-4">
		<h2 class="font-semibold"><?php $L->p('Recent activity') ?></h2>
	</div>
	<?php $logs = array_slice($syslog->db, 0, 6); ?>
	<?php if (empty($logs)): ?>
	<p class="p-5 text-sm text-muted-foreground"><?php $L->p('No activity yet') ?></p>
	<?php else: ?>
	<div class="divide-y">
		<?php foreach ($logs as $log): ?>
		<div class="flex flex-wrap items-center gap-3 px-5 py-3 text-sm">
			<span class="flex size-7 items-center justify-center rounded-full bg-muted text-muted-foreground"><span class="fa fa-circle-o"></span></span>
			<span class="min-w-0 flex-1">
				<?php echo $L->g($log['dictionaryKey']) ?>
				<?php if (!empty($log['notes'])): ?><strong class="font-medium"><?php echo ui_e(Sanitize::htmlDecode($log['notes'])) ?></strong><?php endif; ?>
			</span>
			<span class="text-xs text-muted-foreground"><?php echo ui_e($log['username']) ?> · <?php echo ui_e(Date::format($log['date'], DB_DATE_FORMAT, NOTIFICATIONS_DATE_FORMAT)) ?></span>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
</div>
