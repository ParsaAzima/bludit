<?php

namespace Bludit\Core;

defined('BLUDIT') or die('Bludit CMS.');

interface JobInterface
{
	// Executes the job, $payload is the array given when the job was queued
	public function handle(array $payload);
}
