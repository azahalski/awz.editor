<?php
/**
 * Настройки модуля awz.editor: политика хранения снимков версий
 * (сколько дневных / недельных / месячных версий хранить).
 * Очистка — агент \Awz\Editor\Versions::agent() (раз в 30 минут,
 * шаг до 20 сек, записи младше 1 суток не трогаются).
 * Права доступа — в SidePanel через lib/Access/Include/ModuleRight.php.
 */
use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\UI\Extension;
use Awz\Editor\Access\AccessController;
use Awz\Editor\Access\Custom\ComponentConfig;

require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_admin_before.php');

global $APPLICATION;
$module_id = 'awz.editor';
Loc::loadMessages(__FILE__);

if (!\Bitrix\Main\Loader::includeModule($module_id)) {
    $APPLICATION->AuthForm(Loc::getMessage('AWZ_EDITOR_OPT_NO_MODULE'));
}

Extension::load('ui.sidepanel-content');
$request = Application::getInstance()->getContext()->getRequest();
$APPLICATION->SetTitle(Loc::getMessage('AWZ_EDITOR_OPT_TITLE'));

if ($request->get('IFRAME_TYPE') === 'SIDE_SLIDER') {
    require($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_admin_after.php');
    $configPermissions = new ComponentConfig();
    $arResult = [
        'USER_GROUPS' => $configPermissions->getUserGroups(),
        'ACCESS_RIGHTS' => $configPermissions->getAccessRights(),
    ];
    require_once(__DIR__.'/lib/Access/Include/ModuleRight.php');
    CMain::finalActions();
    die();
}

if (!$USER->IsAdmin() && !AccessController::isViewSettings()) {
    $APPLICATION->AuthForm(Loc::getMessage('AWZ_EDITOR_OPT_ACCESS'));
}

$applyDefaults = function () use ($module_id) {
    return [
        'DAILY' => Option::get($module_id, 'VERSION_DAILY', '7'),
        'WEEKLY' => Option::get($module_id, 'VERSION_WEEKLY', '4'),
        'MONTHLY' => Option::get($module_id, 'VERSION_MONTHLY', '3'),
        'TOOLBAR_FIXED' => Option::get($module_id, 'PAGE_TOOLBAR_FIXED', 'Y') === 'Y',
    ];
};

$saveUrl = $APPLICATION->GetCurPage(false).'?mid='.htmlspecialcharsbx($module_id).'&lang='.LANGUAGE_ID.'&mid_menu=1';

$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_bitrix_sessid() && ($USER->IsAdmin() || AccessController::isEditSettings())) {
    $daily = (int)($_POST['VERSION_DAILY'] ?? 7);
    $weekly = (int)($_POST['VERSION_WEEKLY'] ?? 4);
    $monthly = (int)($_POST['VERSION_MONTHLY'] ?? 3);
    if ($daily < 0) $daily = 0;
    if ($weekly < 0) $weekly = 0;
    if ($monthly < 0) $monthly = 0;
    Option::set($module_id, 'VERSION_DAILY', (string)$daily);
    Option::set($module_id, 'VERSION_WEEKLY', (string)$weekly);
    Option::set($module_id, 'VERSION_MONTHLY', (string)$monthly);
    Option::set($module_id, 'PAGE_TOOLBAR_FIXED', isset($_POST['PAGE_TOOLBAR_FIXED']) ? 'Y' : 'N');
    $saved = true;
}

$fields = $applyDefaults();

CopyDirFiles(
        $_SERVER['DOCUMENT_ROOT']."/bitrix/modules/".$module_id."/install/js/awz.editor/",
        $_SERVER['DOCUMENT_ROOT']."/bitrix/js/awz.editor/",
        true, true
);
CopyDirFiles(
        $_SERVER['DOCUMENT_ROOT']."/bitrix/modules/".$module_id."/install/css/",
        $_SERVER['DOCUMENT_ROOT']."/bitrix/css/awz.editor/",
        true, true
);

