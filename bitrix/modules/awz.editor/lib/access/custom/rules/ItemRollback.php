<?php
namespace Awz\Editor\Access\Custom\Rules;

class ItemRollback extends ItemRule
{
    protected const RIGHT_CODE = 'rollback';
    protected const GLOBAL_PERMISSION = \Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_ROLLBACK;

    protected function checkDefault(): bool
    {
        // без индивидуальных настроек откатывают те, кто может редактировать настройки модуля
        return (bool)$this->user->getPermission(\Awz\Editor\Access\Custom\PermissionDictionary::MODULE_SETT_EDIT);
    }
}
