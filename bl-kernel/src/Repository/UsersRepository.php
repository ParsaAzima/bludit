<?php

namespace Bludit\Repository;

defined('BLUDIT') or die('Bludit CMS.');

class UsersRepository extends AbstractRepository
{
	protected $table = 'users';
	protected $primaryKey = 'username';

	public function findByRole($role)
	{
		$result = array();
		foreach ($this->all() as $username => $user) {
			if (isset($user['role']) && $user['role'] === $role) {
				$result[$username] = $user;
			}
		}
		return $result;
	}

	public function findByEmail($email)
	{
		foreach ($this->all() as $username => $user) {
			if (isset($user['email']) && $user['email'] === $email) {
				return $username;
			}
		}
		return null;
	}

	public function findByToken($column, $token)
	{
		$allowed = array('tokenAuth', 'tokenRemember');
		if (!in_array($column, $allowed, true) || empty($token)) {
			return null;
		}
		$row = $this->db()->get($this->table, array($this->primaryKey), array($column => $token));
		if (empty($row)) {
			return null;
		}
		return $row[$this->primaryKey];
	}
}