CopyDirFiles(
        $_SERVER['DOCUMENT_ROOT']."/bitrix/modules/".$module_id."/install/components/editor.landingblock/",
        $_SERVER['DOCUMENT_ROOT']."/bitrix/components/awz/editor.landingblock",
        true, true
);
CopyDirFiles(
        $_SERVER['DOCUMENT_ROOT']."/bitrix/modules/".$module_id."/install/components/editor.page/",
        $_SERVER['DOCUMENT_ROOT']."/bitrix/components/awz/editor.page",
        true, true
);

require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_admin_after.php');
?>
<form method="post" action="<?=$saveUrl?>">
    <?=bitrix_sessid_post()?>
    <?php
    $aTabs = [[
        'DIV' => 'edit1',
        'TAB' => Loc::getMessage('AWZ_EDITOR_OPT_TAB_MAIN'),
        'TITLE' => Loc::getMessage('AWZ_EDITOR_OPT_TAB_MAIN_TITLE'),
    ]];
    $tabControl = new CAdminTabControl('awzEditorOptions', $aTabs, false, true);
    $tabControl->Begin();
    $tabControl->BeginNextTab();
    if ($saved):
        CAdminMessage::ShowMessage([
            'TYPE' => 'OK',
            'MESSAGE' => Loc::getMessage('AWZ_EDITOR_OPT_SAVED'),
        ]);
    endif;
    ?>
    <tr>
        <td width="40%"><label for="awzVerDaily"><b><?=Loc::getMessage('AWZ_EDITOR_OPT_DAILY')?></b></label>
            <div class="descr"><?=Loc::getMessage('AWZ_EDITOR_OPT_DAILY_DESCR')?></div></td>
        <td width="60%"><input type="number" id="awzVerDaily" name="VERSION_DAILY" min="0" value="<?=htmlspecialcharsbx((string)$fields['DAILY'])?>" class="typeinput" size="5"></td>
    </tr>
    <tr>
        <td><label for="awzVerWeekly"><b><?=Loc::getMessage('AWZ_EDITOR_OPT_WEEKLY')?></b></label>
            <div class="descr"><?=Loc::getMessage('AWZ_EDITOR_OPT_WEEKLY_DESCR')?></div></td>
        <td><input type="number" id="awzVerWeekly" name="VERSION_WEEKLY" min="0" value="<?=htmlspecialcharsbx((string)$fields['WEEKLY'])?>" class="typeinput" size="5"></td>
    </tr>
    <tr>
        <td><label for="awzVerMonthly"><b><?=Loc::getMessage('AWZ_EDITOR_OPT_MONTHLY')?></b></label>
            <div class="descr"><?=Loc::getMessage('AWZ_EDITOR_OPT_MONTHLY_DESCR')?></div></td>
        <td><input type="number" id="awzVerMonthly" name="VERSION_MONTHLY" min="0" value="<?=htmlspecialcharsbx((string)$fields['MONTHLY'])?>" class="typeinput" size="5"></td>
    </tr>
    <tr>
        <td><label for="awzToolbarFixed"><b><?=Loc::getMessage('AWZ_EDITOR_OPT_TOOLBAR_FIXED')?></b></label>
            <div class="descr"><?=Loc::getMessage('AWZ_EDITOR_OPT_TOOLBAR_FIXED_DESCR')?></div></td>
        <td><input type="checkbox" id="awzToolbarFixed" name="PAGE_TOOLBAR_FIXED" value="Y"<?=$fields['TOOLBAR_FIXED'] ? ' checked' : ''?>></td>
    </tr>
    <tr>
        <td colspan="2" class="descr">
            <?=Loc::getMessage('AWZ_EDITOR_OPT_NOTE')?>
        </td>
    </tr>
    <?php
    $tabControl->Buttons([
        'back_url' => '/bitrix/admin/settings.php?mid='.htmlspecialcharsbx($module_id).'&lang='.LANGUAGE_ID,
    ]);
    if (AccessController::isViewRight()): ?>
        <button type="button" class="adm-btn" onclick="BX.SidePanel.Instance.open('<?=$saveUrl?>');return false;">
            <?=Loc::getMessage('AWZ_EDITOR_OPT_SECT2')?>
        </button>
    <?php endif;
    $tabControl->End();
    ?>
</form>
<?php
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/epilog_admin.php');
