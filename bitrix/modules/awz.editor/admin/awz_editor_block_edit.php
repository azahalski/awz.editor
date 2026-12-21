<?php
namespace Awz\Editor;

use Awz\Editor\ItemBase as Item;
use Bitrix\Main\Loader;

define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('DisableEventsCheck', true);
define('NOT_CHECK_PERMISSIONS', true);
define('STOP_STATISTICS', true);
define('BX_SENDPULL_COUNTER_QUEUE_DISABLE', true);
define('STOP_CONVERSION', true);
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

if(!Loader::includeModule('iblock')) return;
if(!Loader::includeModule('awz.editor')) return;
if(!Loader::includeModule('fileman')) return;

/**
 * Страница редактирования блока для слайдера (урл /bitrix/admin/awz_editor_block_edit.php).
 * Рендерится штатным ядром: prolog_before + $APPLICATION->ShowHead() - все ассеты
 * (CJSCore, Extension, ресурсы FileInput/CHTMLEditor) подключаются стандартным конвейером.
 */
class PageEdit
{
    /** HTML расширения визуального редактора (собирается при построении формы, выводится в head) */
    protected static string $editorExtHtml = '';

    public static function show(int $id): void
    {
        global $APPLICATION, $USER;

        // режим панели стилей (propPanel): те же параметры, что у контроллера propPanel
        $prop = trim((string)($_REQUEST['PROP'] ?? 'default'));
        if ($prop === '') $prop = 'default';
        $isFull = (string)($_REQUEST['FULL'] ?? 'N') === 'Y';
        $propMode = isset($_REQUEST['PROP']);

        $error = '';
        $item = null;
        $name = '';
        $typeTitle = '';
        $typeClass = '';
        $topHtml = '';
        $sectionHtml = '';
        $formHtml = '';
        $rightsHtml = '';
        $usageHtml = '';
        $nameFieldHtml = '';
        $propMsg = '';

        if (!$USER->IsAuthorized()) {
            $error = 'Требуется авторизация';
        } else {
            $item = self::loadItem($id);
            if (!$item) {
                $error = 'Блок не найден';
            } elseif (!$item->canEdit()) {
                $error = 'Доступ запрещен';
            } else {
                $name = (string)$item->getName();
                $typeTitle = (string)$item::getTitle();
                $typeClass = $item::class.' ('.$item->getTypeCode().')';
                // форма строится ДО ShowHead: FileInput/CHTMLEditor регистрируют
                // свои ассеты в Asset, ShowHead ниже их выведет
                if ($propMode && !$isFull) {
                    // только панель стилей выбранного data-prop (и текст поля, если поле текстовое)
                    $formHtml = $item->getPropPanelHtml($prop, false);
                    $propMsg = self::buildPropMsgHtml($prop, false);
                } else {
                    foreach ($item::getFormConfig() as $code => $field) {
                        $formHtml .= $item->getEditFieldHtml((string)$code, (array)$field);
                    }
                    $rightsHtml = self::buildRightsHtml($item);
                    $topHtml = $item->getEditPageHeaderHtml();
                    $sectionHtml = self::buildSectionSelect($item);
                    $usageHtml = (string)$item->getUsageCount();
                    $nameFieldHtml = $item->renderNameFieldHtml();
                    if ($propMode) $propMsg = self::buildPropMsgHtml($prop, true);
                }
            }
        }

        // ресурсы ядра - в Asset до вывода head
        // наши расширения регистрируются в include.php модуля (CJSCore::RegisterExt);
        // подстраховка: явный require на случай, если include.php не был подключён загрузчиком
        \CJSCore::Init(['core', 'ajax', 'window', 'popup', 'dd', 'uploader', 'canvas', 'md5', 'fileman','fileinput', 'awz.editor', 'awz.editor.font']);
        \Bitrix\Main\UI\Extension::load(['ui.buttons', 'ui.forms', 'ui.icons', 'awz.editor', 'awz.editor.font']);

        //self::$editorExtHtml = (string)\Bitrix\Main\UI\Extension::getHtml('html_editor');
        //self::$editorExtHtml .= (string)\Bitrix\Main\UI\Extension::getHtml('awz.editor');
        //self::$editorExtHtml .= (string)\Bitrix\Main\UI\Extension::getHtml('awz.editor.font');

        echo self::buildPageHtml($id, $name, $formHtml, $rightsHtml, $error, $typeTitle, $typeClass, $topHtml, $sectionHtml, $usageHtml, $nameFieldHtml, $propMsg, $propMode, $prop);

    }

