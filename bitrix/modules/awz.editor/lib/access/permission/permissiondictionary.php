<?php
namespace Awz\Editor\Access\Permission;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);

abstract class PermissionDictionary
    extends \Bitrix\Main\Access\Permission\PermissionDictionary
{
    public const MODULE_SETT_VIEW = 96;
    public const MODULE_SETT_EDIT = 97;
    public const MODULE_RIGHT_VIEW = 98;
    public const MODULE_RIGHT_EDIT = 99;
    public const MODULE_ITEM_VIEW = 100;
    public const MODULE_ITEM_EDIT = 101;
    public const MODULE_ITEM_DELETE = 102;
    public const MODULE_ITEM_ROLLBACK = 103;
    public const MODULE_ITEM_ADD = 104;
    public const MODULE_ITEM_SORT = 105;
}