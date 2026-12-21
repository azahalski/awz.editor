<?php
namespace Awz\Editor\Controller\Api;

use Awz\Editor\ItemBase as Item;
use Awz\Editor\Items\Registry;

/**
 * Блоки: палитра типов, CRUD, перемещение и сохранение порядка.
 * Трейт для \Awz\Editor\Controller\Api\Editor.
 */
trait Items
{
    public static function getItemsActions(): array
    {
        return [
            'itemTypes' => ['prefilters' => []],
            'itemCreate' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'itemAdd' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'itemLoad' => ['prefilters' => []],
            'itemRender' => ['prefilters' => []],
            'itemSave' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'itemPatch' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'itemDelete' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'itemDeleteTemplate' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'itemMove' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'itemsSave' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'rightsSave' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'rightsGet' => ['prefilters' => []],
            'pageRightsGet' => ['prefilters' => []],
            'pageRightsSave' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'pageLayoutGet' => ['prefilters' => []],
            'pageLayoutSave' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
        ];
    }

    /** Палитра типов блоков */
    public function itemTypesAction(): array
    {
        $types = [];
        foreach (\Awz\Editor\Iblock::getTypes() as $code => $class) {
            $types[] = [
                'code' => $code,
                'title' => $class::getTitle(),
                'description' => $class::getDescription(),
                'svg' => $class::getSvg(),
            ];
        }
        return ['types' => $types];
    }

    /**
     * Палитра: создание блока на странице.
     * itemId>0 + copy=1 - копия готового блока (тип, параметры, контент);
     * itemId>0 + copy=0 - переиспользование: тот же блок привязывается к странице.
     */
    public function itemAddAction(int $parentId = 0, int $itemId = 0, string $type = '', int $copy = 1): ?array
    {
        if (!$parentId) {
            $this->errorCollection[] = new \Bitrix\Main\Error('No parent');
            return null;
        }
        if (!\Awz\Editor\PageRights::can($parentId, \Awz\Editor\PageRights::RIGHT_ADD)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        // блок-шаблон из каталога: тип и параметры копируются из выбранного
        $template = null;
        $name = '';
        if ($itemId > 0) {
            $template = Item::load($itemId);
            if (!$template) {
                $this->errorCollection[] = new \Bitrix\Main\Error('Template not found');
                return null;
            }
            $type = $template::getTypeCode();
            $name = $template->getName();
        }
        $class = registry::getItemClass($type) ?? '';
        if (!$type || !$class || !class_exists($class)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Unknown type');
            return null;
        }
        if ($template && $copy === 0) {
            // переиспользование: тот же блок привязывается к этой странице
            if (!$template->setParent($parentId)) {
                $this->errorCollection[] = new \Bitrix\Main\Error('Attach error'.(Item::$lastError ? ': '.Item::$lastError : ''));
                return null;
            }
            return ['id' => $template->getId(), 'name' => $template->getName(), 'type' => $type, 'editHtml' => $template->renderEdit(), 'reuse' => 'Y'];
        }
        // новый блок: имя и параметры — из класса типа, привязка к странице через PARENT
        /** @var Item $item */
        $item = $class::create(0, $name, $parentId);
        if (!$item) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Add error');
            return null;
        }
        if ($template) {
            $item->setParams($template->getParams());
            $item->setAccess($template->getAccess());
            if (!$item->save()) {
                $this->errorCollection[] = new \Bitrix\Main\Error('Save error');
                return null;
            }
            // контент (детальный текст) тоже копируем
            $content = (string)($template->getRaw()['DETAIL_TEXT'] ?? '');
            if ($content !== '' && !$item->setContent($content)) {
                $this->errorCollection[] = new \Bitrix\Main\Error('Content copy error'.(Item::$lastError ? ': '.Item::$lastError : ''));
            }
            // файлы (фон, превью, файловые свойства) - отдельные копии, чтобы копия не теряла картинки
            try {
                $item->copyFilesFrom($template->getId());
            } catch (\Throwable $e) {
                \Awz\Editor\Logger::error('itemAdd: ошибка копирования файлов', [
                    'item_id' => $item->getId(),
                    'source_id' => $template->getId(),
                    'error' => $e->getMessage(),
                ]);
            }
        }
        // версионность: начальный снимок состояния блока
        \Awz\Editor\Versions::snapshot($item->getId(), \Awz\Editor\Versions::KIND_BLOCK, 'блок создан');
        return ['id' => $item->getId(), 'name' => $item->getName(), 'type' => $type, 'editHtml' => $item->renderEdit()];
    }

