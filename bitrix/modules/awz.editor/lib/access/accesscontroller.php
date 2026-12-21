<?php
namespace Awz\Editor\Access;

use Bitrix\Main\Access\Filter\Factory\FilterControllerFactory;
use Bitrix\Main\Access\User\AccessibleUser;
use Bitrix\Main\Access\BaseAccessController;
use Bitrix\Main\Access\AccessibleItem;
use Bitrix\Main\Engine\CurrentUser;
use Awz\Editor\Access\Custom;

use Awz\Editor\Access\Model\UserModel;
use Awz\Editor\Access\Model\BaseModel;

class AccessController extends BaseAccessController
{
    public function __construct(int $userId)
    {
        $this->user = $this->loadUser($userId);
        $this->ruleFactory = new Permission\RuleFactory();
        $this->filterFactory = new FilterControllerFactory();
    }

    public static function can($userId = "", string $action = "", $itemId = null, $params = null): bool
    {
        $userId = (int) $userId;
        $itemId = (int) $itemId;
        if(!$userId){
            $userId = (int)(CurrentUser::get()?->getId() ?? 0);
        }
        if(!$action) return false;

        $controller = static::getInstance($userId);
        return $controller->checkByItemId($action, $itemId, $params);
    }

    protected function loadItem(int $itemId = null): AccessibleItem
    {
        if ($itemId)
        {
            return BaseModel::createFromId($itemId);
        }

        return BaseModel::createNew();
    }

    protected function loadUser(int $userId): AccessibleUser
    {
        return UserModel::createFromId($userId);
    }

    /**
     * Разрешен просмотр настроек прав доступа для текущего пользователя
     *
     * @return bool
     */
    public static function isViewRight(){
        $userId = CurrentUser::get()?->getId();
        if(!$userId) return false;
        return self::can($userId, Custom\ActionDictionary::ACTION_RIGHT_VIEW);
    }

    /**
     * Разрешен просмотр настроек модуля для текущего пользователя
     *
     * @return bool
     */
    public static function isViewSettings(){
        $userId = CurrentUser::get()?->getId();
        if(!$userId) return false;
        return self::can($userId, Custom\ActionDictionary::ACTION_SETT_VIEW);
    }

    /**
     * Разрешено редактирование настроек прав доступа для текущего пользователя
     *
     * @return bool
     */
    public static function isEditRight(){
        $userId = CurrentUser::get()?->getId();
        if(!$userId) return false;
        return self::can($userId, Custom\ActionDictionary::ACTION_RIGHT_EDIT);
    }

    /**
     * Разрешено редактирование настроек модуля для текущего пользователя
     *
     * @return bool
     */
    public static function isEditSettings(){
        $userId = CurrentUser::get()?->getId();
        if(!$userId) return false;
        return self::can($userId, Custom\ActionDictionary::ACTION_SETT_EDIT);
    }

    /**
     * Разрешен просмотр всех блоков (общее право роли MODULE_ITEM_VIEW)
     *
     * @return bool
     */
    public static function isItemViewAll(): bool
    {
        return self::hasPermission(Custom\PermissionDictionary::MODULE_ITEM_VIEW);
    }

    /**
     * Разрешено редактирование всех блоков (общее право роли MODULE_ITEM_EDIT)
     *
     * @return bool
     */
    public static function isItemEditAll(): bool
    {
        return self::hasPermission(Custom\PermissionDictionary::MODULE_ITEM_EDIT);
    }

    /**
     * Разрешено удаление всех блоков (общее право роли MODULE_ITEM_DELETE)
     *
     * @return bool
     */
    public static function isItemDeleteAll(): bool
    {
        return self::hasPermission(Custom\PermissionDictionary::MODULE_ITEM_DELETE);
    }

    /**
     * Разрешен откат версий всех блоков и страниц (общее право роли MODULE_ITEM_ROLLBACK)
     *
     * @return bool
     */
    public static function isItemRollbackAll(): bool
    {
        return self::hasPermission(Custom\PermissionDictionary::MODULE_ITEM_ROLLBACK);
    }

    /**
     * Разрешено добавление всех блоков (общее право роли MODULE_ITEM_ADD)
     *
     * @return bool
     */
    public static function isItemAddAll(): bool
    {
        return self::hasPermission(Custom\PermissionDictionary::MODULE_ITEM_ADD);
    }

    /**
     * Разрешена сортировка блоков на всех страницах (общее право роли MODULE_ITEM_SORT)
     *
     * @return bool
     */
    public static function isItemSortAll(): bool
    {
        return self::hasPermission(Custom\PermissionDictionary::MODULE_ITEM_SORT);
    }

    private static function hasPermission(string $permissionId): bool
    {
        $userId = (int)(CurrentUser::get()?->getId() ?? 0);
        if (!$userId) return false;
        try {
            $user = UserModel::createFromId($userId);
            return (bool)$user->getPermission($permissionId);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * ID ролей, у которых включено указанное право
     *
     * @param string $permissionId
     * @return array<int, true>
     */
    public static function getPermissionRoles(string $permissionId): array
    {
        $granted = [];
        try {
            $res = Tables\PermissionTable::query()
                ->addSelect('ROLE_ID')
                ->addSelect('VALUE')
                ->where('PERMISSION_ID', (string)$permissionId)
                ->exec();
            foreach ($res as $row) {
                if ((int)$row['VALUE'] > 0) {
                    $granted[(int)$row['ROLE_ID']] = true;
                }
            }
        } catch (\Throwable $e) {
        }
        return $granted;
    }

    /**
     * Настроены ли права модуля (хотя бы одно разрешение в ролях).
     * Пока прав нет - просмотр разрешён всем (правила view отдают true).
     *
     * @return bool
     */
    public static function hasAnyRights(): bool
    {
        static $cache = null;
        if ($cache !== null) return $cache;
        try {
            $row = Tables\PermissionTable::getRow([
                'select' => ['ID'],
                'limit' => 1,
            ]);
            $cache = $row !== null;
        } catch (\Throwable $e) {
            $cache = true;
        }
        return $cache;
    }
}