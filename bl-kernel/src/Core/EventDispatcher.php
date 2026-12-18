<?php

namespace Bludit\Core;

defined('BLUDIT') or die('Bludit CMS.');

/*
 * Simple event dispatcher for the v2 core. Listeners are called in priority
 * order (lower number first). The legacy plugin hooks in Theme::plugins() keep
 * working, and also emit a "hook.<name>" event on this dispatcher.
 */
class EventDispatcher
{
	private static $instance = null;
	protected $listeners = array();

	public static function instance()
	{
		if (self::$instance === null) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function on($event, callable $listener, $priority = 10)
	{
		$this->listeners[$event][] = array('callback' => $listener, 'priority' => (int) $priority, 'once' => false);
		$this->sortListeners($event);
		return $this;
	}

	public function once($event, callable $listener, $priority = 10)
	{
		$this->listeners[$event][] = array('callback' => $listener, 'priority' => (int) $priority, 'once' => true);
		$this->sortListeners($event);
		return $this;
	}

	public function off($event, callable $listener = null)
	{
		if (!isset($this->listeners[$event])) {
			return $this;
		}
		if ($listener === null) {
			unset($this->listeners[$event]);
			return $this;
		}
		foreach ($this->listeners[$event] as $index => $entry) {
			if ($entry['callback'] === $listener) {
				unset($this->listeners[$event][$index]);
			}
		}
		$this->listeners[$event] = array_values($this->listeners[$event]);
		return $this;
	}

	public function hasListeners($event)
	{
		return !empty($this->listeners[$event]);
	}

	protected function sortListeners($event)
	{
		if (empty($this->listeners[$event])) {
			return;
		}
		usort($this->listeners[$event], function ($a, $b) {
			if ($a['priority'] === $b['priority']) {
				return 0;
			}
			return $a['priority'] < $b['priority'] ? -1 : 1;
		});
	}

	// Calls all listeners for the event, returns their results
	public function emit($event, array $payload = array())
	{
		if (empty($this->listeners[$event])) {
			return array();
		}
		$results = array();
		foreach ($this->listeners[$event] as $index => $entry) {
			if ($entry['once']) {
				unset($this->listeners[$event][$index]);
			}
			$results[] = call_user_func_array($entry['callback'], $payload);
		}
		return $results;
	}

	public function dispatch($event, array $payload = array())
	{
		return $this->emit($event, $payload);
	}

	// Passes $value through every listener and returns the final value
	public function filter($event, $value, array $payload = array())
	{
		if (empty($this->listeners[$event])) {
			return $value;
		}
		$listeners = $this->listeners[$event];
		foreach ($listeners as $entry) {
			$value = call_user_func_array($entry['callback'], array_merge(array($value), $payload));
		}
		return $value;
	}

	// Removes every listener, mainly for tests and long running workers
	public function flush()
	{
		$this->listeners = array();
		return $this;
	}

	public static function reset()
	{
		self::$instance = null;
	}
}
