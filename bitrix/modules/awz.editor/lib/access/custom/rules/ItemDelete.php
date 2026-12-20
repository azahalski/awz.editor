<?php
namespace Awz\Editor\Access\Custom\Rules;

class ItemDelete extends ItemRule
{
    protected const RIGHT_CODE = 'delete';
    protected const GLOBAL_PERMISSION = \Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_DELETE;

    protected function checkDefault(): bool
    {
        // без индивидуальных настроек удаляют те, кто может редактировать настройки модуля
        return (bool)$this->user->getPermission(\Awz\Editor\Access\Custom\PermissionDictionary::MODULE_SETT_EDIT);
    }
}
