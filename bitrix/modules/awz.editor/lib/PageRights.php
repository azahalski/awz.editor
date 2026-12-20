<?php
namespace Awz\Editor;

use Awz\Editor\Access\Custom\PermissionDictionary;
use Awz\Editor\Access\Model\UserModel;
use Awz\Editor\Access\Tables\RoleTable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Web\Json;

/**
 * Права на страницу-контейнер (элемент ИБ с TYPE=page), хранятся в свойстве ACCESS (JSON)
 * в формате {"<roleKey>":{"view":"Y","delete":"","add":"Y","sort":"","rollback":""}}.
 * По умолчанию: view - доступен всем, остальные - из права роли MODULE_SETT_EDIT модуля.
 * Общие права роли MODULE_ITEM_VIEW / MODULE_ITEM_DELETE / MODULE_ITEM_ROLLBACK
 * перекрывают права страницы.
 */
class PageRights
{
    public const RIGHT_VIEW = 'view';
    public const RIGHT_DELETE = 'delete';
    public const RIGHT_ADD = 'add';
    public const RIGHT_SORT = 'sort';
    public const RIGHT_ROLLBACK = 'rollback';

    public const RIGHTS = [
        self::RIGHT_VIEW => 'Просмотр',
        self::RIGHT_DELETE => 'Удаление блоков',
        self::RIGHT_ADD => 'Добавление блоков',
        self::RIGHT_SORT => 'Сортировка блоков',
        self::RIGHT_ROLLBACK => 'Откат версий',
    ];

    private static array $accessCache = [];

    public static function getPageAccess(int $pageId): array
    {
        if ($pageId <= 0) return [];
        if (isset(self::$accessCache[$pageId])) return self::$accessCache[$pageId];
        $access = [];
        $row = ItemBase::loadRow($pageId);
        if ($row) {
            $props = is_array($row['PROPERTIES'] ?? null) ? $row['PROPERTIES'] : [];
            $raw = $props['ACCESS']['~VALUE'] ?? ($props['ACCESS']['VALUE'] ?? '');
            if (is_array($raw)) {
                $access = $raw;
            } elseif (is_string($raw) && $raw !== '') {
                try {
                    $decoded = Json::decode($raw);
                    if (is_array($decoded)) $access = $decoded;
                } catch (\Throwable $e) {}
            }
        }
        return self::$accessCache[$pageId] = $access;
    }

    public static function clearCache(int $pageId = 0): void
    {
        if ($pageId > 0) {
            unset(self::$accessCache[$pageId]);
        } else {
            self::$accessCache = [];
        }
        ItemBase::clearCache($pageId);
    }

    public static function getRoles(): array
    {
        $roles = [];
        $res = RoleTable::query()
            ->addSelect('ID')
            ->addSelect('NAME')
            ->setOrder(['NAME' => 'ASC'])
            ->exec();
        foreach ($res as $row) {
            $roles[(string)$row['NAME']] = (int)$row['ID'];
        }
        return $roles;
    }

    public static function normalize(array $access): array
    {
        $clean = [];
        foreach (self::getRoles() as $roleKey => $roleId) {
            $row = is_array($access[$roleKey] ?? null) ? $access[$roleKey] : [];
            $item = [];
            foreach (array_keys(self::RIGHTS) as $right) {
                $item[$right] = (string)($row[$right] ?? '') === 'Y' ? 'Y' : '';
            }
            $clean[$roleKey] = $item;
        }
        return $clean;
    }

