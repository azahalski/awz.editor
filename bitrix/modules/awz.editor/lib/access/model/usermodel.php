<?php
namespace Awz\Editor\Access\Model;

use Bitrix\Main\Access\User\AccessibleUser;
use Awz\Editor\Access\Tables;

class UserModel extends \Bitrix\Main\Access\User\UserModel
	implements AccessibleUser
{
	const ALL_USERS_GROUP_CODE = 'G2';

	private $permissions;

	/**
	 * Группа 2 «Все, включая незарегистрированных» (любой пользователь, в т.ч. гость)
	 * проверяется всегда первой, затем остальные группы пользователя.
	 */
	public function getAccessCodes(): array
	{
		$codes = (int)$this->userId === 0 ? [] : parent::getAccessCodes();
		$codes = array_map('strval', $codes);
		array_unshift($codes, self::ALL_USERS_GROUP_CODE);
		return array_values(array_unique($codes));
	}

	public function getRoles(): array
	{
		if ($this->roles === null)
		{
			$this->roles = [];
			$codes = $this->getAccessCodes();
			if (empty($codes))
			{
				return $this->roles;
			}

			$res = Tables\RoleRelationTable::query()
				->addSelect('ROLE_ID')
				->addSelect('RELATION')
				->whereIn('RELATION', $codes)
				->exec();

			// сохраняем порядок: сперва роли группы 2, затем роли остальных групп
			$byRelation = [];
			foreach ($res as $row)
			{
				$byRelation[(string)$row['RELATION']][] = (int) $row['ROLE_ID'];
			}
			foreach ($codes as $code)
			{
				foreach ($byRelation[$code] ?? [] as $roleId)
				{
					if (!in_array($roleId, $this->roles, true))
					{
						$this->roles[] = $roleId;
					}
				}
			}
		}
		return $this->roles;
	}

	public function getPermission(string $permissionId): ?int
	{
		$permissions = $this->getPermissions();
		if (array_key_exists($permissionId, $permissions))
		{
			return $permissions[$permissionId];
		}
		return null;
	}

	private function getPermissions(): array
	{
		if (!$this->permissions)
		{
			$this->permissions = [];
			$roles = $this->getRoles();
			if (empty($roles))
			{
				return $this->permissions;
			}

			$res = Tables\PermissionTable::query()
				->addSelect("PERMISSION_ID")
				->addSelect("VALUE")
				->whereIn("ROLE_ID", $roles)
				->exec()
				->fetchAll();

			foreach ($res as $row)
			{
				$permissionId = $row["PERMISSION_ID"];
				$value = (int) $row["VALUE"];
				if (!array_key_exists($permissionId, $this->permissions))
				{
					$this->permissions[$permissionId] = 0;
				}
				if ($value > $this->permissions[$permissionId])
				{
					$this->permissions[$permissionId] = $value;
				}
			}
		}
		return $this->permissions;
	}
}
