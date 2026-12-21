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
        // режим просмотра страницы: ?awzEdtView=1 - страница выводится как для посетителя
        // (без контролов блоков, панели редактора, инлайн-редактирования и awzEditorCfg);
        // разрешается только редакторам (иначе параметр игнорируется)
        $this->arResult['VIEW_MODE'] = isset($_GET['awzEdtView'])
            && in_array((string)$_GET['awzEdtView'], ['1', 'Y', 'y'], true);        // EDIT_MODE=JS: блоки не выводятся (они уже отрендерены первым, обычно кешируемым
        // вызовом без режима редактирования) - выводятся только конфиг и подключение
        // расширений редактора, кнопки цепляются к уже выведенным блокам по JS
        $this->arResult['JS_ONLY'] = trim((string)($this->arParams['EDIT_MODE'] ?? 'Y')) === 'JS';
        // режим предпросмотра отката страницы: ?awzEdtRollback=<versionId> - страница
        // выводится в том виде, какой будет после отката (блоки из снимков версии),
        // без редактирования; проверяется до resolveElementId (страница НЕ создается
        // и хеш URL не используется - id страницы берётся из ELEMENT_ID)
        $rollbackVersionId = $this->getRollbackVersionId();
        if ($rollbackVersionId > 0 && !$this->arResult['JS_ONLY']) {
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
            $this->arResult['VIEW_MODE'] = false;
            $this->prepareRollbackPreview($rollbackVersionId);
            // блоки версии - только просмотр: полное расширение awz.editor (контролы/инлайн-редактирование)
            // не подключается; нужны стили панели отката и initRollbackPage (site-editor.css/site-editor.js)
            // + ядро BX для api('versionRestore')
            \Bitrix\Main\UI\Extension::load(['ui.dialogs.messagebox', 'ui.sidepanel-content', 'awz.editor.font']);
            $this->includeComponentTemplate();
            return;
        }
        // ELEMENT_ID не задан: страница определяется хешем URL и создается автоматически;
        // ELEMENT_ID задан: страница ищется по id в любом ИБ (резолв по URL не используется)
        $this->arResult['ELEMENT_ID'] = $this->resolveElementId();
        $this->arResult['IBLOCK_ID'] = (int)($this->arResult['TARGET_IBLOCK_ID'] ?? 0) ?: (int)$this->arResult['SYSTEM_IBLOCK_ID'];
        $this->arResult['PROPERTY_ID'] = $this->getParamsPropertyId();
        $this->arResult['IDS'] = [];
        $this->arResult['BLOCKS'] = [];
        $this->arResult['LAYOUT'] = '';
        $this->arResult['LAYOUT_HTML'] = '';
        $this->arResult['ROLLBACK'] = null;
        $this->arResult['CAN_VIEW'] = true;
        $this->arResult['CAN_ADD'] = false;
        $this->arResult['CAN_DELETE'] = false;
        $this->arResult['CAN_SORT'] = false;
        $this->arResult['CAN_ROLLBACK'] = false;
        $this->arResult['CAN_RIGHTS'] = false;
        $this->arResult['CAN_EDIT'] = false;
        $this->arResult['GUEST_VIEW'] = true;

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
                // HTML-сетка страницы: макросы {BLOCK_N} / {BLOCKS} заменяются блоками
                if (trim((string)$this->arResult['LAYOUT']) !== '') {
                    $this->arResult['LAYOUT_HTML'] = $this->applyLayout(
                        (string)$this->arResult['LAYOUT'],
                        $this->arResult['BLOCKS']
                    );
                }
            }
            }
            $this->arResult['CAN_ADD'] = \Awz\Editor\PageRights::can($pageId, \Awz\Editor\PageRights::RIGHT_ADD);
            $this->arResult['CAN_DELETE'] = \Awz\Editor\PageRights::can($pageId, \Awz\Editor\PageRights::RIGHT_DELETE);
            $this->arResult['CAN_SORT'] = \Awz\Editor\PageRights::can($pageId, \Awz\Editor\PageRights::RIGHT_SORT);
            $this->arResult['CAN_ROLLBACK'] = \Awz\Editor\PageRights::can($pageId, \Awz\Editor\PageRights::RIGHT_ROLLBACK);
            $this->arResult['CAN_RIGHTS'] = AccessController::isEditRight();
            // включён ли показ страницы гостю (роль «Гость», view в ACCESS страницы)
            $this->arResult['GUEST_VIEW'] = method_exists(\Awz\Editor\PageRights::class, 'guestCanView')
                ? \Awz\Editor\PageRights::guestCanView($pageId) : true;
        }

        $this->arResult['CAN_EDIT'] = $pageId > 0
            && $this->arParams['EDIT_MODE'] !== 'N'
            && !isset($_REQUEST['noedit'])
            && $this->arResult['CAN_VIEW']
            && ($this->arResult['CAN_ADD'] || $this->arResult['CAN_DELETE'] || $this->arResult['CAN_SORT']
                || $this->arResult['CAN_RIGHTS'] || $anyBlockEditable);

        if ($this->arResult['CAN_EDIT']) {
            \Bitrix\Main\UI\Extension::load(['awz.editor']);
            // режим просмотра (?awzEdtView=1): параметр учитывается только для редактора -
            // страница выводится как для посетителя (без контролов/панели/инлайн-редактирования)
            if (!empty($this->arResult['VIEW_MODE'])) {
                $this->arResult['CAN_EDIT'] = false;
                $this->arResult['CAN_ADD'] = false;
                $this->arResult['CAN_DELETE'] = false;
                $this->arResult['CAN_SORT'] = false;
                $this->arResult['CAN_RIGHTS'] = false;
                $this->arResult['CAN_ROLLBACK'] = false;
            }
        } else {
            $this->arResult['VIEW_MODE'] = false;
        }
        \Bitrix\Main\UI\Extension::load(['ui.dialogs.messagebox', 'ui.sidepanel-content', 'awz.editor.font']);

        $this->includeComponentTemplate();
    }

    /**
     * id версии из GET awzEdtRollback (0 - обычный режим страницы)
     */
    protected function getRollbackVersionId(): int
    {
        $raw = $_GET['awzEdtRollback'] ?? ($_REQUEST['awzEdtRollback'] ?? '');
        if (is_array($raw)) return 0;
        return (int)$raw;
    }

    /**
     * Подготовка предпросмотра отката: страница и блоки версии из снимков (без записи в БД).
     * Вид версии показывается без проверки прав на страницу/блоки (только просмотр);
     * право отката проверяется только для кнопки «Подтвердить откат» (CAN_ROLLBACK),
     * версия должна принадлежать этой странице. В БД ничего не меняется.
     */
    protected function prepareRollbackPreview(int $versionId): void
    {
        $this->arResult['ROLLBACK'] = [
            'VERSION_ID' => $versionId,
            'OK' => false,
            'ERROR' => '',
            'PAGE_ID' => (int)$this->arResult['ELEMENT_ID'],
            'ITEM_ID' => 0,
            'NUM' => 0,
            'DATE' => '',
            'USER' => '',
            'COMMENT' => '',
            'NAME' => '',
            'COUNT' => 0,
            'RECREATE' => 0,
            'REMOVED' => 0,
            'NOW_COUNT' => 0,
            'CAN_ROLLBACK' => false,
        ];
        $info = $versionId > 0
            ? \Awz\Editor\Versions::previewDataForRender($versionId, (int)$this->arResult['ELEMENT_ID'])
            : ['ok' => false, 'error' => 'Version not found'];
        if (empty($info['ok'])) {
            $this->arResult['ROLLBACK']['ERROR'] = (string)($info['error'] ?? 'Version not found');
            return;
        }
        $itemId = (int)($info['item_id'] ?? 0);
        $version = is_array($info['version'] ?? null) ? $info['version'] : [];
        $this->arResult['ROLLBACK']['OK'] = true;
        $this->arResult['ROLLBACK']['ITEM_ID'] = $itemId;
        $this->arResult['ROLLBACK']['NUM'] = (int)($version['num'] ?? 0);
        $this->arResult['ROLLBACK']['DATE'] = (string)($version['date'] ?? '');
        $this->arResult['ROLLBACK']['USER'] = (string)($version['user'] ?? '');
        $this->arResult['ROLLBACK']['COMMENT'] = (string)($version['comment'] ?? '');
        $this->arResult['ROLLBACK']['NAME'] = (string)($version['name'] ?? '');
        // право отката - только для кнопки «Подтвердить откат» (versionRestore проверит право сам)
        $this->arResult['ROLLBACK']['CAN_ROLLBACK'] = $itemId > 0
            && \Awz\Editor\PageRights::can($itemId, \Awz\Editor\PageRights::RIGHT_ROLLBACK);
        $count = 0;
        $recreate = 0;
        $versionBlockIds = [];
        foreach ((array)($info['blocks'] ?? []) as $block) {
            $state = (string)($block['state'] ?? '');
            $data = is_array($block['data'] ?? null) ? $block['data'] : null;
            $blockId = (int)($block['id'] ?? 0);
            if ($blockId > 0) $versionBlockIds[] = $blockId;
            if (!$data || $state === 'missing') continue;
            // блок версии - только просмотр (права не проверяются, контролы не активны)
            $html = \Awz\Editor\Versions::renderBlockFromData($data, $blockId, false);
            if ($html === '') continue;
            $this->arResult['BLOCKS'][] = $html;
            $count++;
            if ($state === 'recreate') $recreate++;
        }
        $this->arResult['ROLLBACK']['COUNT'] = $count;
        $this->arResult['ROLLBACK']['RECREATE'] = $recreate;
        // сводка изменений для панели предпросмотра: сколько блоков сейчас на странице
        // и сколько из них будет отвязано (добавлены после этой версии)
        $currentIds = array_merge($this->loadPageIds(), []);
        if (!$currentIds) {
            $currentIds = $this->loadParentBlockIds();
        } else {
            $currentIds = $this->mergeParentBlocks($currentIds);
        }
        $removed = 0;
        foreach ($currentIds as $cid) {
            if (!in_array((int)$cid, $versionBlockIds, true)) $removed++;
        }
        $this->arResult['ROLLBACK']['NOW_COUNT'] = count($currentIds);
        $this->arResult['ROLLBACK']['REMOVED'] = $removed;
        // страница версии - только просмотр: панель редактора/палитра/права не выводятся
        $this->arResult['CAN_VIEW'] = true;
        $this->arResult['CAN_EDIT'] = false;
        $this->arResult['IDS'] = [];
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

        // в режиме предпросмотра отката страница НЕ автосоздается: без ELEMENT_ID
        // страницу версии не к чему привязать (версия должна принадлежать странице)
        if ($this->getRollbackVersionId() > 0) {
            return 0;
        }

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
                // права новой страницы: просмотр явно включен для всех ролей
                'ACCESS' => \Bitrix\Main\Web\Json::encode(\Awz\Editor\PageRights::defaultAccess()),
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
        if ($raw !== '' && strpos($raw, '&') !== false) {
            // GetNext возвращает html-экранированный JSON (&quot;) - разворачиваем
            $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        if ($raw === '') return [];
        try {
            $ids = Json::decode($raw);
        } catch (\Throwable $e) {
            $ids = null;
        }
        if (is_array($ids) && isset($ids['order'])) {
            // новый формат: {"order":[...],"layout":"..."} - HTML-сетка страницы
            $this->arResult['LAYOUT'] = (string)($ids['layout'] ?? '');
            $ids = $ids['order'];
        }
        if (!is_array($ids)) {
            // легаси-формат: id через запятую
            $ids = explode(',', $raw);
        }
        return array_values(array_filter(array_map('intval', $ids)));
    }

    /**
     * Раскладка блоков по HTML-сетке страницы.
     * Макрос {BLOCK_N} (N=1,2,...) заменяется HTML блока №N в порядке страницы;
     * {BLOCKS} - все блоки, не попавшие в макросы {BLOCK_N} (или все, если макросов N нет).
     * Если макросов в HTML нет вообще - все блоки выводятся после сетки.
     * Блоков больше, чем макросов, - остаток выводится после сетки (новой строкой снизу).
     */
    protected function applyLayout(string $layout, array $blocks): string
    {
        $html = [];
        foreach ($blocks as $item) {
            $html[] = $item instanceof \Awz\Editor\ItemBase ? $item->render() : (string)$item;
        }
        $used = [];
        $out = preg_replace_callback('/\{BLOCK_(\d+)\}/', function ($m) use ($html, &$used) {
            $n = (int)$m[1];
            if ($n < 1 || $n > count($html)) return '';
            $used[$n - 1] = true;
            return $html[$n - 1];
        }, $layout);
        $rest = '';
        foreach ($html as $i => $h) {
            if (!empty($used[$i])) continue;
            $rest .= $h;
        }
        if (strpos($out, '{BLOCKS}') !== false) {
            $out = str_replace('{BLOCKS}', $rest, $out);
            $rest = '';
        }
        return $out.$rest;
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