    /** Конструктор в элементе: создание блока-шаблона выбранного типа (без привязки к странице) */
    public function itemCreateAction(int $sectionId = 0, string $type = ''): ?array
    {
        if (!$this->checkEditSettings()) return null;
        $class = registry::getItemClass($type);
        if (!$type || !$class || !class_exists($class)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Unknown type');
            return null;
        }
        /** @var Item $item */
        $item = $class::create($sectionId);
        if (!$item) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Add error'.(Item::$lastError ? ': '.Item::$lastError : ''));
            return null;
        }
        // версионность: начальный снимок состояния блока
        \Awz\Editor\Versions::snapshot($item->getId(), \Awz\Editor\Versions::KIND_BLOCK, 'блок создан');
        return [
            'id' => $item->getId(),
            'name' => $item->getName(),
            'type' => $item::getTypeCode(),
            'title' => $item::getTitle(),
        ];
    }

    /** Загрузка блока для редактирования во всплывашке */
    public function itemLoadAction(int $id = 0): ?array
    {
        $item = $this->loadItem($id);
        if (!$item) return null;
        if (!$item->canEdit()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        return [
            'id' => $item->getId(),
            'name' => $item->getName(),
            'type' => $item::getTypeCode(),
            'title' => $item::getTitle(),
            'params' => $item->getParams(),
            'access' => $item->getAccess(),
            'fields' => $item->getRaw(),
            'editHtml' => $item->renderEdit(),
            'rightsHtml' => $this->buildRightsHtml($item),
        ];
    }

    /** Свежий HTML блока на сайте (обертка + view) — для точечного обновления без перезагрузки страницы */
    public function itemRenderAction(int $id = 0): ?array
    {
        $item = Item::load($id);
        if (!$item) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
            return null;
        }
        if (!$item->canView()) {
            $this->errorCollection[] = new \Bitrix\Main\Error($this->canViewDiagnostics($item));
            return null;
        }
        // разметка обертки повторяет шаблон editor.landingblock
        $blockCls = trim((string)$item->getParam('BLOCK_CLASS', ''));
        $blockBg = trim((string)$item->getParam('BG', ''));
        $blockStyle = $blockBg !== '' ? ' style="background:'.htmlspecialcharsbx($blockBg).'"' : '';
        // классы контента (awz-editor-text): централизованно для блоков, которые сами их не применяют
        $wrapCls = $item->handlesWrapClass() ? '' : trim((string)$item->getParam('WRAP_CLASS', ''));
        $wrapBg = $item->handlesWrapClass() ? '' : trim((string)$item->getParam('WRAP_BG', ''));
        $content = $item->getViewHtml();
        if ($wrapCls !== '' || $wrapBg !== '') {
            $content = '<div class="awz-editor-text'.($wrapCls !== '' ? ' '.htmlspecialcharsbx($wrapCls) : '').'"'.($wrapBg !== '' ? ' style="background:'.htmlspecialcharsbx($wrapBg).'"' : '').'>'.$content.'</div>';
        }
        $html = '<div class="awz-editor-block'.($blockCls !== '' ? ' '.htmlspecialcharsbx($blockCls) : '').'" data-block-id="'.$item->getId().'"'
            .' data-block-type="'.htmlspecialcharsbx($item::getTypeCode()).'"'
            .' data-editable="'.($item->canEdit() ? 'Y' : 'N').'"'.$blockStyle.'>'
            .$content
            .'</div>';
        return ['id' => $item->getId(), 'html' => $html, 'editable' => $item->canEdit() ? 'Y' : 'N'];
    }

    /**
     * Диагностика отказа canView() — текст для ошибки itemRender/itemLoad
     * (почему не пустило: нет прав модуля у роли/гость, пустой ACCESS блока и т.п.)
     */
    protected function canViewDiagnostics(Item $item): string
    {
        try {
            $userId = (int)(\Bitrix\Main\Engine\CurrentUser::get()?->getId() ?? 0);
            $roles = \Awz\Editor\Access\AccessController::hasAnyRights() ? 'настроены' : 'ОТСУТСТВУЮТ (таблица ролей пуста — просмотр по умолчанию отключён)';
            $itemViewAll = $userId > 0 && \Awz\Editor\Access\AccessController::isItemViewAll() ? 'Y' : 'N';
            $itemJson = Json::encode($item->getAccess());
            return 'Access denied: user='.$userId
                .'; права модуля '.$roles
                .'; общее право MODULE_ITEM_VIEW='.$itemViewAll
                .'; ACCESS блока='.$itemJson
                .' (роль должна иметь право «Просмотр всех блоков» или явный view в ACCESS блока; для гостя — роль с привязкой к группе G2)';
        } catch (\Throwable $e) {
            return 'Access denied';
        }
    }

    /** Сохранение блока (имя, параметры, раздел инфоблока) */
    public function itemSaveAction(int $id = 0, array $params = [], string $name = '', int $section = -1): ?array
    {
        \Awz\Editor\Logger::debug('itemSave: старт', [
            'item_id' => $id,
            'name' => $name,
            'section' => $section,
            'params_keys' => array_keys($params),
            'post_keys' => array_keys($_POST),
            'post_file_keys' => is_array($_POST['file'] ?? null) ? array_keys($_POST['file']) : [],
            'files_keys' => array_keys($_FILES),
        ]);
        $item = Item::load($id);
        if (!$item) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
            return null;
        }
        if (!$item->canEdit()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        // защита от затирания: пустой params не перезаписывает существующие настройки
        if ($params === [] && $item->getParams()) {
            $params = $item->getParams();
        }
        $item->setParams($params);
        if ($name !== '') {
            $item->setName($name);
        }
        if (!$item->save()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Save error'.(Item::$lastError ? ': '.Item::$lastError : ''));
            return null;
        }
        // файлы блока: значения стандартного загрузчика FileInput ($_POST['file']) + нативные $_FILES
        $fileError = '';
        // превью для списков блоков (свойство PREVIEW_PIC, в самом блоке не выводится):
        // значение штатного загрузчика FileInput (file[PREVIEW_PIC]) + флаг file_del[PREVIEW_PIC]=Y
        $filePost = is_array($_POST['file'] ?? null) ? $_POST['file'] : [];
        $delPost = is_array($_POST['file_del'] ?? null) ? $_POST['file_del'] : [];
        $previewValue = $filePost[Item::PROP_PREVIEW] ?? null;
        $previewDel = (string)($delPost[Item::PROP_PREVIEW] ?? '') === 'Y';
        if ($previewValue !== null || $previewDel) {
            try {
                if (!$item->savePreviewPicture($previewValue, $previewDel)) {
                    $fileError = 'Preview error'.(Item::$lastError ? ': '.Item::$lastError : '');
                    $this->errorCollection[] = new \Bitrix\Main\Error($fileError);
                }
            } catch (\Throwable $e) {
                $fileError = 'Preview error: '.$e->getMessage();
                $this->errorCollection[] = new \Bitrix\Main\Error($fileError);
            }
        }
        $itemType = $item::getTypeCode();
        \Awz\Editor\Logger::debug('itemSave: вызов saveFiles', [
            'item_id' => $id,
            'type' => $itemType,
            'has_post_file' => isset($_POST['file']) && is_array($_POST['file']),
            'has_files_file' => isset($_FILES['file']) && is_array($_FILES['file']),
        ]);
        try {
            $item->saveFiles($_FILES['file'] ?? [], (array)($_POST['file'] ?? []), $params);
            \Awz\Editor\Logger::debug('itemSave: saveFiles выполнен', ['item_id' => $id, 'type' => $itemType]);
        } catch (\Throwable $e) {
            $fileError = 'File error: '.$e->getMessage();
            \Awz\Editor\Logger::error('itemSave: ошибка saveFiles', [
                'item_id' => $id,
                'type' => $itemType,
                'error' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);
            $this->errorCollection[] = new \Bitrix\Main\Error($fileError);
        }
        // DEBUG: временный лог значений загрузчика (удалить после отладки сохранения файлов)
        \Awz\Editor\Logger::debug('Сохранение блока: параметры файлов', [
            'item_id' => $id,
            'type' => $itemType,
            'post_file' => is_array($_POST['file'] ?? null) ? $_POST['file'] : null,
            'files_file' => is_array($_FILES['file'] ?? null)
                ? array_intersect_key($_FILES['file'], ['name' => 1, 'type' => 1, 'tmp_name' => 1, 'size' => 1, 'error' => 1])
                : null,
            'errors' => array_map('strval', $this->errorCollection->toArray()),
        ]);
        // перенос блока в раздел инфоблока (0 - без раздела); не передан (-1) - не трогаем
        if ($section >= 0 && (int)($item->getRaw()['IBLOCK_SECTION_ID'] ?? 0) !== $section) {
            if (!$item->setSection($section)) {
                $this->errorCollection[] = new \Bitrix\Main\Error('Section error'.(Item::$lastError ? ': '.Item::$lastError : ''));
            }
        }
        return ['id' => $id, 'viewHtml' => $item->getViewHtml(), 'fileError' => $fileError !== '' ? 'Y' : 'N'];
    }

    /**
     * Быстрое изменение части настроек блока (inline-редактирование текста на сайте):
     * присылаются только изменённые параметры (MERGE), остальные сохраняются.
     * content - новое значение текста блока (CONTENT в DETAIL_TEXT); textType - тип
     * контента html|text (отдельный параметр, в PARAMS не попадает); params[PROP] -
     * остальные поля блока (TITLE/SUBTITLE/BUTTON_TEXT/...).
     */
    public function itemPatchAction(int $id = 0, array $params = [], string $content = '', string $textType = ''): ?array
    {
        $item = Item::load($id);
        if (!$item) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
            return null;
        }
        if (!$item->canEdit()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        // textType - тип контента: 'text' (обычный текст, переносы строк сохраняются)
        // или 'html' (визуальный редактор, по умолчанию). Может прийти отдельным полем
        // либо внутри params (легаси)
        $rawTextType = strtolower(trim($textType !== '' ? $textType : (string)($params['TEXT_TYPE'] ?? '')));
        $contentType = $rawTextType === 'text' ? 'text' : 'html';
        unset($params['TEXT_TYPE']);
        // текстовые поля блока, которые хранятся в DETAIL_TEXT: CONTENT (и DETAIL_TEXT_TYPE)
        // - реальное поле контента: есть в конфиге блока, либо пришли content/textType
        $hasContentField = isset($item->getPropFieldConfig()['CONTENT']) || $content !== '' || $rawTextType !== '';
        if ($hasContentField) {
            // сохраняем CONTENT всегда, когда адресованы тексту контента - включая
            // пустую строку (очистка описания): DETAIL_TEXT='' (см. save())
            $params['CONTENT'] = $content;
        } elseif ($content !== '' || $rawTextType !== '') {
            // легаси-вызов с content для блока без поля CONTENT - не теряем текст
            $params['CONTENT'] = $content;
        }
        if ($params !== []) {
            $merged = $item->getParams();
            foreach ($params as $code => $value) {
                $code = (string)$code;
                if ($code === '') continue;
                if (is_string($value) && preg_match('/^\{.*\}$/s', trim($value))) {
                    try {
                        $decoded = \Bitrix\Main\Web\Json::decode($value);
                        if (is_array($decoded)) $value = \Bitrix\Main\Web\Json::encode($decoded);
                    } catch (\Throwable $e) {}
                }
                if ((string)$value === '') {
                    unset($merged[$code]);
                } else {
                    $merged[$code] = $value;
                }
            }
            $item->setParams($merged);
        }
        if (!$item->save()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Save error'.(Item::$lastError ? ': '.Item::$lastError : ''));
            return null;
        }
        // тип детального текста по запросу (text - переносы строк, html - редактор)
        // textType появится после типа контента - определяем тип явно при сохранении CONTENT;
        // сохраняем также пустой CONTENT (очистка описания) - DETAIL_TEXT = ''
        if (array_key_exists('CONTENT', $params)) {
            $rawType = strtolower((string)($item->getRaw()['DETAIL_TEXT_TYPE'] ?? 'html'));
            if ($rawType !== $contentType) {
                try {
                    $el = new \CIBlockElement();
                    $el->Update($id, ['DETAIL_TEXT_TYPE' => $contentType], false, false, true);
                    Item::clearCache($id);
                    $item = Item::load($id) ?: $item;
                } catch (\Throwable $e) {}
            }
        }
        // обертка блока как в itemRenderAction (шаблон editor.landingblock):
        // иначе JS-обновление блока на странице потеряет обертку/классы
        $blockCls = trim((string)$item->getParam('BLOCK_CLASS', ''));
        $blockBg = trim((string)$item->getParam('BG', ''));
        $blockStyle = $blockBg !== '' ? ' style="background:'.htmlspecialcharsbx($blockBg).'"' : '';
        $wrapCls = $item->handlesWrapClass() ? '' : trim((string)$item->getParam('WRAP_CLASS', ''));
        $wrapBg = $item->handlesWrapClass() ? '' : trim((string)$item->getParam('WRAP_BG', ''));
        $content = $item->getViewHtml();
        if ($wrapCls !== '' || $wrapBg !== '') {
            $content = '<div class="awz-editor-text'.($wrapCls !== '' ? ' '.htmlspecialcharsbx($wrapCls) : '').'"'.($wrapBg !== '' ? ' style="background:'.htmlspecialcharsbx($wrapBg).'"' : '').'>'.$content.'</div>';
        }
        $html = '<div class="awz-editor-block'.($blockCls !== '' ? ' '.htmlspecialcharsbx($blockCls) : '').'" data-block-id="'.$item->getId().'"'
            .' data-block-type="'.htmlspecialcharsbx($item::getTypeCode()).'"'
            .' data-editable="'.($item->canEdit() ? 'Y' : 'N').'"'.$blockStyle.'>'
            .$content
            .'</div>';
        return ['id' => $id, 'viewHtml' => $html, 'params' => $item->getParams()];
    }

    /** Сохранение прав доступа блока по ролям (JSON в элементе ИБ) */
    public function rightsSaveAction(int $id = 0, array $access = []): ?array
    {
        if (!\Awz\Editor\Access\AccessController::isEditRight()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        $item = Item::load($id);
        if (!$item) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
            return null;
        }
        // нормализация: только известные ключи ролей и только Y/'';
        // глобально активные права роли заблокированы - принудительно 'Y';
        // роль «Гость»: только право «просмотр» (Y/N), остальные запрещены
        $globalRights = $this->getItemGlobalRightsByRole();
        $clean = [];
        foreach ($item->getAccessMatrix() as $roleKey => $row) {
            if (!empty($row['obsolete'])) continue;
            if (\Awz\Editor\PageRights::isGuestRole((string)$roleKey)) {
                // роль «Гость»: право на просмотр можно включить/выключить
                // (явное "N" отключает глобальный просмотр), остальные - нет
                $clean[$roleKey] = [
                    'view' => (string)($access[$roleKey]['view'] ?? '') === 'N' ? 'N' : 'Y',
                    'edit' => '',
                    'delete' => '',
                    'rollback' => '',
                ];
                continue;
            }
            $roleGlobal = $globalRights[(string)$roleKey] ?? [];
            $clean[$roleKey] = [
                'view' => !empty($roleGlobal['view']) || (string)($access[$roleKey]['view'] ?? '') === 'Y' ? 'Y' : '',
                'edit' => !empty($roleGlobal['edit']) || (string)($access[$roleKey]['edit'] ?? '') === 'Y' ? 'Y' : '',
                'delete' => !empty($roleGlobal['delete']) || (string)($access[$roleKey]['delete'] ?? '') === 'Y' ? 'Y' : '',
                'rollback' => !empty($roleGlobal['rollback']) || (string)($access[$roleKey]['rollback'] ?? '') === 'Y' ? 'Y' : '',
            ];
        }
        $item->setAccess($clean);
        if (!$item->save()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Save error');
            return null;
        }
        return ['id' => $id, 'access' => $clean];
    }

    /**
     * Матрица прав блока для попапа иконки: роли + эффективные флаги.
     * Локальные права блока (ACCESS) переопределяют общие права роли
     * (MODULE_ITEM_VIEW/EDIT/DELETE/ROLLBACK): явное значение в ACCESS блока
     * решающее, глобальное право - подсказка/дефолт при отсутствии локального.
     * Роль «Гость»: только просмотр.
     */
    public function rightsGetAction(int $id = 0): ?array
    {
        $item = Item::load($id);
        if (!$item) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
            return null;
        }
        if (!$item->canView()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        $userId = (int)\Bitrix\Main\Engine\CurrentUser::get()?->getId();
        $authorId = (int)($item->getRaw()['CREATED_BY'] ?? 0);
        $canEditSettings = \Awz\Editor\Access\AccessController::isEditSettings();
        $globalRights = $this->getItemGlobalRightsByRole();
        $rows = [];
        foreach ($item->getAccessMatrix() as $roleKey => $row) {
            $g = $globalRights[$roleKey] ?? [];
            $isGuest = \Awz\Editor\PageRights::isGuestRole((string)$roleKey);
            // дефолт (пусто/не задано в ACCESS блока): действует глобальное право
            // роли, а без него - дефолт блока (view - запрещён, edit/delete/rollback -
            // MODULE_SETT_EDIT или автор). Явное "Y"/"N" в ACCESS блока решает.
            $eff = [];
            foreach (['view', 'edit', 'delete', 'rollback'] as $right) {
                if ($isGuest) {
                    // гость: только просмотр (явное "N" в ACCESS блока отключает его)
                    $eff[$right] = $right === 'view'
                        && (string)($row[$right] ?? '') !== 'N';
                    continue;
                }
                $local = (string)($row[$right] ?? '');
                if ($local === 'Y') {
                    $eff[$right] = true;
                } elseif ($local === 'N') {
                    $eff[$right] = false;
                } elseif (!empty($g[$right])) {
                    $eff[$right] = true;
                } elseif ($right === 'view') {
                    $eff[$right] = false;
                } else {
                    $eff[$right] = $canEditSettings || $authorId === $userId;
                }
            }
            $effView = $eff['view'];
            $effEdit = $eff['edit'];
            $effDelete = $eff['delete'];
            $effRollback = $eff['rollback'];
            $rows[] = [
                'role' => $roleKey,
                'obsolete' => !empty($row['obsolete']) ? 'Y' : 'N',
                'access' => [
                    'view' => $effView ? 'Y' : 'N',
                    'edit' => $effEdit ? 'Y' : 'N',
                    'delete' => $effDelete ? 'Y' : 'N',
                    'rollback' => $effRollback ? 'Y' : 'N',
                ],
            ];
        }
        return [
            'id' => $id,
            'roles' => $rows,
            'canEditRight' => \Awz\Editor\Access\AccessController::isEditRight() ? 'Y' : 'N',
        ];
    }

    /**
     * Общие права ролей на все блоки: [roleKey => ['view'=>bool, 'edit'=>bool, 'delete'=>bool]]
     */
    protected function getItemGlobalRightsByRole(): array
    {
        $result = [];
        $rights = [
            'view' => \Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_VIEW,
            'edit' => \Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_EDIT,
            'delete' => \Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_DELETE,
            'rollback' => \Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_ROLLBACK,
        ];
        foreach ($rights as $right => $permissionId) {
            $roleIds = \Awz\Editor\Access\AccessController::getPermissionRoles((string)$permissionId);
            if (!$roleIds) continue;
            $res = \Awz\Editor\Access\Tables\RoleTable::query()
                ->addSelect('ID')
                ->addSelect('NAME')
                ->whereIn('ID', array_keys($roleIds))
                ->exec();
            foreach ($res as $role) {
                $result[(string)$role['NAME']][$right] = true;
            }
        }
        return $result;
    }

    /** Матрица прав страницы по ролям (view/delete/add/sort) для попапа */
    public function pageRightsGetAction(int $id = 0): ?array
    {
        if ($id <= 0) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Empty id');
            return null;
        }
        $row = Item::loadRow($id);
        if (!$row) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
            return null;
        }
        return [
            'id' => $id,
            'roles' => \Awz\Editor\PageRights::getMatrix($id),
            'rights' => \Awz\Editor\PageRights::RIGHTS,
            'canEditRight' => \Awz\Editor\Access\AccessController::isEditRight() ? 'Y' : 'N',
        ];
    }

    /** Сохранение прав страницы по ролям (JSON в свойстве ACCESS элемента-страницы) */
    public function pageRightsSaveAction(int $id = 0, array $access = []): ?array
    {
        if (!\Awz\Editor\Access\AccessController::isEditRight()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        if ($id <= 0) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Empty id');
            return null;
        }
        $row = Item::loadRow($id);
        if (!$row) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
            return null;
        }
        // нормализация: только известные роли; глобально активные права роли
        // (view/delete/add/sort/rollback) принудительно 'Y' - заблокированы для правки;
        // роль «Гость»: только право «просмотр» (Y/N), остальные запрещены
        $globalRights = \Awz\Editor\PageRights::getGlobalRoleRights();
        $clean = [];
        foreach (\Awz\Editor\PageRights::getRoles() as $roleKey => $roleId) {
            if (\Awz\Editor\PageRights::isGuestRole((string)$roleKey)) {
                $clean[$roleKey] = [
                    'view' => (string)($access[$roleKey]['view'] ?? '') === 'N' ? 'N' : 'Y',
                    'delete' => '',
                    'add' => '',
                    'sort' => '',
                    'rollback' => '',
                ];
                continue;
            }
            $roleGlobal = $globalRights[(string)$roleKey] ?? [];
            $clean[$roleKey] = [
                'view' => !empty($roleGlobal['view']) || (string)($access[$roleKey]['view'] ?? '') === 'Y' ? 'Y' : '',
                'delete' => !empty($roleGlobal['delete']) || (string)($access[$roleKey]['delete'] ?? '') === 'Y' ? 'Y' : '',
                'add' => !empty($roleGlobal['add']) || (string)($access[$roleKey]['add'] ?? '') === 'Y' ? 'Y' : '',
                'sort' => !empty($roleGlobal['sort']) || (string)($access[$roleKey]['sort'] ?? '') === 'Y' ? 'Y' : '',
                'rollback' => !empty($roleGlobal['rollback']) || (string)($access[$roleKey]['rollback'] ?? '') === 'Y' ? 'Y' : '',
            ];
        }
        // версионность: снимок страницы до изменения прав
        \Awz\Editor\Versions::snapshot($id, \Awz\Editor\Versions::KIND_PAGE, 'изменение прав страницы');
        if (!\Awz\Editor\PageRights::savePageAccess($id, $clean)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Save error');
            return null;
        }
        return ['id' => $id, 'access' => $clean];
    }

    /** Удаление блока (с проверкой права страницы «удаление блоков») */
    public function itemDeleteAction(int $id = 0, int $pageId = 0): ?array
    {
        $item = Item::load($id);
        if (!$item) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
            return null;
        }
        $targetPageId = $pageId > 0 ? $pageId : (int)$item->getParentId();
        if ($targetPageId > 0) {
            $allowed = \Awz\Editor\PageRights::can($targetPageId, \Awz\Editor\PageRights::RIGHT_DELETE)
                || \Awz\Editor\Access\AccessController::isItemDeleteAll();
        } else {
            $allowed = (\Awz\Editor\Access\AccessController::isEditSettings() && $item->canEdit())
                || \Awz\Editor\Access\AccessController::isItemDeleteAll();
        }
        if (!$allowed) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        // версионность: снимок блока перед удалением (позволяет восстановить его при откате страницы)
        \Awz\Editor\Versions::snapshot($id, \Awz\Editor\Versions::KIND_BLOCK, 'перед удалением');
        if (!\CIBlockElement::Delete($id)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Delete error');
            return null;
        }
        Item::clearCache($id);
        \Awz\Editor\PageRights::clearCache($targetPageId);
        return ['id' => $id];
    }

    /** Удаление блока-шаблона по id без привязки к странице (для раздела «Другое» с повреждёнными типами) */
    public function itemDeleteTemplateAction(int $id = 0): ?array
    {
        if (!$this->checkEditSettings()) return null;
        $iblockId = \Awz\Editor\Iblock::getIblockId();
        if (!$iblockId) {
            $this->errorCollection[] = new \Bitrix\Main\Error('No iblock');
            return null;
        }
        $row = \CIBlockElement::GetList([], ['IBLOCK_ID' => $iblockId, 'ID' => $id], false, false, ['ID', 'IBLOCK_SECTION_ID'])->GetNext(true, false);
        if (!$row) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
            return null;
        }
        // только «битые» шаблоны: без раздела, не страница/версия, не привязан к странице, тип не в реестре блоков
        $type = '';
        $typeRes = \CIBlockElement::GetProperty($iblockId, $id, [], ['CODE' => 'TYPE']);
        while ($p = $typeRes->Fetch()) {
            if ((string)$p['VALUE'] !== '') { $type = (string)$p['VALUE']; break; }
        }
        if ((int)($row['IBLOCK_SECTION_ID'] ?? 0) !== 0
            || $type === 'page' || $type === \Awz\Editor\Versions::TYPE_VERSION
            || \Awz\Editor\Items\Registry::getItemClass(\Awz\Editor\Items\Registry::getTypeCode($type))) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not a broken template');
            return null;
        }
        if (!\CIBlockElement::Delete($id)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Delete error');
            return null;
        }
        Item::clearCache($id);
        return ['id' => $id];
    }

    /**
     * Перемещение блока вверх/вниз в пределах страницы
     * @param string $direction up|down
     * @param string $list JSON-список id блоков страницы
     */
    public function itemMoveAction(int $id = 0, string $direction = 'up', string $list = '', int $iblockId = 0, int $elementId = 0, int $propertyId = 0): ?array
    {
        $direction = strtolower(trim($direction));
        if ($direction !== 'down') $direction = 'up';
        if (!$id) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Empty id');
            return null;
        }
        if ($elementId > 0) {
            if (!\Awz\Editor\PageRights::can($elementId, \Awz\Editor\PageRights::RIGHT_SORT)) {
                $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
                return null;
            }
        } elseif (!\Awz\Editor\Access\AccessController::isEditSettings()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        try {
            $ids = \Bitrix\Main\Web\Json::decode($list);
        } catch (\Throwable $e) {
            $ids = [];
        }
        if (!is_array($ids)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Bad list');
            return null;
        }
        // список приходит из DOM в порядке вывода; чистим дубли и нечисловые значения
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $pos = array_search($id, $ids, true);
        if ($pos === false) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found in list');
            return null;
        }
        $newPos = $direction === 'down' ? $pos + 1 : $pos - 1;
        if ($newPos >= 0 && $newPos < count($ids)) {
            $ids[$pos] = $ids[$newPos];
            $ids[$newPos] = $id;
        }
        // сохраняем порядок сразу в этом же экшене (не отдельным itemsSave):
        // клиент не дожидается второго запроса, порядок не теряется
        if ($iblockId > 0 && $elementId > 0 && $propertyId > 0) {
        // версионность: снимок страницы до изменения порядка
        \Awz\Editor\Versions::snapshot($elementId, \Awz\Editor\Versions::KIND_PAGE, 'изменение порядка блоков');
        // формат свойства awz_editor_json - JSON-массив id (его читает editor.page);
        // HTML-сетка страницы (layout) сохраняется
        $raw = $this->pageParamsValue($elementId, $ids);
        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, [$propertyId => $raw]);
        return ['items' => $ids];
    }
        return ['items' => $ids];
    }

    /**
     * Сохранение порядка блоков на странице (в свойство-конструктор целевого ИБ)
     * @param string $items JSON-список id блоков
     */
    public function itemsSaveAction(int $iblockId = 0, int $elementId = 0, int $propertyId = 0, string $items = ''): ?array
    {
        if (!$iblockId || !$elementId || !$propertyId) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Bad params');
            return null;
        }
        if (!\Awz\Editor\PageRights::can($elementId, \Awz\Editor\PageRights::RIGHT_SORT)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        try {
            $ids = \Bitrix\Main\Web\Json::decode($items);
        } catch (\Throwable $e) {
            $ids = [];
        }
        if (!is_array($ids)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Bad items');
            return null;
        }
        // версионность: снимок страницы до изменения порядка
        \Awz\Editor\Versions::snapshot($elementId, \Awz\Editor\Versions::KIND_PAGE, 'изменение состава страницы');
        $ids = $this->pageParamsValue($elementId, array_map('intval', $ids));
        // SetPropertyValuesEx возвращает void — ложных "Save error" не проверяем
        \CIBlockElement::SetPropertyValuesEx($elementId, $iblockId, [$propertyId => $ids]);
        return ['items' => $ids];
    }

    /** HTML-сетка страницы (HTML с макросами) из PARAMS элемента-страницы ('' - не задана) */
    protected function pageLayoutValue(int $elementId): string
    {
        if ($elementId <= 0) return '';
        $row = Item::loadRow($elementId);
        if (!$row) return '';
        $raw = (string)($row['PROPERTIES']['PARAMS']['~VALUE'] ?? ($row['PROPERTIES']['PARAMS']['VALUE'] ?? ''));
        if ($raw === '' || substr($raw, 0, 1) !== '{') return '';
        try {
            $decoded = \Bitrix\Main\Web\Json::decode($raw);
        } catch (\Throwable $e) {
            return '';
        }
        return is_array($decoded) && isset($decoded['layout']) ? (string)$decoded['layout'] : '';
    }

    /**
     * Значение PARAMS страницы для записи: массив id, при заданной HTML-сетке -
     * объект {"order": [...], "layout": "..."}
     */
    protected function pageParamsValue(int $elementId, array $ids): string
    {
        $layout = $this->pageLayoutValue($elementId);
        return $layout !== ''
            ? \Bitrix\Main\Web\Json::encode(['order' => array_values(array_map('intval', $ids)), 'layout' => $layout])
            : \Bitrix\Main\Web\Json::encode(array_values(array_map('intval', $ids)));
    }

    /** Текущая HTML-сетка страницы (для попапа «Сетка страницы») */
    public function pageLayoutGetAction(int $id = 0): ?array
    {
        if ($id <= 0) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Empty id');
            return null;
        }
        if (!\Awz\Editor\PageRights::can($id, \Awz\Editor\PageRights::RIGHT_VIEW)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        return ['id' => $id, 'layout' => $this->pageLayoutValue($id)];
    }

    /**
     * Сохранение HTML-сетки страницы: HTML с макросами {BLOCK_N} (N-й блок страницы
     * в текущем порядке) и {BLOCKS} (все блоки, не попавшие в макросы).
     * Пустая строка — обычный вывод блоков подряд.
     */
    public function pageLayoutSaveAction(int $id = 0, string $layout = ''): ?array
    {
        if (!\Awz\Editor\PageRights::can($id, \Awz\Editor\PageRights::RIGHT_SORT)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        $row = Item::loadRow($id);
        if (!$row) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
            return null;
        }
        $layout = trim($layout);
        $propertyId = 0;
        $res = \CIBlockProperty::GetList([], ['IBLOCK_ID' => (int)$row['IBLOCK_ID'], 'CODE' => 'PARAMS']);
        if ($prop = $res->Fetch()) {
            $propertyId = (int)$prop['ID'];
        }
        if (!$propertyId) {
            $this->errorCollection[] = new \Bitrix\Main\Error('No params property');
            return null;
        }
        // версионность: снимок страницы до изменения сетки
        \Awz\Editor\Versions::snapshot($id, \Awz\Editor\Versions::KIND_PAGE, 'изменение HTML-сетки страницы');
        $ids = [];
        if (isset($row['PROPERTIES']['PARAMS'])) {
            $raw = (string)($row['PROPERTIES']['PARAMS']['~VALUE'] ?? ($row['PROPERTIES']['PARAMS']['VALUE'] ?? ''));
            try {
                $decoded = \Bitrix\Main\Web\Json::decode($raw);
            } catch (\Throwable $e) {
                $decoded = [];
            }
            if (is_array($decoded) && isset($decoded['order'])) {
                $decoded = $decoded['order'];
            }
            if (is_array($decoded)) {
                $ids = array_values(array_filter(array_map('intval', $decoded)));
            }
        }
        $value = $layout !== ''
            ? \Bitrix\Main\Web\Json::encode(['order' => $ids, 'layout' => $layout])
            : ($ids ? \Bitrix\Main\Web\Json::encode($ids) : '');
        \CIBlockElement::SetPropertyValuesEx($id, (int)$row['IBLOCK_ID'], ['PARAMS' => $value]);
        Item::clearCache($id);
        return ['id' => $id, 'layout' => $layout];
    }
}
