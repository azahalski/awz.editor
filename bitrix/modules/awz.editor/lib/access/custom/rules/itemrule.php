<?php
namespace Awz\Editor\Access\Custom\Rules;

use Awz\Editor\Access\Model\UserModel;
use Awz\Editor\itembase as Item;

/**
 * Базовое правило проверки прав на блок (элемент ИБ).
 * Индивидуальный набор прав для каждой роли и блока хранится в JSON
 * в свойстве ACCESS элемента ИБ: {"<roleKey>":{"view":"Y","edit":"Y"}}
 * Локальные права КОНКРЕТНОГО блока переопределяют общие права роли
 * (MODULE_ITEM_VIEW/EDIT/DELETE/ROLLBACK из настроек модуля):
 *  - явно заданное в ACCESS блока значение ("Y"/"" ) - решающее;
 *  - если для роли поля нет - применяется общее право роли.
 * Роль «Гость»: только просмотр (остальные права всегда запрещены).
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
        // роль «Гость» (userId=0, группа 2): только просмотр
        $userId = 0;
        try {
            $userId = (int)(\Bitrix\Main\Engine\CurrentUser::get()?->getId() ?? 0);
        } catch (\Throwable $e) {
            $userId = 0;
        }
        if ($userId <= 0) {
            return static::RIGHT_CODE === 'view' ? $this->guestCanView($item) : false;
        }
        $itemId = $item ? $item->getId() : 0;
        if (!$itemId) {
            // без конкретного блока действуют только общие права роли
            if (static::GLOBAL_PERMISSION && $this->user->getPermission(static::GLOBAL_PERMISSION)) {
                return true;
            }
            return $this->checkDefault();
        }

        $itemModel = Item::load($itemId);
        if (!$itemModel) {
            return false;
        }

        $access = $itemModel->getAccess();
        $roleKeys = $this->getRoleKeys();
        // 1) локальные права блока: для роли пользователя берётся ПЕРВОЕ (в порядке
        //     ролей: группа 2 -> остальные группы) значение права, явно заданное
        //     в ACCESS блока - оно и является решающим (в т.ч. отключает право,
        //     выданное глобально общей ролью MODULE_ITEM_*)
        if (!empty($access) && $roleKeys) {
            foreach ($roleKeys as $roleKey) {
                // роль «Гость»: кроме просмотра права не выдаются
                if (\Awz\Editor\PageRights::isGuestRole((string)$roleKey)
                    && static::RIGHT_CODE !== 'view') {
                    continue;
                }
                $row = (isset($access[$roleKey]) && is_array($access[$roleKey]))
                    ? $access[$roleKey]
                    : null;
                if ($row === null || !array_key_exists(static::RIGHT_CODE, $row)) {
                    continue;
                }
                // явное значение блока для этой роли: "Y" - разрешено, остальное - запрещено
                $v = $row[static::RIGHT_CODE];
                return $v === true || (string)$v === 'Y';
            }
        }
        // 2) локальных значений для ролей нет - общее право роли на все блоки
        if (static::GLOBAL_PERMISSION && $this->user->getPermission(static::GLOBAL_PERMISSION)) {
            return true;
        }
        // роли есть, но в ACCESS блока их полей нет - дефолт блока
        foreach ($roleKeys as $roleKey) {
            $row = (isset($access[$roleKey]) && is_array($access[$roleKey]))
                ? $access[$roleKey]
                : null;
            if ($row === null || !array_key_exists(static::RIGHT_CODE, $row)) {
                if ($this->checkDefault()) {
                    return true;
                }
            }
        }
        return false;
    }

    /** Гость (неавторизованный, userId=0): просмотр блока по роли «Гость» в ACCESS блока */
    protected function guestCanView($item): bool
    {
        $itemId = $item ? $item->getId() : 0;
        if (!$itemId) return false;
        $itemModel = Item::load($itemId);
        if (!$itemModel) return false;
        $access = $itemModel->getAccess();
        if (!is_array($access) || empty($access)) {
            // без ACCESS блока - просмотр разрешён (как у страницы по умолчанию)
            return true;
        }
        foreach ($access as $roleKey => $row) {
            if (!\Awz\Editor\PageRights::isGuestRole((string)$roleKey) || !is_array($row)) continue;
            if (!array_key_exists('view', $row)) continue;
            $v = $row['view'];
            return $v === true || (string)$v === 'Y';
        }
        return true;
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