    /**
     * Плашка панели стилей: выбранное поле и кнопка «Полные настройки»
     * (full=1 - все настройки блока) / «Только стили» для полного режима.
     */
    protected static function buildPropMsgHtml(string $prop, bool $isFull = false): string
    {
        $prop = trim($prop);
        $isBlock = $prop === '' || $prop === 'default';
        $label = $isBlock ? 'Оформление блока' : $prop;
        $msg = $isFull
            ? 'Показаны все настройки блока.'
            : ('Показаны только настройки стилей'
                .($isBlock ? ' блока (оформление).' : ' поля <b>'.htmlspecialcharsbx($label).'</b> (и его текст, если поле текстовое).')
                .' Остальные настройки блока скрыты.');
        $url = '/bitrix/admin/awz_editor_block_edit.php?ID='.(int)($_REQUEST['ID'] ?? 0)
            .'&PROP='.urlencode($prop)
            .'&lang=ru';
        $action = $isFull
            ? '<button type="button" class="awz-prop-only-link" data-prop-url="'.htmlspecialcharsbx($url.'&FULL=N').'">Только стили</button>'
            : '<button type="button" class="awz-prop-full-link" data-prop-url="'.htmlspecialcharsbx($url.'&FULL=Y').'">Полные настройки</button>';
        return '<div class="awz-prop-msg">'
            .'<div class="awz-prop-msg-text">'.$msg.'</div>'
            .'<div class="awz-prop-msg-actions">'.$action.'</div>'
            .'</div>';
    }

    /** Загрузка блока по id (аналог Controller\Api::loadItem) */
    protected static function loadItem(int $id): ?Item
    {
        $row = Item::loadRow($id);
        if (!$row) {
            return null;
        }
        $type = (string)($row['PROPERTIES']['TYPE']['VALUE'] ?? '');
        $class = $type !== '' && class_exists($type)
            ? $type
            : (Items\Registry::resolveClass($type) ?? '');
        if ($class === '' || !class_exists($class)) {
            return null;
        }
        /** @var Item $item */
        return $class::load($id);
    }

