<?php

namespace Bludit\Core;

defined('BLUDIT') or die('Bludit CMS.');

/*
 * Role based access control. Each role has a list of permissions; "*" grants
 * every permission and "prefix.*" grants every permission starting with prefix.
 * The role names match the Bludit user roles: admin, editor, author, reader.
 */
class RBAC
{
	protected $roles = array();

	public function __construct(array $roles = null)
	{
		if ($roles === null) {
			$roles = array(
				'admin' => array('*'),
				'editor' => array(
					'content.view', 'content.create', 'content.edit', 'content.delete',
					'media.manage', 'users.view'
				),
				'author' => array(
					'content.view', 'content.create', 'content.edit.own', 'media.manage.own'
				),
				'reader' => array('content.view')
			);
		}
		$this->roles = $roles;
	}

	public function roles()
	{
		return array_keys($this->roles);
	}

	public function permissions($role)
	{
		return isset($this->roles[$role]) ? $this->roles[$role] : array();
	}

	public function hasRole($role)
	{
		return isset($this->roles[$role]);
	}

	public function addRole($role, array $permissions = array())
	{
		$this->roles[$role] = array_values(array_unique($permissions));
		return $this;
	}

	public function grant($role, $permission)
	{
		if (!isset($this->roles[$role])) {
			$this->roles[$role] = array();
		}
		if (!in_array($permission, $this->roles[$role], true)) {
			$this->roles[$role][] = $permission;
		}
		return $this;
	}

	public function revoke($role, $permission)
	{
		if (!isset($this->roles[$role])) {
			return $this;
		}
		$this->roles[$role] = array_values(array_diff($this->roles[$role], array($permission)));
		return $this;
	}

	public function can($role, $permission)
	{
		if (!isset($this->roles[$role])) {
			return false;
		}
		foreach ($this->roles[$role] as $granted) {
			if ($granted === '*' || $granted === $permission) {
				return true;
			}
			if (substr($granted, -2) === '.*' && strpos($permission, substr($granted, 0, -1)) === 0) {
				return true;
			}
		}
		return false;
	}

	public function authorize($role, $permission)
	{
		return $this->can($role, $permission);
	}

	// Checks the role of the logged user, using the global Login object
	public function canCurrent($permission)
	{
		if (!isset($GLOBALS['login']) || !is_object($GLOBALS['login'])) {
			return false;
		}
		return $this->can($GLOBALS['login']->role(), $permission);
	}
}
