<?php defined('BLUDIT') or die('Bludit CMS.');

// PSR-4 autoloader for the Bludit namespace used by the v2 core classes.
// Bludit\Core\EventDispatcher maps to bl-kernel/src/Core/EventDispatcher.php
spl_autoload_register(function ($class) {
	$prefix = 'Bludit\\';
	if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
		return;
	}
	$relative = substr($class, strlen($prefix));
	$file = PATH_KERNEL . 'src' . DS . str_replace('\\', DS, $relative) . '.php';
	if (is_file($file)) {
		require_once($file);
	}
});
