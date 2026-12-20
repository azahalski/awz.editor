<?php
namespace Awz\Editor\Access\Custom\Rules;

class ItemEdit extends ItemRule
{
    protected const RIGHT_CODE = 'edit';
    protected const GLOBAL_PERMISSION = \Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_EDIT;

    protected function checkDefault(): bool
    {
        // без индивидуальных настроек блок редактируют те, кто может редактировать настройки модуля
        return (bool)$this->user->getPermission(\Awz\Editor\Access\Custom\PermissionDictionary::MODULE_SETT_EDIT);
    }
}
