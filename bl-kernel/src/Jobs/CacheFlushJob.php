<?php

namespace Bludit\Jobs;

defined('BLUDIT') or die('Bludit CMS.');

use Bludit\Core\JobInterface;

// Clears the cache engine, useful from the admin panel or the CLI
class CacheFlushJob implements JobInterface
{
	public function handle(array $payload)
	{
		$cache = function_exists('app') ? app('cache') : new \Bludit\Core\Cache();
		$cache->flush();
		return true;
	}
}
