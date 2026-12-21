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
 * Локальные права страницы переопределяют общие права роли (MODULE_ITEM_VIEW /
 * MODULE_ITEM_DELETE / MODULE_ITEM_ADD / MODULE_ITEM_SORT / MODULE_ITEM_ROLLBACK): явное значение в ACCESS страницы решающее,
 * глобальное право действует, только если для роли на странице значение не задано.
 * Исключение - роль «Гость»: только просмотр, остальные права запрещены всегда.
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

    /**
     * Роль гостя (привязана к G2): в правах страницы и правх блока
     * можно включить/выключить только «просмотр», остальные права недоступны.
     * В общих правах модуля (админка) роль «Гость» не редактируется вовсе.
     */
    public const GUEST_ROLE = 'Гость';

    public static function isGuestRole(string $role): bool
    {
        return mb_strtolower(trim($role)) === mb_strtolower(self::GUEST_ROLE);
    }

    /** Признак роли с правом просмотра гостя: в странице/блоке гость может быть включён в просмотр */
    public const GUEST_ROLE_GROUP = 'G2';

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

    /**
     * Включён ли просмотр страницы для роли «Гость» (вне зависимости от текущего пользователя):
     * явное N в ACCESS страницы роли «Гость» отключает показ, иначе просмотр разрешён.
     */
    public static function guestCanView(int $pageId): bool
    {
        $access = self::getPageAccess($pageId);
        foreach (self::getUserRoleKeys(0) as $roleKey) {
            if (!self::isGuestRole((string)$roleKey)) continue;
            if (isset($access[$roleKey]) && is_array($access[$roleKey])
                && array_key_exists(self::RIGHT_VIEW, $access[$roleKey])) {
                $v = $access[$roleKey][self::RIGHT_VIEW];
                return $v === true || (string)$v === 'Y';
            }
            return true;
        }
        return true;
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

    /** ACCESS новой страницы: просмотр явно включен для всех ролей, остальные права не заданы */
    public static function defaultAccess(): array
    {
        $access = [];
        try {
            $res = RoleTable::query()->addSelect('NAME')->exec();
            foreach ($res as $row) {
                $access[(string)$row['NAME']] = [
                    self::RIGHT_VIEW => 'Y',
                    self::RIGHT_DELETE => '',
                    self::RIGHT_ADD => '',
                    self::RIGHT_SORT => '',
                    self::RIGHT_ROLLBACK => '',
                ];
            }
        } catch (\Throwable $e) {
            $access = [];
        }
        return $access;
    }

    /**
     * Общие права ролей на все страницы: [roleKey => ['view'=>bool,'delete'=>bool,'add'=>bool,'sort'=>bool,'rollback'=>bool]]
     */
    public static function getGlobalRoleRights(): array
    {
        $map = [
            self::RIGHT_VIEW => PermissionDictionary::MODULE_ITEM_VIEW,
            self::RIGHT_DELETE => PermissionDictionary::MODULE_ITEM_DELETE,
            self::RIGHT_ADD => PermissionDictionary::MODULE_ITEM_ADD,
            self::RIGHT_SORT => PermissionDictionary::MODULE_ITEM_SORT,
            self::RIGHT_ROLLBACK => PermissionDictionary::MODULE_ITEM_ROLLBACK,
        ];
        $result = [];
        foreach ($map as $right => $permissionId) {
            $roleIds = \Awz\Editor\Access\AccessController::getPermissionRoles((string)$permissionId);
            if (!$roleIds) continue;
            $res = RoleTable::query()
                ->addSelect('ID')
                ->addSelect('NAME')
                ->whereIn('ID', array_keys($roleIds))
                ->exec();
            foreach ($res as $row) {
                $result[(string)$row['NAME']][$right] = true;
            }
        }
        return $result;
    }

    public static function normalize(array $access): array
    {
        $clean = [];
        foreach (self::getRoles() as $roleKey => $roleId) {
            if (self::isGuestRole((string)$roleKey)) {
                // роль гостя: можно настроить только «просмотр» (по умолчанию включён),
                // остальные права для неё всегда пустые
                $row = is_array($access[$roleKey] ?? null) ? $access[$roleKey] : [];
                $item = array_fill_keys(array_keys(self::RIGHTS), '');
                $item[self::RIGHT_VIEW] = ((string)($row[self::RIGHT_VIEW] ?? 'Y') === 'N') ? 'N' : 'Y';
                $clean[$roleKey] = $item;
                continue;
            }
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
        // роль «Гость» (привязана к G2): доступен только просмотр, остальные
        // права для гостя запрещены всегда (исключение из правила переопределения)
        $isGuestUser = ($userId <= 0);
        if ($isGuestUser) {
            if ($right !== self::RIGHT_VIEW) return false;
            // просмотр гостю: по умолчанию включён (ACCESS[role «Гость»].view = 'Y' или поле не задано)
            $access = self::getPageAccess($pageId);
            foreach (self::getUserRoleKeys($userId) as $roleKey) {
                if (!self::isGuestRole((string)$roleKey)) continue;
                if (isset($access[$roleKey]) && is_array($access[$roleKey])
                    && array_key_exists(self::RIGHT_VIEW, $access[$roleKey])) {
                    $v = $access[$roleKey][self::RIGHT_VIEW];
                    return $v === true || (string)$v === 'Y';
                }
                return true;
            }
            return true;
        }
        $access = self::getPageAccess($pageId);
        $roleKeys = self::getUserRoleKeys($userId);
        // 1) Локальные права страницы переопределяют общие права роли:
        //    для роли пользователя (порядок: группа 2 -> остальные группы) первое
        //    явно заданное в ACCESS страницы значение права является решающим
        //    (в т.ч. отключает право, выданное глобально общей ролью MODULE_ITEM_*)
        if ($roleKeys) {
            foreach ($roleKeys as $roleKey) {
                // роль «Гость»: настраивается только «просмотр» (вкл/выкл)
                if (self::isGuestRole((string)$roleKey)) {
                    if ($right !== self::RIGHT_VIEW) continue;
                    $row = (isset($access[$roleKey]) && is_array($access[$roleKey])) ? $access[$roleKey] : null;
                    if ($row !== null && array_key_exists(self::RIGHT_VIEW, $row)) {
                        return (string)$row[self::RIGHT_VIEW] === 'Y' || $row[self::RIGHT_VIEW] === true;
                    }
                    return true;
                }
                $row = (isset($access[$roleKey]) && is_array($access[$roleKey])) ? $access[$roleKey] : null;
                if ($row === null || !array_key_exists($right, $row)) continue;
                $v = $row[$right];
                return $v === true || (string)$v === 'Y';
            }
        }
        // 2) локального значения нет - общие права роли (глобально)
        if ($user) {
            if ($right === self::RIGHT_VIEW
                && $user->getPermission(PermissionDictionary::MODULE_ITEM_VIEW)) {
                return true;
            }
            if ($right === self::RIGHT_DELETE
                && $user->getPermission(PermissionDictionary::MODULE_ITEM_DELETE)) {
                return true;
            }
            if ($right === self::RIGHT_ADD
                && $user->getPermission(PermissionDictionary::MODULE_ITEM_ADD)) {
                return true;
            }
            if ($right === self::RIGHT_SORT
                && $user->getPermission(PermissionDictionary::MODULE_ITEM_SORT)) {
                return true;
            }
            if ($right === self::RIGHT_ROLLBACK
                && $user->getPermission(PermissionDictionary::MODULE_ITEM_ROLLBACK)) {
                return true;
            }
        }
        if (!$roleKeys) {
            // ролей нет (без привязки к ролям) — дефолт по правам
            if ($right === self::RIGHT_VIEW) return true;
            if (!$user) return false;
            return (bool)$user->getPermission(PermissionDictionary::MODULE_SETT_EDIT);
        }
        // 3) роли есть, но в ACCESS страницы полей прав нет - дефолт страницы
        foreach ($roleKeys as $roleKey) {
            if (self::isGuestRole((string)$roleKey)) {
                if ($right === self::RIGHT_VIEW) return true;
                continue;
            }
            $row = (isset($access[$roleKey]) && is_array($access[$roleKey])) ? $access[$roleKey] : null;
            if ($row === null || !array_key_exists($right, $row)) {
                if ($right === self::RIGHT_VIEW) return true;
                if ($user && $user->getPermission(PermissionDictionary::MODULE_SETT_EDIT)) return true;
            }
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
        $globalRights = self::getGlobalRoleRights();
        $rows = [];
        foreach ($roles as $roleKey => $roleId) {
            $stored = (isset($access[$roleKey]) && is_array($access[$roleKey])) ? $access[$roleKey] : null;
            $effective = [];
            $global = [];
            // роль «Гость»: настраивается только «просмотр» (по умолчанию Y, можно N);
            // остальные права заблокированы (всегда N)
            $isGuest = self::isGuestRole((string)$roleKey);
            foreach (array_keys(self::RIGHTS) as $right) {
                if ($isGuest) {
                    $global[$right] = false;
                    if ($right === self::RIGHT_VIEW) {
                        $effective[$right] = ($stored !== null && array_key_exists(self::RIGHT_VIEW, $stored))
                            ? ((string)$stored[self::RIGHT_VIEW] === 'N' ? 'N' : 'Y')
                            : 'Y';
                    } else {
                        $effective[$right] = 'N';
                    }
                    continue;
                }
                $isGlobal = !empty($globalRights[$roleKey][$right]);
                $global[$right] = $isGlobal;
                // Локальные права страницы переопределяют глобальные:
                // явное значение в ACCESS страницы решает; глобальное право
                // лишь подсказка (effective=Y) и действует, когда локального значения нет.
                if ($right === self::RIGHT_VIEW) {
                    if ($stored !== null && array_key_exists($right, $stored)) {
                        $effective[$right] = (string)$stored[$right] === 'Y' ? 'Y' : 'N';
                    } else {
                        $effective[$right] = 'Y';
                    }
                } elseif ($stored !== null && array_key_exists($right, $stored)) {
                    $effective[$right] = (string)$stored[$right] === 'Y' ? 'Y' : 'N';
                } elseif ($isGlobal) {
                    $effective[$right] = 'Y';
                } else {
                    $effective[$right] = !empty($editSettingsRoles[$roleId]) ? 'Y' : 'N';
                }
            }
            $rows[] = ['role' => $roleKey, 'access' => $effective, 'global' => $global, 'locked' => $isGuest ? 'Y' : 'N'];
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
