<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Awz\Editor\Access\AccessController;
use Awz\Editor\Iblock;
use Awz\Editor\ItemBase as Item;
use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;

Loader::includeModule('awz.editor');

class AwzEditorPageComponent extends CBitrixComponent
{
    public function executeComponent()
    {
        global $APPLICATION;

        // режим системы классов блоков на сайте задается компонентом (в админке всегда awz-edt-*)
        \Awz\Editor\ItemBase::setModeOverride((string)($this->arParams['STYLE_MODE'] ?? ''));

        $this->arResult['SYSTEM_IBLOCK_ID'] = Iblock::getIblockId();
        $this->arResult['PROPERTY_CODE'] = trim((string)($this->arParams['PROPERTY_CODE'] ?? ''));
        if ($this->arResult['PROPERTY_CODE'] === '') {
            $this->arResult['PROPERTY_CODE'] = 'PARAMS';
        }
        $this->arResult['INPUT_NAME'] = (string)($this->arParams['INPUT_NAME'] ?? '');
        // EDIT_MODE=JS: блоки не выводятся (они уже отрендерены первым, обычно кешируемым
        // вызовом без режима редактирования) - выводятся только конфиг и подключение
        // расширений редактора, кнопки цепляются к уже выведенным блокам по JS
        $this->arResult['JS_ONLY'] = trim((string)($this->arParams['EDIT_MODE'] ?? 'Y')) === 'JS';
        // ELEMENT_ID не задан: страница определяется хешем URL и создается автоматически;
        // ELEMENT_ID задан: страница ищется по id в любом ИБ (резолв по URL не используется)
        $this->arResult['ELEMENT_ID'] = $this->resolveElementId();
        $this->arResult['IBLOCK_ID'] = (int)($this->arResult['TARGET_IBLOCK_ID'] ?? 0) ?: (int)$this->arResult['SYSTEM_IBLOCK_ID'];
        $this->arResult['PROPERTY_ID'] = $this->getParamsPropertyId();
        $this->arResult['IDS'] = [];
        $this->arResult['BLOCKS'] = [];
        $this->arResult['CAN_VIEW'] = true;
        $this->arResult['CAN_ADD'] = false;
        $this->arResult['CAN_DELETE'] = false;
        $this->arResult['CAN_SORT'] = false;
        $this->arResult['CAN_ROLLBACK'] = false;
        $this->arResult['CAN_RIGHTS'] = false;
        $this->arResult['CAN_EDIT'] = false;

        $pageId = (int)$this->arResult['ELEMENT_ID'];
        $anyBlockEditable = false;
        if ($pageId) {
            $this->arResult['CAN_VIEW'] = \Awz\Editor\PageRights::can($pageId, \Awz\Editor\PageRights::RIGHT_VIEW);
            if ($this->arResult['CAN_VIEW'] && !$this->arResult['JS_ONLY']) {
                $this->arResult['IDS'] = $this->loadPageIds();
                $this->arResult['IDS'] = $this->mergeParentBlocks($this->arResult['IDS']);
                foreach ($this->arResult['IDS'] as $id) {
                    $item = Item::load($id);
                    if ($item && $item->canView()) {
                        $this->arResult['BLOCKS'][] = $item;
                        if ($item->canEdit()) {
                            $anyBlockEditable = true;
                        }
                    }
                }
            }
            $this->arResult['CAN_ADD'] = \Awz\Editor\PageRights::can($pageId, \Awz\Editor\PageRights::RIGHT_ADD);
            $this->arResult['CAN_DELETE'] = \Awz\Editor\PageRights::can($pageId, \Awz\Editor\PageRights::RIGHT_DELETE);
            $this->arResult['CAN_SORT'] = \Awz\Editor\PageRights::can($pageId, \Awz\Editor\PageRights::RIGHT_SORT);
            $this->arResult['CAN_ROLLBACK'] = \Awz\Editor\PageRights::can($pageId, \Awz\Editor\PageRights::RIGHT_ROLLBACK);
            $this->arResult['CAN_RIGHTS'] = AccessController::isEditRight();
        }

        $this->arResult['CAN_EDIT'] = $pageId > 0
            && $this->arParams['EDIT_MODE'] !== 'N'
            && !isset($_REQUEST['noedit'])
            && $this->arResult['CAN_VIEW']
            && ($this->arResult['CAN_ADD'] || $this->arResult['CAN_DELETE'] || $this->arResult['CAN_SORT']
                || $this->arResult['CAN_RIGHTS'] || $anyBlockEditable);

        if ($this->arResult['CAN_EDIT']) {
            \Bitrix\Main\UI\Extension::load(['ui.dialogs.messagebox', 'ui.sidepanel-content', 'awz.editor']);
        }
        // фиксация панели редактора у нижнего края, когда она не видна (настройка модуля, по умолчанию включена)
        $this->arResult['TOOLBAR_FIXED'] = \Bitrix\Main\Config\Option::get('awz.editor', 'PAGE_TOOLBAR_FIXED', 'Y') === 'Y';
        \Bitrix\Main\UI\Extension::load(['ui.dialogs.messagebox', 'ui.sidepanel-content', 'awz.editor.font']);

        $this->includeComponentTemplate();
    }