    /** Создает свойство ACCESS в инфоблоке (для страниц в целевом ИБ) */
    public static function ensureAccessProperty(int $iblockId): void
    {
        if ($iblockId <= 0) return;
        static $ready = [];
        if (!empty($ready[$iblockId])) return;
        $res = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId, 'CODE' => 'ACCESS']);
        if (!$res->Fetch()) {
            (new \CIBlockProperty())->Add([
                'IBLOCK_ID' => $iblockId,
                'NAME' => 'Права доступа (JSON)',
                'CODE' => 'ACCESS',
                'ACTIVE' => 'Y',
                'MULTIPLE' => 'N',
                'IS_REQUIRED' => 'N',
                'SORT' => 300,
                'PROPERTY_TYPE' => 'S',
                'USER_TYPE' => 'awz_editor_json',
            ]);
        }
        $ready[$iblockId] = true;
    }

    public static function savePageAccess(int $pageId, array $access): bool
    {
        if ($pageId <= 0) return false;
        $clean = self::normalize($access);
        $row = ItemBase::loadRow($pageId);
        $iblockId = $row ? (int)($row['IBLOCK_ID'] ?? 0) : 0;
        if ($iblockId <= 0) $iblockId = Iblock::getIblockId();
        self::ensureAccessProperty($iblockId);
        \CIBlockElement::SetPropertyValuesEx($pageId, $iblockId, ['ACCESS' => Json::encode($clean)]);
        self::clearCache($pageId);
        return true;
    }

    public static function getUserRoleKeys(int $userId): array
    {
        try {
            // для гостя (0) UserModel отдаёт группу 2 «Все, включая незарегистрированных»
            $user = UserModel::createFromId($userId);
            $roleIds = $user->getRoles();
        } catch (\Throwable $e) {
            return [];
        }
        if (!$roleIds) return [];
        $names = [];
        $res = RoleTable::query()
            ->addSelect('ID')
            ->addSelect('NAME')
            ->whereIn('ID', $roleIds)
            ->exec();
        foreach ($res as $row) {
            $names[(int)$row['ID']] = (string)$row['NAME'];
        }
        // порядок ролей: сперва роли группы 2, затем остальные группы
        $keys = [];
        foreach ($roleIds as $roleId) {
            if (isset($names[$roleId])) $keys[] = $names[$roleId];
        }
        return $keys;
    }

    protected static function getEditSettingsRoleIds(): array
    {
        return \Awz\Editor\Access\AccessController::getPermissionRoles(
            (string)PermissionDictionary::MODULE_SETT_EDIT
        );
    }

    public static function can(int $pageId, string $right, int $userId = 0): bool
    {
        if (!isset(self::RIGHTS[$right])) return false;
        if ($userId <= 0) {
            $userId = (int)(CurrentUser::get()?->getId() ?? 0);
        }
        $user = null;
        try {
            // UserModel создаётся и для гостя (userId=0): роли определяются по группе 2
            $user = UserModel::createFromId($userId);
            if ($user->isAdmin()) return true;
        } catch (\Throwable $e) {
            $user = null;
        }
        // общие права роли на все блоки перекрывают права конкретной страницы
        if ($user) {
            if ($right === self::RIGHT_VIEW
                && $user->getPermission(PermissionDictionary::MODULE_ITEM_VIEW)) {
                return true;
            }
            if ($right === self::RIGHT_DELETE
                && $user->getPermission(PermissionDictionary::MODULE_ITEM_DELETE)) {
                return true;
            }
            if ($right === self::RIGHT_ROLLBACK
                && $user->getPermission(PermissionDictionary::MODULE_ITEM_ROLLBACK)) {
                return true;
            }
        }
        $access = self::getPageAccess($pageId);
        $roleKeys = self::getUserRoleKeys($userId);
        if (!$roleKeys) {
            // ролей нет (гость без привязки группы 2 к роли) — дефолт по правам
            if ($right === self::RIGHT_VIEW) return true;
            if (!$user) return false;
            return (bool)$user->getPermission(PermissionDictionary::MODULE_SETT_EDIT);
        }
        // проверяем роли по порядку: сперва группа 2, затем остальные группы,
        // затем общие права роли
        foreach ($roleKeys as $roleKey) {
            $row = (isset($access[$roleKey]) && is_array($access[$roleKey])) ? $access[$roleKey] : null;
            if ($row === null || !array_key_exists($right, $row)) {
                // нет индивидуальной настройки для роли — дефолт
                if ($right === self::RIGHT_VIEW) return true;
                if ($user && $user->getPermission(PermissionDictionary::MODULE_SETT_EDIT)) return true;
                continue;
            }
            if ((string)$row[$right] === 'Y') return true;
            // у роли право явно отключено — проверяем следующие группы/права
        }
        return false;
    }

    public static function getFlags(int $pageId, int $userId = 0): array
    {
        $flags = [];
        foreach (array_keys(self::RIGHTS) as $right) {
            $flags[$right] = self::can($pageId, $right, $userId);
        }
        return $flags;
    }

    public static function getMatrix(int $pageId): array
    {
        $access = self::getPageAccess($pageId);
        $roles = self::getRoles();
        $editSettingsRoles = self::getEditSettingsRoleIds();
        $viewAllRoles = \Awz\Editor\Access\AccessController::getPermissionRoles(
            (string)PermissionDictionary::MODULE_ITEM_VIEW
        );
        $deleteAllRoles = \Awz\Editor\Access\AccessController::getPermissionRoles(
            (string)PermissionDictionary::MODULE_ITEM_DELETE
        );
        $rollbackAllRoles = \Awz\Editor\Access\AccessController::getPermissionRoles(
            (string)PermissionDictionary::MODULE_ITEM_ROLLBACK
        );
        $globalRoles = [
            self::RIGHT_VIEW => $viewAllRoles,
            self::RIGHT_DELETE => $deleteAllRoles,
            self::RIGHT_ROLLBACK => $rollbackAllRoles,
        ];
        $rows = [];
        foreach ($roles as $roleKey => $roleId) {
            $stored = (isset($access[$roleKey]) && is_array($access[$roleKey])) ? $access[$roleKey] : null;
            $effective = [];
            $global = [];
            foreach (array_keys(self::RIGHTS) as $right) {
                $isGlobal = !empty($globalRoles[$right][$roleId]);
                $global[$right] = $isGlobal;
                if ($isGlobal) {
                    $effective[$right] = 'Y';
                } elseif ($stored !== null && array_key_exists($right, $stored)) {
                    $effective[$right] = (string)$stored[$right] === 'Y' ? 'Y' : 'N';
                } elseif ($right === self::RIGHT_VIEW) {
                    $effective[$right] = 'Y';
                } else {
                    $effective[$right] = !empty($editSettingsRoles[$roleId]) ? 'Y' : 'N';
                }
            }
            $rows[] = ['role' => $roleKey, 'access' => $effective, 'global' => $global];
        }
        foreach ($access as $roleKey => $stored) {
            if (!is_string($roleKey) || isset($roles[$roleKey]) || !is_array($stored)) continue;
            $effective = [];
            $global = [];
            foreach (array_keys(self::RIGHTS) as $right) {
                $effective[$right] = (string)($stored[$right] ?? '') === 'Y' ? 'Y' : 'N';
                $global[$right] = false;
            }
            $rows[] = ['role' => $roleKey, 'access' => $effective, 'global' => $global, 'obsolete' => 'Y'];
        }
        return $rows;
    }
}
