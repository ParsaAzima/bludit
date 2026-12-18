<?php

namespace Bludit\Core;

defined('BLUDIT') or die('Bludit CMS.');

use ReflectionClass;
use ReflectionNamedType;
use Exception;

/*
 * Minimal dependency injection container. Services can be bound as factories,
 * shared singletons or existing instances. make() autowires classes by their
 * constructor type hints using the registered services.
 */
class Container
{
	protected $bindings = array();
	protected $instances = array();
	protected $shared = array();

	public function bind($id, callable $factory, $shared = false)
	{
		$this->bindings[$id] = $factory;
		$this->shared[$id] = (bool) $shared;
		unset($this->instances[$id]);
		return $this;
	}

	public function singleton($id, callable $factory)
	{
		return $this->bind($id, $factory, true);
	}

	public function instance($id, $instance)
	{
		$this->instances[$id] = $instance;
		$this->shared[$id] = true;
		return $this;
	}

	public function has($id)
	{
		return isset($this->instances[$id]) || isset($this->bindings[$id]) || class_exists($id);
	}

	public function get($id)
	{
		if (array_key_exists($id, $this->instances)) {
			return $this->instances[$id];
		}
		if (isset($this->bindings[$id])) {
			$object = call_user_func($this->bindings[$id], $this);
			if (!empty($this->shared[$id])) {
				$this->instances[$id] = $object;
			}
			return $object;
		}
		return $this->make($id);
	}

	// Builds a class and resolves its constructor arguments
	public function make($class, array $overrides = array())
	{
		if (!class_exists($class)) {
			throw new Exception('Class not found in container: ' . $class);
		}
		$reflection = new ReflectionClass($class);
		$constructor = $reflection->getConstructor();
		if ($constructor === null) {
			return $reflection->newInstance();
		}

		$arguments = array();
		foreach ($constructor->getParameters() as $position => $parameter) {
			$name = $parameter->getName();
			if (array_key_exists($name, $overrides)) {
				$arguments[] = $overrides[$name];
				continue;
			}
			if (array_key_exists($position, $overrides)) {
				$arguments[] = $overrides[$position];
				continue;
			}
			$type = $parameter->getType();
			if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
				$typeName = $type->getName();
				if (array_key_exists($typeName, $overrides)) {
					$arguments[] = $overrides[$typeName];
				} elseif ($this->has($typeName)) {
					$arguments[] = $this->get($typeName);
				} elseif ($parameter->allowsNull()) {
					$arguments[] = null;
				} else {
					throw new Exception('Cannot resolve parameter ' . $typeName . ' for ' . $class);
				}
				continue;
			}
			if ($this->has($name)) {
				$arguments[] = $this->get($name);
				continue;
			}
			if ($parameter->isDefaultValueAvailable()) {
				$arguments[] = $parameter->getDefaultValue();
				continue;
			}
			if ($parameter->allowsNull()) {
				$arguments[] = null;
				continue;
			}
			throw new Exception('Cannot resolve parameter $' . $name . ' for ' . $class);
		}

		return $reflection->newInstanceArgs($arguments);
	}

	public function ids()
	{
		return array_values(array_unique(array_merge(array_keys($this->bindings), array_keys($this->instances))));
	}
}