    /**
     * Определение страницы-контейнера:
     *  - ELEMENT_ID задан числом и элемент найден — поиск по ID (в любом ИБ,
     *    целевой ИБ = ИБ найденного элемента);
     *  - ELEMENT_ID задан, но не найден — 0 (фолбэка на URL нет: страница задана явно);
     *  - ELEMENT_ID не задан (0) — хеш md5 текущего URL ($APPLICATION->getCurPage(false)),
     *    поиск по CODE; если страницы нет — автоматическое создание
     *    (имя из getTitle, пусто — «auto-<хеш>», CODE = хеш).
     */
    protected function resolveElementId(): int
    {
        global $APPLICATION;

        $param = trim((string)($this->arParams['ELEMENT_ID'] ?? ''));
        if ($param !== '' && (string)(int)$param === $param && (int)$param > 0) {
            // поиск по ID без привязки к ИБ (элемент может быть не в системном ИБ)
            $res = \CIBlockElement::GetList(
                [],
                ['ID' => (int)$param, 'CHECK_PERMISSIONS' => 'N'],
                false, false, ['ID', 'IBLOCK_ID']
            );
            if ($row = $res->Fetch()) {
                $this->arResult['TARGET_IBLOCK_ID'] = (int)$row['IBLOCK_ID'];
                return (int)$param;
            }
            // ID не найден (удалён) — URL-резолв не применяем
            return 0;
        }

        $iblockId = (int)$this->arResult['SYSTEM_IBLOCK_ID'];
        if (!$iblockId) return 0;

        // хеш URL — поиск по CODE (активные, детерминированный порядок: свежий SORT/ID)
        $hash = md5($APPLICATION->getCurPage(false));
        $res = \CIBlockElement::GetList(
            ['SORT' => 'ASC', 'ID' => 'DESC'],
            ['CODE' => $hash, 'IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'CHECK_PERMISSIONS' => 'N'],
            false, false, ['ID']
        );
        if ($row = $res->Fetch()) {
            $this->arResult['TARGET_IBLOCK_ID'] = $iblockId;
            return (int)$row['ID'];
        }

        // автосоздание страницы по хешу
        $this->arResult['TARGET_IBLOCK_ID'] = $iblockId;
        $name = trim((string)$APPLICATION->getTitle(false));
        if ($name === '') {
            $name = 'auto-'.$hash;
        }
        $el = new \CIBlockElement();
        $id = (int)$el->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => $name,
            'CODE' => $hash,
            'ACTIVE' => 'Y',
            'SORT' => 500,
            'PROPERTY_VALUES' => [
                'TYPE' => 'page',
                'PARAMS' => \Bitrix\Main\Web\Json::encode([]),
                'ACCESS' => \Bitrix\Main\Web\Json::encode([]),
            ],
        ]);
        if ($id) {
            // версионность: начальный снимок страницы
            \Awz\Editor\Versions::snapshot($id, \Awz\Editor\Versions::KIND_PAGE, 'страница создана автоматически');
        }
        return $id;
    }

    /**
     * JSON-список id блоков из свойства-конструктора элемента-страницы (порядок блоков)
     */
    protected function loadPageIds(): array
    {
        $code = $this->arResult['PROPERTY_CODE'];
        $res = \CIBlockElement::GetList(
            [],
            ['ID' => $this->arResult['ELEMENT_ID'], 'IBLOCK_ID' => $this->arResult['IBLOCK_ID'], 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID', 'PROPERTY_' . $code]
        );
        if (!($row = $res->GetNext(true, false))) {
            return [];
        }
        $raw = (string)($row['PROPERTY_' . $code . '_VALUE'] ?? '');
        if ($raw === '') return [];
        try {
            $ids = Json::decode($raw);
        } catch (\Throwable $e) {
            $ids = null;
        }
        if (!is_array($ids)) {
            // легаси-формат: id через запятую
            $ids = explode(',', $raw);
        }
        return array_values(array_filter(array_map('intval', $ids)));
    }

    /**
     * id свойства-конструктора (PROPERTY_CODE) в целевом инфоблоке
     */
    protected function getParamsPropertyId(): int
    {
        static $cache = null;
        if ($cache !== null) return $cache;
        $cache = 0;
        $res = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $this->arResult['IBLOCK_ID'], 'CODE' => $this->arResult['PROPERTY_CODE']]);
        if ($row = $res->Fetch()) {
            $cache = (int)$row['ID'];
        }
        return $cache;
    }

    /**
     * Блоки, привязанные к странице через свойство PARENT.
     * JSON-свойство хранит только порядок; привязка — по свойству блока.
     * Блоки всегда живут в системном инфоблоке (целевой элемент может быть в другом ИБ).
     */
    protected function loadParentBlockIds(): array
    {
        $res = \CIBlockElement::GetList(
            ['SORT' => 'ASC', 'ID' => 'ASC'],
            ['IBLOCK_ID' => $this->arResult['SYSTEM_IBLOCK_ID'], 'PROPERTY_PARENT' => $this->arResult['ELEMENT_ID'], 'CHECK_PERMISSIONS' => 'N'],
            false,
            false,
            ['ID']
        );
        $ids = [];
        while ($row = $res->GetNext(true, false)) {
            $ids[] = (int)$row['ID'];
        }
        return $ids;
    }

    /**
     * Слияние: привязка PARENT — источник состава, JSON PARAMS — источник порядка
     */
    protected function mergeParentBlocks(array $orderIds): array
    {
        $childIds = $this->loadParentBlockIds();
        if (!$childIds) {
            return $orderIds; // легаси: блоки заданы только JSON-списком
        }
        $orderIds = array_values(array_intersect($orderIds, $childIds));
        return array_merge($orderIds, array_diff($childIds, $orderIds));
    }
}
