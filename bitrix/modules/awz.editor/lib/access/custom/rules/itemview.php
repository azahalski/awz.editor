<?php
namespace Awz\Editor\Access\Custom\Rules;

class ItemView extends ItemRule
{
    protected const RIGHT_CODE = 'view';
    protected const GLOBAL_PERMISSION = \Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_VIEW;

    protected function checkDefault(): bool
    {
        // без индивидуальных настроек просмотр не выдаём автоматически:
        // в блоке просмотр может быть отключён для роли (матрица ACCESS блока)
        return false;
    }
}
