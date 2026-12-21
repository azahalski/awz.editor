<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;

Loader::includeModule('awz.editor');

class AwzEditorLandingblockComponent extends CBitrixComponent
{
    public function executeComponent()
    {
        // режим системы классов блоков на сайте задается компонентом (в админке всегда awz-edt-*)
        \Awz\Editor\ItemBase::setModeOverride((string)($this->arParams['STYLE_MODE'] ?? ''));
        // опциональное подключение Bootstrap 5 из состава компонента
        if (($this->arParams['USE_BOOTSTRAP'] ?? 'N') === 'Y') {
            \Bitrix\Main\Page\Asset::getInstance()->addCss('/bitrix/components/awz/editor.page/bootstrap-5.0.2-dist/css/bootstrap.min.css');
            \Bitrix\Main\Page\Asset::getInstance()->addJs('/bitrix/components/awz/editor.page/bootstrap-5.0.2-dist/js/bootstrap.bundle.min.js');
        }

        $this->arResult['ELEMENT_ID'] = (int)($this->arParams['ELEMENT_ID'] ?? 0);
        // предпросмотр версии отката (Versions::renderBlockFromData): блок из снимка без проверки прав;
        // ITEM_OVERRIDE - готовый объект блока (параметры/контент/права из снимка)
        $previewOnly = (string)($this->arParams['PREVIEW_ONLY'] ?? 'N') === 'Y';
        $override = $this->arParams['ITEM_OVERRIDE'] ?? null;
        $item = ($override instanceof \Awz\Editor\ItemBase)
            ? $override
            : \Awz\Editor\ItemBase::load($this->arResult['ELEMENT_ID']);
        if ($item) {
            $this->arResult['TYPE'] = $item::getTypeCode();
            $this->arResult['ITEM'] = $item;
            $this->arResult['CONTENT'] = $item->getViewHtml();
            // в предпросмотре версии блока не редактируются (только просмотр), права не проверяются
            $this->arResult['CAN_EDIT'] = !$previewOnly && !isset($_REQUEST['noedit']) && $item->canEdit();
            // скрытый блок (переключатель в форме рядом с названием):
            // для редактора - заглушка «Блок скрыт», для посетителей - блок не выводится
            $this->arResult['HIDDEN'] = (string)($this->arParams['PARAMS']['HIDDEN'] ?? '') === 'Y';
            if ($this->arResult['HIDDEN'] && $this->arResult['CAN_EDIT']) {
                $this->arResult['CONTENT'] = '<div class="awz-editor-hidden-note" style="padding:24px;text-align:center;border:2px dashed #ccd3dc;border-radius:8px;color:#697480;background:#f7f9fc;font-size:14px">Блок скрыт</div>';
            }
        } else {
            $this->arResult['ITEM'] = null;
            $this->arResult['CONTENT'] = '';
            $this->arResult['CAN_EDIT'] = false;
            $this->arResult['HIDDEN'] = false;
        }

        // расширение редактора (кнопки/палитра блоков) — только редакторам,
        // во время рендера страницы: ассеты успевают попасть в <head>
        if ($this->arResult['CAN_EDIT']) {
            \Bitrix\Main\UI\Extension::load(['ui.dialogs.messagebox', 'ui.sidepanel-content', 'awz.editor']);
        }

        // шрифты редактора (awz-edt-font-*): нужны всем посетителям — блоки используют эти классы
        \Bitrix\Main\UI\Extension::load(['awz.editor.font']);

        $this->includeComponentTemplate();
    }
}