    /** Селект раздела инфоблока (0 - без раздела) */
    protected static function buildSectionSelect(Item $item): string
    {
        $current = (int)($item->getRaw()['IBLOCK_SECTION_ID'] ?? 0);
        $options = '<option value="0"'.($current === 0 ? ' selected' : '').'>Без раздела</option>';
        $res = \CIBlockSection::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => Iblock::getIblockId()],
            false,
            ['ID', 'NAME']
        );
        while ($sec = $res->Fetch()) {
            $options .= '<option value="'.(int)$sec['ID'].'"'.($current === (int)$sec['ID'] ? ' selected' : '').'>'
                .htmlspecialcharsbx((string)$sec['NAME']).'</option>';
        }
        return '<div class="awz-field"><label>Раздел</label>'
            .'<select id="awzSection" class="awz-editor-select">'.$options.'</select></div>';
    }

    /** HTML прав по ролям (форма редактирования ACCESS) */
    protected static function buildRightsHtml(Item $item): string
    {
        $access = $item->getAccess();
        $roles = [];
        $rolesRes = Access\Tables\RoleTable::query()->addSelect('ID')->addSelect('NAME')->exec();
        foreach ($rolesRes as $role) {
            $roles[] = $role;
        }
        if (!$roles) return '';
        $canEditRight = Access\AccessController::isEditRight();
        // общие права ролей на все блоки: соответствующие переключатели отключаются
        $globalRoles = [
            'view' => Access\AccessController::getPermissionRoles(
                (string)Access\Custom\PermissionDictionary::MODULE_ITEM_VIEW
            ),
            'edit' => Access\AccessController::getPermissionRoles(
                (string)Access\Custom\PermissionDictionary::MODULE_ITEM_EDIT
            ),
            'delete' => Access\AccessController::getPermissionRoles(
                (string)Access\Custom\PermissionDictionary::MODULE_ITEM_DELETE
            ),
            'rollback' => Access\AccessController::getPermissionRoles(
                (string)Access\Custom\PermissionDictionary::MODULE_ITEM_ROLLBACK
            ),
        ];
        $result = '<div class="awz-rights"><b>Права по ролям</b>';
        if (!$canEditRight) {
            $result .= ' <span class="awz-rights-ro">(только просмотр)</span>';
        }
        $rights = ['view' => 'просмотр', 'edit' => 'редактирование', 'delete' => 'удаление', 'rollback' => 'откат'];
        $result .= '<div class="awz-rights-table"><div class="awz-rights-head">'
            .'<span class="awz-rights-role">Роль</span>';
        foreach ($rights as $label) {
            $result .= '<span class="awz-rights-col">'.$label.'</span>';
        }
        $result .= '</div>';
        $idx = 0;
        foreach ($roles as $role) {
            $roleKey = (string)$role['NAME'];
            $roleId = (int)$role['ID'];
            $isGuestRole = \Awz\Editor\PageRights::isGuestRole($roleKey);
            $rowClassFull = 'awz-rights-row'.($isGuestRole ? ' awz-rights-row-guest' : '');
            $result .= '<div class="'.$rowClassFull.'" data-role="'.htmlspecialcharsbx($roleKey).'">'
                .'<span class="awz-rights-role">'.htmlspecialcharsbx($roleKey).'</span>';
            foreach ($rights as $right => $label) {
                $inputId = 'awz-rights-'.$idx.'-'.$right;
                $isGlobal = !empty($globalRoles[$right][$roleId]);
                $checked = ($isGlobal || (($access[$roleKey][$right] ?? '') === 'Y')) ? ' checked' : '';
                if ($isGuestRole) {
                    // роль «Гость»: редактируется только право «просмотр»,
                    // остальные права заблокированы всегда
                    $disabled = ($canEditRight && $right === 'view') ? '' : ' disabled';
                    $title = $right === 'view'
                        ? ''
                        : ' title="Роль «Гость»: доступен только просмотр"';
                } else {
                    // глобально заданное право роли заблокировано для правки,
                    // неактивные права можно включать/выключать
                    $disabled = ($canEditRight && !$isGlobal) ? '' : ' disabled';
                    $title = $isGlobal ? ' title="Право задано глобально для роли"' : '';
                }
                $result .= '<div class="form-check form-switch awz-rights-switch">'
                    .'<input class="form-check-input awz-editor-right" type="checkbox" role="switch" data-right="'.$right.'" id="'.$inputId.'"'.$checked.$disabled.$title.'>'
                    .'<label class="form-check-label" for="'.$inputId.'">'.$label.'</label>'
                    .'</div>';
            }
            $result .= '</div>';
            $idx++;
        }
        $result .= '</div></div>';
        return $result;
    }

    /** Полный HTML страницы (стили + ShowHead + форма + JS сохранения) */
    protected static function buildPageHtml(int $id, string $name, string $formHtml, string $rightsHtml, string $error, string $typeTitle = '', string $typeClass = '', string $topHtml = '', string $sectionHtml = '', string $usageHtml = '', string $nameFieldHtml = '', string $propMsg = '', bool $propMode = false, string $prop = 'default'): string
    {
        global $APPLICATION;
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'.htmlspecialcharsbx($name ?: 'Блок').'</title>'
            .'<style>'
            .'.awz-editor-logo{background:url("/bitrix/css/awz.editor/logo-v9.svg") no-repeat center/contain;display:inline-block;flex:0 0 auto}'
            .'body{font-family:-apple-system,Segoe UI,Arial,sans-serif;font-size:14px;margin:0;padding:24px;color:#222}'
            .'.awz-type{margin-bottom:2px;color:#8a93a0;font-size:11px;text-transform:uppercase;letter-spacing:.6px}'
            .'.awz-type-class{color:#98a1ad;font-size:11px}'
            .'.awz-head{display:flex;gap:24px;align-items:center;margin-bottom:4px}'
            .'.awz-head .awz-editor-logo{width:100px;height:52px;margin-left:-6px}'
            .'.awz-head-side{flex:0 0 auto}'
            .'.awz-head-usage{margin-left:auto;font-size:12px;color:#555;white-space:nowrap}'
            .'.awz-head-side .awz-sb{margin:0}'
            .'.awz-head-side .awz-sb-label{margin-bottom:2px}'
            .'.awz-field{margin-bottom:16px}.awz-field label,.awz-field-head label{display:block;margin-bottom:6px;color:#222;font-weight:700}'
            .'.awz-field-head{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:6px}'
            .'.awz-field-styles-links{display:inline-flex;gap:10px;white-space:nowrap;margin-left:12px}'
            .'.awz-field-styles-link,.awz-field-styles-copy,.awz-field-styles-paste{font-size:11px;color:#2f6db5;cursor:pointer;text-decoration:none;opacity:.85}'
            .'.awz-field-styles-copy:hover,.awz-field-styles-paste:hover,.awz-field-styles-link:hover{text-decoration:underline;opacity:1}'
            .'.awz-field-styles-link.active{color:#c00}'
            .'#awzEditForm > .awz-field-wrap:not(:first-child),#awzEditForm > .awz-field:not(:first-child){border-top:1px solid #2f6db5;margin-top:16px;padding-top:16px}'
            .'.awz-form-sep{display:flex;align-items:center;gap:12px;margin:20px 0 12px;color:#98a1ad;font-size:11px;text-transform:uppercase;letter-spacing:.6px;white-space:nowrap}'
            .'.awz-form-sep:before,.awz-form-sep:after{content:"";flex:1;border-top:1px solid #e2e7ee}'
            .'.awz-editor-input{width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #d5dbe3;border-radius:4px;font:inherit}'
            .'.awz-editor-select{width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #d5dbe3;border-radius:4px;font:inherit;background:#fff}'
            .'.bxhtmled-iframe-cnt,.bxhtmled-textarea-cnt{height:370px !important;box-sizing:border-box}'
            .'.bxhtmled-container{width:100% !important;max-width:100% !important;table-layout:fixed}'
            .'.bxhtmled-editor-cnt{width:100% !important}'
            .'.bxhtmled-editor-cnt iframe{width:100% !important;display:block}'
            .'.bxhtmled-code-view{display:none !important}'
            .'.bxhtmled-iframe-cnt{background:#fff;border:1px solid #d5dbe3;border-radius:4px;overflow:hidden}'
            .'.bxhtmled-container{width:100%;box-sizing:border-box}'
            .'.bxhtmled-bar{position:relative}'
            .'.bxhtmled-area-btns{position:relative}'
            .'textarea.awz-editor-input{min-height:140px;resize:vertical}'
            .'.awz-rights{margin:16px 0;padding:12px;background:#f4f6f9;border-radius:6px}'
            .'.awz-rights>b{display:block;margin-bottom:8px;color:#222}'
            .'.awz-rights .awz-rights-table{border:1px solid #dbe2ea;border-radius:6px;overflow-x:auto;background:#fff}'
            .'.awz-rights .awz-rights-head,.awz-rights .awz-rights-row{display:grid;grid-template-columns:minmax(150px,1fr) minmax(120px,140px) minmax(150px,170px) minmax(110px,130px) minmax(120px,140px);align-items:center;column-gap:16px;padding:8px 12px;min-width:780px;box-sizing:border-box}'
            .'.awz-rights .awz-rights-head{background:#e9eef5;border-bottom:1px solid #dbe2ea;font-size:11px;font-weight:700;color:#5a6676;text-transform:uppercase;letter-spacing:.5px}'
            .'.awz-rights .awz-rights-row{border-bottom:1px solid #eef2f6;margin:0}'
            .'.awz-rights .awz-rights-row:last-child{border-bottom:0}'
            .'.awz-rights .awz-rights-role{font-weight:600;color:#222;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            .'.awz-rights .awz-rights-head .awz-rights-role{color:#5a6676;font-weight:700}'
            .'.awz-rights .awz-rights-col{white-space:nowrap}'
            .'.awz-rights .awz-rights-switch{display:inline-flex;align-items:center;gap:7px;justify-self:start;margin:0;padding:0;min-height:0;cursor:pointer}'
            .'.awz-rights .awz-rights-switch .form-check-input{appearance:none;-webkit-appearance:none;box-sizing:border-box;flex:0 0 auto;float:none;width:34px;height:18px;margin:0;padding:0;border:0;border-radius:9px;background-color:#aeb8c4;background-image:radial-gradient(circle,#fff 0,#fff 5.5px,transparent 6px);background-repeat:no-repeat;background-size:14px 14px;background-position:2px center;cursor:pointer;opacity:1;transition:background-color .15s,background-position .15s}'
            .'.awz-rights .awz-rights-switch .form-check-input:checked{background-color:#2f6db5;background-position:calc(100% - 2px) center}'
            .'.awz-rights .awz-rights-switch .form-check-input:focus{outline:0;box-shadow:0 0 0 2px rgba(47,109,181,.25)}'
            .'.awz-rights .awz-rights-switch .form-check-input:disabled{cursor:default;opacity:.5}'
            .'.awz-rights .awz-rights-switch .form-check-label{margin:0;padding:0;color:#333;font-size:13px;line-height:1.2;cursor:pointer;user-select:none}'
            .'.awz-rights .awz-rights-switch .form-check-input:disabled + .form-check-label{cursor:default;color:#8a93a0}'
            .'.awz-error{color:#c00;padding:12px}'
            .'.awz-btns{margin-top:24px;display:flex;gap:12px}'
            .'.awz-btn{padding:9px 26px;border:0;border-radius:4px;font:inherit;cursor:pointer}'
            .'.awz-btn-ok{background:#2f6db5;color:#fff}.awz-btn-cancel{background:#e9edf2;color:#333}'
            .'.awz-admin-link{margin-left:auto;align-self:center;font-size:13px;color:#2f6db5;text-decoration:none}'
            .'.awz-admin-link:hover{text-decoration:underline}'
            .Item::getPreviewFieldCss()
            .'</style>'
            .self::$editorExtHtml;
            echo $html;
            $APPLICATION->ShowHead();
            $html = '</head><body class="awz-editor-body">';
        if ($error !== '') {
            $html .= '<div class="awz-error">'.htmlspecialcharsbx($error).'</div>';
        } else {
            $headInfo = '';
            if ($typeTitle !== '') {
                $headInfo = '<div class="awz-type">Тип блока: '.htmlspecialcharsbx(mb_strtoupper($typeTitle)).'</div>'
                    .'<div class="awz-type-class">'.htmlspecialcharsbx($typeClass).'</div>';
            }
            $html .= '<div class="awz-head">'
                .'<div class="awz-editor-logo" title="AWZ редактор"></div>'
                .'<div class="awz-head-info">'.$headInfo.'</div>'
                .'<div class="awz-head-side">'.$topHtml.'</div>'
                .($usageHtml !== '' ? '<div class="awz-head-usage">Используется раз: <b>'.$usageHtml.'</b></div>' : '')
                .'</div>'
                .($propMsg !== '' ? $propMsg : '')
                .'<form onsubmit="return false;" id="awzEditForm">'
                .($nameFieldHtml !== '' ? $nameFieldHtml
                    : '<div class="awz-field"><label>Название</label>'
                    .'<input type="text" class="awz-editor-input" id="awzName" value="'.htmlspecialcharsbx($name).'"></div>')
                .$sectionHtml
                .$formHtml
                .$rightsHtml
                .'<div class="awz-btns">'
                .'<button type="button" class="awz-btn awz-btn-ok" id="awzSave">OK</button>'
                .'<button type="button" class="awz-btn awz-btn-cancel" id="awzCancel">Отмена</button>'
                .($id > 0 ? '<a class="awz-admin-link" target="_blank" href="/bitrix/admin/iblock_element_edit.php?ID='.$id.'&IBLOCK_ID='.(int)Iblock::getIblockId().'&active_tab=edit&lang=ru">Редактировать в админ-панели</a>' : '')
                .'</div></form>'
                .self::buildPageScript($id, $name, $propMode, $prop);
        }
        $html .= '</body></html>';
        return $html;
    }

    /** JS страницы: сбор полей, сохранение itemSave/rightsSave, закрытие слайдера */
    protected static function buildPageScript(int $id, string $name, bool $propMode = false, string $prop = 'default'): string
    {
        $sessid = bitrix_sessid();
        // активный сайт (LID) для BX.message('SITE_ID'): у кастомной страницы нет полного
        // админ-пролога, и без этого сообщения ajax-запросы (uploader, userOption)
        // уходят с siteId='ru', которого может не быть -> "Incorrect site: ru"
        $site = \Bitrix\Main\SiteTable::getList([
            'order' => ['SORT' => 'ASC'],
            'filter' => ['ACTIVE' => 'Y'],
            'limit' => 1,
        ])->fetch();
        $siteId = $site ? (string)$site['LID'] : 's1';
        return '<script>'
            .'if (window.BX){ BX.message({"SITE_ID": '.\Bitrix\Main\Web\Json::encode($siteId).'}); }'
            .'window.awzId = '.(int)$id.';'
            .'window.awzSessid = '.\Bitrix\Main\Web\Json::encode($sessid).';'
            .'window.awzName = '.\Bitrix\Main\Web\Json::encode($name).';'
            .'window.awzPropMode = '.($propMode ? 'true' : 'false').';'
            .'window.awzProp = '.\Bitrix\Main\Web\Json::encode($prop).';'
            .'window.awzEditorFix = function(){'
            .'  if (!window.BXHtmlEditor || !BXHtmlEditor.editors) return;'
            .'  Object.keys(BXHtmlEditor.editors).forEach(function(k){'
            .'    var ed = BXHtmlEditor.editors[k];'
            .'    var root = (ed && ed.pEditor && (ed.pEditor.pEditorContainer || ed.pEditor.oTable)) || null;'
            .'    if (root){ root.style.width = "100%"; var tbl = (root.tagName === "TABLE") ? root : root.querySelector("table"); if (tbl) tbl.style.width = "100%"; }'
            .'    var cv = document.querySelector(".bxhtmled-code-view");'
            .'    if (cv) cv.style.display = "none";'
            .'    document.querySelectorAll(".bxhtmled-container, .bxhtmled-editor-cnt, .bxhtmled-editor-cnt iframe").forEach(function(n){ n.style.width = "100%"; });'
            .'  });'
            .'}'
            .';window.setTimeout(awzEditorFix, 400); window.setTimeout(awzEditorFix, 1200);'
            // ссылки панели стилей в головах полей: инжект на самой странице -
            // не зависит от версии itembase (копирование/вставка значений панели).
            // Клик по ссылкам НЕ вешается здесь - его обрабатывает panels.js
            // (делегированно), дубль обработчика дает двойной тоггл - панель «не открывается»
            .'window.awzStylesLinks = function(){'
            .'  document.querySelectorAll(".awz-field-head").forEach(function(head){'
            .'    if (head.querySelector(".awz-field-styles-copy")) return;'
            .'    if (!head.parentElement.querySelector(".awz-field-styles")) return;'
            .'    var sp = document.createElement("span");'
            .'    sp.className = "awz-field-styles-links";'
            .'    if (!head.querySelector(".awz-field-styles-link")){'
            .'      sp.innerHTML += \'<a href="#" class="awz-field-styles-link">стили</a>\';'
            .'    }'
            .'    sp.innerHTML += \'<a href="#" class="awz-field-styles-copy">скопировать стили</a><a href="#" class="awz-field-styles-paste">вставить стили</a>\';'
            .'    head.appendChild(sp);'
            .'  });'
            .'};'
            .'window.setTimeout(awzStylesLinks, 200); window.setTimeout(awzStylesLinks, 900);'
            .'function awzCollect(){'
            .'  var params = {};'
            .'  document.querySelectorAll(".awz-editor-input").forEach(function(inp){'
            .'    params[inp.getAttribute("data-field")] = (inp.type === "checkbox") ? (inp.checked ? "Y" : "") : inp.value;'
            .'  });'
            .'  document.querySelectorAll(".awz-lhe-id").forEach(function(marker){'
            .'    var code = marker.getAttribute("data-field");'
            .'    var edId = marker.getAttribute("data-editor");'
            // CHTMLEditor: контент берется из BXHtmlEditor.editors[id]
            .'    var ned = (window.BXHtmlEditor && window.BXHtmlEditor.editors) ? window.BXHtmlEditor.editors[edId] : null;'
            .'    if (ned && ned.GetContent) { params[code] = ned.GetContent(); return; }'
            // фолбэк: CLightHTMLEditor (window[<id>].Save()) или textarea от редактора
            .'    var editor = window[edId];'
            .'    if (editor && editor.Save){ try { editor.Save(); } catch(e) {} }'
            .'    var ta = document.getElementsByName("params[" + code + "]")[0];'
            .'    if (ta) params[code] = ta.value;'
            .'  });'
            .'  var access = {};'
            .'  document.querySelectorAll(".awz-rights-row").forEach(function(row){'
            .'    var role = row.getAttribute("data-role");'
            .'    access[role] = {};'
            .'    row.querySelectorAll(".awz-editor-right").forEach(function(chk){'
            .'      access[role][chk.getAttribute("data-right")] = chk.checked ? "Y" : "N";'
            .'    });'
            .'  });'
            // ITEMS[<fileId>][TITLE|TEXT]: PHP не парсит вложенные скобки в ключах -
            // сворачиваем в один JSON-параметр params[ITEMS]
            .'  var items = {};'
            .'  Object.keys(params).forEach(function(k){'
            .'    var m = k.match(/^ITEMS\\[(\\d+)\\]\\[(TITLE|TEXT)\\]$/);'
            .'    if (!m) return;'
            .'    items[m[1]] = items[m[1]] || {};'
            .'    items[m[1]][m[2]] = params[k];'
            .'    delete params[k];'
            .'  });'
            .'  if (Object.keys(items).length) params.ITEMS = JSON.stringify(items);'
            // свои параметры компонента (строки .awz-cp-row) - в один JSON-параметр CUSTOM_PARAMS
            .'  if (document.querySelector(".awz-cp-wrap")) {'
            .'    var cps = [];'
            .'    document.querySelectorAll(".awz-cp-row").forEach(function(r){'
            .'      var nI = r.querySelector(".awz-cp-name"), vI = r.querySelector(".awz-cp-val");'
            .'      if (!nI || !vI) return;'
            .'      var n = nI.value.trim();'
            .'      if (n === "") return;'
            .'      cps.push({NAME: n, VALUE: vI.value});'
            .'    });'
            .'    params.CUSTOM_PARAMS = JSON.stringify(cps);'
            .'  }'
            // стандартные параметры компонента SP[<code>] - PHP не парсит такие ключи,
            // сворачиваем в один JSON-параметр params[SP]
            .'  if (document.querySelector(".awz-sp-wrap")) {'
            .'    var sp = {};'
            .'    Object.keys(params).forEach(function(k){'
            .'      var m = k.match(/^SP\\[([^\\]]+)\\]$/);'
            .'      if (!m) return;'
            .'      sp[m[1]] = params[k];'
            .'      delete params[k];'
            .'    });'
            .'    params.SP = JSON.stringify(sp);'
            .'  }'
            .'  return {params: params, access: access};'
            .'}'
            .'function awzClose(){'
            .'  try { window.top.BX.SidePanel.Instance.close(); } catch(e) {}'
            .'}'
            .'function awzPost(action, fd){'
            .'  return fetch("/bitrix/services/main/ajax.php?action=awz:editor.api.editor." + action, {method: "POST", body: fd, credentials: "same-origin"})'
            .'    .then(function(r){ return r.json(); });'
            .'}'
            // свои параметры компонента: добавление/удаление строк (делегирование, один обработчик на страницу)
            .'if (!window.awzCpInit) { window.awzCpInit = 1;'
            .'  document.addEventListener("click", function(e){'
            .'    var t = e.target && e.target.closest ? e.target.closest(".awz-cp-add,.awz-cp-del") : null;'
            .'    if (!t) return;'
            .'    var wrap = t.closest(".awz-cp-wrap");'
            .'    if (!wrap) return;'
            .'    if (t.classList.contains("awz-cp-add")) {'
            .'      var d = document.createElement("div");'
            .'      d.className = "awz-cp-row awz-edt-d-flex awz-edt-gap-2 awz-edt-align-items-center awz-edt-mb-2";'
            .'      d.innerHTML = \'<input type="text" class="awz-cp-name awz-editor-input" placeholder="Код параметра" style="flex:0 0 40%"><input type="text" class="awz-cp-val awz-editor-input" placeholder="Значение" style="flex:1"><button type="button" class="awz-edt-btn awz-edt-btn-sm awz-edt-btn-outline-danger awz-cp-del" title="Удалить">&times;</button>\';'
            .'      wrap.insertBefore(d, wrap.querySelector(".awz-cp-actions"));'
            .'    } else {'
            .'      var row = t.closest(".awz-cp-row");'
            .'      if (row) {'
            .'        if (wrap.querySelectorAll(".awz-cp-row").length > 1) { row.remove(); }'
            .'        else { row.querySelectorAll("input").forEach(function(i){ i.value = ""; }); }'
            .'      }'
            .'    }'
            .'  });'
            .'}'
            .'document.getElementById("awzSave").addEventListener("click", function(){'
            .'  var data = awzCollect();'
            .'  window.awzHasFiles = false;'
            .'  var fd = new FormData();'
            .'  fd.append("sessid", window.awzSessid);'
            .'  fd.append("id", window.awzId);'
            .'  var nameEl = document.getElementById("awzName");'
            .'  fd.append("name", nameEl ? nameEl.value : (window.awzName || ""));'
            .'  var secEl = document.getElementById("awzSection");'
            .'  if (secEl) fd.append("section", secEl.value);'
            .'  Object.keys(data.params).forEach(function(k){ fd.append("params["+k+"]", data.params[k]); });'
            .'  document.querySelectorAll(\'input[type="file"][name^="file["]\').forEach(function(inp){'
            .'    if (inp.files && inp.files[0]){ fd.append(inp.name, inp.files[0]); window.awzHasFiles = true; }'
            .'  });'
            // значения FileInput (токен uploader после ajax-загрузки) - скрытые инпуты file[CODE];
            // мультизагрузчик шлет дескрипторы с одинаковыми ключами file[CODE][name|type|tmp_name|size] -
            // раскладываем по слотам file[CODE][<slot>][...], иначе в PHP перезаписывается всё, кроме последнего
            .'  var slot = {};'
            .'  document.querySelectorAll(\'input[name^="file["]\').forEach(function(inp){'
            .'    var m = inp.name.match(/^file\\[([^\\]]+)\\]\\[(name|type|tmp_name|size)\\]$/);'
            .'    if (m){'
            .'      window.awzHasFiles = true;'
            .'      var code = m[1], key = m[2];'
            .'      slot[code] = slot[code] || 0;'
            .'      if (key === "name") slot[code]++;'
            .'      inp.name = "file[" + code + "][" + slot[code] + "][" + key + "]";'
            .'    }'
            .'    var md = inp.name.match(/^file\\[([^\\]]+)\\]\\[[^\\]]+\\]\\[del\\]$/);'
            .'    if (md && inp.checked){ window.awzHasFiles = true; }'
            .'    if (inp.type !== "file" && inp.value && !(inp.type === "checkbox" && !inp.checked)) fd.append(inp.name, inp.value);'
            .'  });'
            // своя кнопка удаления файла: флаг file_del[CODE]=Y
            .'  document.querySelectorAll(\'input[name^="file_del["]\').forEach(function(inp){'
            .'    if (inp.value){ fd.append(inp.name, inp.value); window.awzHasFiles = true; }'
            .'  });'
            .'  awzPost("itemSave", fd)'
            .'    .then(function(res){'
  .'      if (res.status !== "success" || ((res.errors||[]).length && (res.data||{}).fileError)){ alert((res.errors||[]).map(function(e){return e.message;}).join("\\n") || "Save error"); return null; }'
  .'      var fdr = new FormData();'
            .'      fdr.append("sessid", window.awzSessid);'
            .'      fdr.append("id", window.awzId);'
            .'      Object.keys(data.access).forEach(function(role){'
            .'        Object.keys(data.access[role]).forEach(function(r){'
            .'          fdr.append("access["+role+"]["+r+"]", data.access[role][r]);'
            .'        });'
            .'      });'
            .'      if (Object.keys(data.access).length) return awzPost("rightsSave", fdr);'
            .'    })'
            .'    .then(function(){'
            .'      try {'
            .'        window.top.document.dispatchEvent(new CustomEvent("awz-editor:block-saved", {detail: {id: window.awzId}}));'
            .'      } catch(e) {'
            .'        window.top.location.reload();'
            .'      }'
            // после сохранения с новыми файлами перезагружаем форму слайдера -
            // у новых изображений появятся поля заголовка/описания
            .'      if (window.awzHasFiles){ location.reload(); } else if (!window.awzPropMode){ awzClose(); }'
            .'    });'
            .'});'
            // кнопки панели стилей: «Полные настройки» / «Только стили» - перезагрузка в том же слайдере
            .'if (!window.awzPropNavInit) { window.awzPropNavInit = 1;'
            .'  document.addEventListener("click", function(e){'
            .'    var b = e.target && e.target.closest ? e.target.closest("[data-prop-url]") : null;'
            .'    if (!b) return;'
            .'    e.preventDefault();'
            .'    var u = b.getAttribute("data-prop-url") || "";'
            .'    if (u) window.location.href = u;'
            .'  });'
            .'}'
            .'document.getElementById("awzCancel").addEventListener("click", function(){ awzClose(); });'
.'if (!window.awzFileDelInit) { window.awzFileDelInit = 1;'
.'  document.addEventListener("click", function(e){'
.'    var b = e.target && e.target.closest ? e.target.closest(".awz-file-del-btn") : null;'
.'    if (!b) return;'
.'    e.preventDefault();'
.'    var code = b.getAttribute("data-code") || "";'
.'    var field = b.closest(".awz-field");'
.'    if (!code || !field) return;'
.'    var flag = field.querySelector(\'input[name="file_del[\' + code + \']"]\');'
.'    if (flag) flag.value = "Y";'
.'    field.querySelectorAll(\'input[name^="file[\' + code + \']"]\').forEach(function(inp){ inp.value = ""; });'
.'    field.querySelectorAll(".awz-file-preview").forEach(function(n){ n.style.display = "none"; });'
.'    b.textContent = "Файл будет удалён при сохранении";'
.'    b.disabled = true;'
.'  });'
.'}'
            .'</script>';
    }
}

PageEdit::show((int)($_REQUEST['ID'] ?? 0));
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/epilog_after.php');
?>
