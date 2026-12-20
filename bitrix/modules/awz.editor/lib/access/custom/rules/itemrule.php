<?php
namespace Awz\Editor\Access\Custom\Rules;

use Awz\Editor\Access\Model\UserModel;
use Awz\Editor\itembase as Item;

/**
 * Базовое правило проверки прав на блок (элемент ИБ).
 * Индивидуальный набор прав для каждой роли и блока хранится в JSON
 * в свойстве ACCESS элемента ИБ: {"<roleKey>":{"view":"Y","edit":"Y"}}
 * Общие права роли (MODULE_ITEM_VIEW/EDIT/DELETE) действуют на все блоки.
 * Роли проверяются по порядку: сперва группа 2 «Все, включая незарегистрированных»
 * (гость и любой пользователь), затем остальные группы пользователя.
 */
abstract class ItemRule extends \Bitrix\Main\Access\Rule\AbstractRule
{
    protected const RIGHT_CODE = '';
    protected const GLOBAL_PERMISSION = '';

    public function execute($item = null, $params = null): bool
    {
        if ($this->user->isAdmin()) {
            return true;
        }
        // общее право роли на все блоки (настройки модуля -> права доступа)
        if (static::GLOBAL_PERMISSION && $this->user->getPermission(static::GLOBAL_PERMISSION)) {
            return true;
        }
        $itemId = $item ? $item->getId() : 0;
        if (!$itemId) {
            return $this->checkDefault();
        }

        $itemModel = Item::load($itemId);
        if (!$itemModel) {
            return false;
        }

        $access = $itemModel->getAccess();
        if (empty($access)) {
            return $this->checkDefault();
        }

        foreach ($this->getRoleKeys() as $roleKey) {
            $row = (isset($access[$roleKey]) && is_array($access[$roleKey]))
                ? $access[$roleKey]
                : null;
            if ($row === null || !array_key_exists(static::RIGHT_CODE, $row)) {
                // нет индивидуальной настройки роли — дефолт
                if ($this->checkDefault()) {
                    return true;
                }
                continue;
            }
            if ((string)$row[static::RIGHT_CODE] === 'Y') {
                return true;
            }
            // у роли право явно отключено — проверяем следующие группы/права
        }
        return false;
    }

    /**
     * Ключи ролей пользователя в порядке проверки:
     * сперва роли группы 2, затем роли остальных групп.
     */
    protected function getRoleKeys(): array
    {
        if (!($this->user instanceof UserModel)) {
            return [];
        }
        $roleIds = $this->user->getRoles();
        if (!$roleIds) {
            return [];
        }
        $names = [];
        $res = \Awz\Editor\Access\Tables\RoleTable::query()
            ->addSelect('ID')
            ->addSelect('NAME')
            ->whereIn('ID', $roleIds)
            ->exec();
        foreach ($res as $row) {
            $names[(int)$row['ID']] = (string)$row['NAME'];
        }
        $keys = [];
        foreach ($roleIds as $roleId) {
            if (isset($names[$roleId])) {
                $keys[] = $names[$roleId];
            }
        }
        return $keys;
    }

    /**
     * Нет индивидуальных настроек - права определяются правами роли на модуль
     */
    protected function checkDefault(): bool
    {
        return false;
    }
}
