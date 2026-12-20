<?php
namespace Awz\Editor;

use Awz\Editor\Access\AccessController;
use Awz\Editor\Access\Custom\ActionDictionary;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Web\Json;

/**
 * Версионность страниц и блоков конструктора.
 *
 * Снимки хранятся элементами того же системного инфоблока awz_editor_blocks
 * (TYPE=version, ACTIVE=N, системные свойства VER_ID/VER_NUM/VER_KIND/VER_DATA/VER_USER):
 *  - блок: name, type (FQN класса), params (JSON), access (JSON), content (детальный текст), parent;
 *  - страница: name, order (JSON-список id блоков), access (JSON).
 *
 * Откат: текущее состояние снимается как новая версия, затем применяется состояние
 * выбранной версии. Для страниц дополнительно восстанавливается состав: удалённые
 * блоки пересоздаются из их последних снимков, блоки, добавленные после точки отката,
 * отвязываются от страницы (PARENT=0). Хранение снимков ограничено политикой
 * хранения (опции VERSION_DAILY/VERSION_WEEKLY/VERSION_MONTHLY - сколько дневных,
 * недельных и месячных снимков хранить), устаревшее чистит агент Versions::agent().
 */
class Versions
{
    /** Псевдотип элемента-версии в свойстве TYPE */
    public const TYPE_VERSION = 'version';

    public const PROP_VER_ID = 'VER_ID';
    public const PROP_VER_NUM = 'VER_NUM';
    public const PROP_VER_KIND = 'VER_KIND';
    public const PROP_VER_DATA = 'VER_DATA';
    public const PROP_VER_USER = 'VER_USER';

    public const KIND_BLOCK = 'block';
    public const KIND_PAGE = 'page';

    public const AGENT_FUNC = '\\Awz\\Editor\\Versions::agent();';

    /** Агент очистки: ограничение одного шага (сек), размер батня, минимальный возраст записи (сек) */
    public const STEP_SECONDS = 20;
    public const BATCH_SIZE = 200;
    public const MIN_AGE_SECONDS = 86400;

    private static bool $propsReady = false;

    /**
     * Системные свойства инфоблока для версионности (идемпотентно)
     */
    public static function ensureProperties(): void
    {
        if (self::$propsReady) return;
        Iblock::ensureProperties([
            ['NAME' => 'Версия: исходный элемент (ID)', 'CODE' => self::PROP_VER_ID, 'PROPERTY_TYPE' => 'N', 'SORT' => 1100],
            ['NAME' => 'Версия: номер', 'CODE' => self::PROP_VER_NUM, 'PROPERTY_TYPE' => 'N', 'SORT' => 1110],
            ['NAME' => 'Версия: тип объекта (block/page)', 'CODE' => self::PROP_VER_KIND, 'PROPERTY_TYPE' => 'S', 'SORT' => 1120],
            ['NAME' => 'Версия: снимок (JSON)', 'CODE' => self::PROP_VER_DATA, 'PROPERTY_TYPE' => 'S', 'USER_TYPE' => 'awz_editor_json', 'SORT' => 1130],
            ['NAME' => 'Версия: автор (ID)', 'CODE' => self::PROP_VER_USER, 'PROPERTY_TYPE' => 'N', 'SORT' => 1140],
        ]);
        self::$propsReady = true;
    }

    /**
     * Снимок текущего состояния элемента (блока или страницы) как новой версии.
     * Дубликаты (состояние не изменилось с последней версии) не сохраняются.
     * @param string $comment комментарий (напр. «перед откатом», «перед удалением»)
     * @return int id элемента-версии (0 - снимок не создан)
     */
    public static function snapshot(int $itemId, string $kind = '', string $comment = ''): int
    {
        $itemId = (int)$itemId;
        if ($itemId <= 0) return 0;
        try {
            $row = ItemBase::loadRow($itemId);
            if (!$row) return 0;
            $props = is_array($row['PROPERTIES'] ?? null) ? $row['PROPERTIES'] : [];
            $rowIblockId = (int)($row['IBLOCK_ID'] ?? 0);
            $isForeign = $rowIblockId > 0 && $rowIblockId !== Iblock::getIblockId();
            $type = trim((string)($props['TYPE']['VALUE'] ?? ''));
            // страница-контейнер может быть элементом целевого ИБ без свойства TYPE
            if ($type === '' && $isForeign) $type = 'page';
            if ($type === '' || $type === self::TYPE_VERSION) return 0;
            if ($kind === '') {
                $kind = ($type === 'page' || $isForeign) ? self::KIND_PAGE : self::KIND_BLOCK;
            }
            $paramsRaw = (string)($props['PARAMS']['~VALUE'] ?? ($props['PARAMS']['VALUE'] ?? ''));
            $accessRaw = (string)($props['ACCESS']['~VALUE'] ?? ($props['ACCESS']['VALUE'] ?? ''));
            $data = [
                'name' => (string)$row['NAME'],
                'params' => $paramsRaw,
                'access' => $accessRaw,
                'kind' => $kind,
                'comment' => $comment,
            ];
            if ($kind === self::KIND_BLOCK) {
                $data['type'] = $type;
                $data['content'] = (string)($row['~DETAIL_TEXT'] ?? $row['DETAIL_TEXT'] ?? '');
                $data['parent'] = (int)($props['PARENT']['~VALUE'] ?? ($props['PARENT']['VALUE'] ?? 0));
            } else {
                $data['order'] = self::decodeOrder($paramsRaw);
            }
            $payload = Json::encode($data);
            // дедупликация по состоянию (без комментария): не создаем версию, если состояние не изменилось
            $latest = self::getList($itemId, 1);
            if ($latest) {
                try {
                    $latestData = Json::decode((string)$latest[0]['data']);
                } catch (\Throwable $e) {
                    $latestData = null;
                }
                if (is_array($latestData)) {
                    unset($latestData['comment']);
                    $check = $data;
                    unset($check['comment']);
                    if (Json::encode($latestData) === Json::encode($check)) {
                        return (int)$latest[0]['id'];
                    }
                }
            }
            $num = $latest ? ((int)$latest[0]['num'] + 1) : 1;
            self::ensureProperties();
            $el = new \CIBlockElement();
            $verId = (int)$el->Add([
                'IBLOCK_ID' => Iblock::getIblockId(),
                'NAME' => 'Версия #'.$num.' — '.((string)$row['NAME'] !== '' ? $row['NAME'] : (string)$itemId),
                'ACTIVE' => 'N',
                'SORT' => $num,
                'PROPERTY_VALUES' => [
                    'TYPE' => self::TYPE_VERSION,
                    self::PROP_VER_ID => $itemId,
                    self::PROP_VER_NUM => $num,
                    self::PROP_VER_KIND => $kind,
                    self::PROP_VER_DATA => $payload,
                    self::PROP_VER_USER => (int)(CurrentUser::get()?->getId() ?? 0),
                ],
            ]);
            if (!$verId) {
                Logger::error('Versions::snapshot: ошибка создания версии', [
                    'item_id' => $itemId,
                    'error' => (string)$el->LAST_ERROR,
                ]);
            }
            return $verId;
        } catch (\Throwable $e) {
            Logger::error('Versions::snapshot: исключение', [
                'item_id' => $itemId,
                'error' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);
            return 0;
        }
    }

    /**
     * Список версий элемента (новые сверху)
     * @return array [{id, num, date, user_id, user, kind, comment, data}]
     */
    public static function getList(int $itemId, int $limit = 0): array
    {
        $itemId = (int)$itemId;
        if ($itemId <= 0) return [];
        $result = [];
        try {
            $res = \CIBlockElement::GetList(
                ['SORT' => 'DESC', 'ID' => 'DESC'],
                [
                    'IBLOCK_ID' => Iblock::getIblockId(),
                    'PROPERTY_TYPE' => self::TYPE_VERSION,
                    'PROPERTY_'.self::PROP_VER_ID => $itemId,
                    'CHECK_PERMISSIONS' => 'N',
                ],
                false,
                $limit > 0 ? ['nTopCount' => $limit] : false,
                ['ID', 'NAME', 'DATE_CREATE', 'SORT']
            );
            while ($row = $res->Fetch()) {
                $verId = (int)$row['ID'];
                $resProps = \CIBlockElement::GetProperty(Iblock::getIblockId(), $verId);
                $props = [];
                while ($p = $resProps->Fetch()) {
                    $props[$p['CODE']] = $p['VALUE'];
                }
                $data = [];
                try {
                    $decoded = Json::decode((string)($props[self::PROP_VER_DATA] ?? ''));
                    if (is_array($decoded)) $data = $decoded;
                } catch (\Throwable $e) {}
                $result[] = [
                    'id' => $verId,
                    'num' => (int)($props[self::PROP_VER_NUM] ?? 0),
                    'date' => (string)($row['DATE_CREATE'] ?? ''),
                    'user_id' => (int)($props[self::PROP_VER_USER] ?? 0),
                    'user' => self::userName((int)($props[self::PROP_VER_USER] ?? 0)),
                    'kind' => (string)($props[self::PROP_VER_KIND] ?? ''),
                    'comment' => (string)($data['comment'] ?? ''),
                    'data' => (string)($props[self::PROP_VER_DATA] ?? ''),
                ];
            }
        } catch (\Throwable $e) {
            Logger::error('Versions::getList: исключение', [
                'item_id' => $itemId,
                'error' => $e->getMessage(),
            ]);
        }
        return $result;
    }

    /**
     * Полные данные одной версии (без зависимости от исходного элемента)
     */
    public static function load(int $versionId): ?array
    {
        $versionId = (int)$versionId;
        if ($versionId <= 0) return null;
        try {
            $res = \CIBlockElement::GetList(
                [],
                ['IBLOCK_ID' => Iblock::getIblockId(), 'ID' => $versionId, 'CHECK_PERMISSIONS' => 'N'],
                false, false, ['ID', 'NAME', 'DATE_CREATE', 'IBLOCK_ID']
            );
            $row = $res->Fetch();
            if (!$row) return null;
            $resProps = \CIBlockElement::GetProperty(Iblock::getIblockId(), $versionId);
            $props = [];
            while ($p = $resProps->Fetch()) {
                $props[$p['CODE']] = $p['VALUE'];
            }
            $data = [];
            try {
                $decoded = Json::decode((string)($props[self::PROP_VER_DATA] ?? ''));
                if (is_array($decoded)) $data = $decoded;
            } catch (\Throwable $e) {}
            return [
                'id' => $versionId,
                'num' => (int)($props[self::PROP_VER_NUM] ?? 0),
                'date' => (string)($row['DATE_CREATE'] ?? ''),
                'user_id' => (int)($props[self::PROP_VER_USER] ?? 0),
                'user' => self::userName((int)($props[self::PROP_VER_USER] ?? 0)),
                'kind' => (string)($props[self::PROP_VER_KIND] ?? ''),
                'item_id' => (int)($props[self::PROP_VER_ID] ?? 0),
                'data' => $data,
            ];
        } catch (\Throwable $e) {
            Logger::error('Versions::load: исключение', [
                'version_id' => $versionId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Последний снимок элемента (в т.ч. удалённого): используется для восстановления
     * удалённых блоков при откате страницы
     */
    public static function getLatestForItem(int $itemId, string $kind = ''): ?array
    {
        foreach (self::getList((int)$itemId, 20) as $row) {
            if ($kind !== '' && $row['kind'] !== $kind) continue;
            $ver = self::load((int)$row['id']);
            if ($ver) return $ver;
        }
        return null;
    }

    /**
     * Откат элемента к версии. Текущее состояние перед применением снимается
     * как новая версия (комментарий «перед откатом»), поэтому откат обратим.
     * @return array {ok: bool, error?: string, item_id?: int, kind?: string, order?: []}
     */
    public static function restore(int $versionId): array
    {
        $ver = self::load((int)$versionId);
        if (!$ver) {
            return ['ok' => false, 'error' => 'Version not found'];
        }
        $itemId = (int)$ver['item_id'];
        $kind = $ver['kind'];
        $data = is_array($ver['data'] ?? null) ? $ver['data'] : [];
        if (!$itemId) {
            return ['ok' => false, 'error' => 'Version is broken (no source id)'];
        }
        $userId = (int)(CurrentUser::get()?->getId() ?? 0);
        // проверка права отката: страница - по правам страницы, блок - по праву на блок
        if ($kind === self::KIND_PAGE) {
            $row = ItemBase::loadRow($itemId);
            if ($row) {
                if (!PageRights::can($itemId, PageRights::RIGHT_ROLLBACK, $userId)) {
                    return ['ok' => false, 'error' => 'Access denied'];
                }
            } elseif (!self::canGlobalRollback($userId)) {
                return ['ok' => false, 'error' => 'Access denied'];
            }
            return self::restorePage($itemId, $data);
        }
        $row = ItemBase::loadRow($itemId);
        if ($row) {
            if (!AccessController::can($userId, ActionDictionary::ACTION_ITEM_ROLLBACK, $itemId)) {
                return ['ok' => false, 'error' => 'Access denied'];
            }
        } elseif (!self::canGlobalRollback($userId)) {
            return ['ok' => false, 'error' => 'Access denied'];
        }
        return self::restoreBlock($itemId, $data);
    }

    protected static function canGlobalRollback(int $userId): bool
    {
        try {
            $user = \Awz\Editor\Access\Model\UserModel::createFromId($userId);
            return $user->isAdmin()
                || (bool)$user->getPermission(\Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_ROLLBACK)
                || (bool)$user->getPermission(\Awz\Editor\Access\Custom\PermissionDictionary::MODULE_SETT_EDIT);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Откат блока: имя, параметры, права, контент. Исходник удалён -
     * блок пересоздается из снимка (новый id, привязка к прежней странице).
     */
    public static function restoreBlock(int $itemId, array $data): array
    {
        $iblockId = Iblock::getIblockId();
        $row = ItemBase::loadRow($itemId);
        if (!$row) {
            // восстановление удаленного блока из снимка
            $newId = self::recreateFromData($data, (int)($data['parent'] ?? 0));
            if (!$newId) {
                return ['ok' => false, 'error' => 'Source element not found and recreate failed'];
            }
            return ['ok' => true, 'item_id' => $newId, 'kind' => self::KIND_BLOCK, 'recreated' => 'Y'];
        }
        self::snapshot($itemId, self::KIND_BLOCK, 'перед откатом');
        $paramsRaw = (string)($data['params'] ?? '');
        $fields = [
            'NAME' => (string)($data['name'] ?? ''),
        ];
        $content = (string)($data['content'] ?? '');
        if ($content !== '') {
            $fields['DETAIL_TEXT'] = $content;
            $fields['DETAIL_TEXT_TYPE'] = 'html';
        }
        $el = new \CIBlockElement();
        if ((string)$fields['NAME'] !== '') {
            if (!$el->Update($itemId, $fields, false, false, true)) {
                return ['ok' => false, 'error' => 'Restore update error: '.(string)$el->LAST_ERROR];
            }
        }
        $setProps = [];
        if ($paramsRaw !== '') $setProps['PARAMS'] = $paramsRaw;
        if (array_key_exists('access', $data)) $setProps['ACCESS'] = (string)$data['access'];
        if ($setProps) {
            \CIBlockElement::SetPropertyValuesEx($itemId, $iblockId, $setProps);
        }
        ItemBase::clearCache($itemId);
        return ['ok' => true, 'item_id' => $itemId, 'kind' => self::KIND_BLOCK];
    }

    /**
     * Откат страницы: имя, права, порядок/состав блоков.
     * Удалённые блоки пересоздаются из их последних снимков, добавленные после
     * точки отката отвязываются от страницы.
     */
    public static function restorePage(int $pageId, array $data): array
    {
        $iblockId = Iblock::getIblockId();
        $row = ItemBase::loadRow($pageId);
        if (!$row) {
            return ['ok' => false, 'error' => 'Page not found'];
        }
        $pageIblockId = (int)($row['IBLOCK_ID'] ?? 0) ?: $iblockId;
        self::snapshot($pageId, self::KIND_PAGE, 'перед откатом');
        // состав из снимка: пересоздаем удаленные блоки из их снимков
        $order = is_array($data['order'] ?? null) ? array_values(array_filter(array_map('intval', $data['order']))) : [];
        $orderNew = [];
        foreach ($order as $blockId) {
            $blockRow = ItemBase::loadRow($blockId);
            if ($blockRow) {
                $orderNew[] = $blockId;
                continue;
            }
            $latest = self::getLatestForItem($blockId, self::KIND_BLOCK);
            if (!$latest) continue;
            $blockData = is_array($latest['data'] ?? null) ? $latest['data'] : [];
            $newId = self::recreateFromData($blockData, $pageId);
            if ($newId) $orderNew[] = $newId;
        }
        // отвязка блоков, добавленных после точки отката
        $res = \CIBlockElement::GetList(
            [],
            ['IBLOCK_ID' => $iblockId, 'PROPERTY_PARENT' => $pageId, 'CHECK_PERMISSIONS' => 'N'],
            false, false, ['ID']
        );
        while ($child = $res->Fetch()) {
            $childId = (int)$child['ID'];
            if (in_array($childId, $orderNew, true)) continue;
            \CIBlockElement::SetPropertyValuesEx($childId, $iblockId, ['PARENT' => false]);
            ItemBase::clearCache($childId);
        }
        $setProps = ['PARAMS' => Json::encode($orderNew)];
        if (array_key_exists('access', $data)) {
            \Awz\Editor\PageRights::ensureAccessProperty($pageIblockId);
            $setProps['ACCESS'] = (string)$data['access'];
        }
        \CIBlockElement::SetPropertyValuesEx($pageId, $pageIblockId, $setProps);
        $name = (string)($data['name'] ?? '');
        if ($name !== '' && (string)$row['NAME'] !== $name) {
            (new \CIBlockElement())->Update($pageId, ['NAME' => $name], false, false, true);
        }
        ItemBase::clearCache($pageId);
        PageRights::clearCache($pageId);
        return ['ok' => true, 'item_id' => $pageId, 'kind' => self::KIND_PAGE, 'order' => $orderNew];
    }

    /**
     * Пересоздание блока из снимка: тип, имя, параметры, права, контент.
     * @param int $parentId страница-контейнер для привязки (0 - без привязки)
     * @return int новый id элемента (0 - ошибка)
     */
    protected static function recreateFromData(array $data, int $parentId): int
    {
        try {
            $typeRaw = trim((string)($data['type'] ?? ''));
            $class = $typeRaw !== '' && class_exists($typeRaw)
                ? $typeRaw
                : (Items\Registry::resolveClass($typeRaw) ?? '');
            if ($class === '' || !class_exists($class)) return 0;
            $name = (string)($data['name'] ?? '');
            /** @var ItemBase $item */
            $item = $class::create(0, $name);
            if (!$item) return 0;
            $paramsRaw = (string)($data['params'] ?? '');
            $content = (string)($data['content'] ?? '');
            $params = [];
            if ($paramsRaw !== '') {
                try {
                    $decoded = Json::decode($paramsRaw);
                    if (is_array($decoded)) $params = $decoded;
                } catch (\Throwable $e) {}
            }
            if ($params) {
                $item->setParams($params);
                $item->save();
            }
            if (array_key_exists('access', $data)) {
                $access = [];
                try {
                    $decoded = Json::decode((string)$data['access']);
                    if (is_array($decoded)) $access = $decoded;
                } catch (\Throwable $e) {}
                $item->setAccess($access);
                $item->save();
            }
            if ($content !== '') {
                $item->setContent($content);
            }
            if ($parentId > 0) {
                $item->setParent($parentId);
            }
            return $item->getId();
        } catch (\Throwable $e) {
            Logger::error('Versions::recreateFromData: исключение', [
                'error' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);
            return 0;
        }
    }

    /**
     * Удаление версии вручную (право отката)
     */
    public static function delete(int $versionId): bool
    {
        $ver = self::load((int)$versionId);
        if (!$ver) return false;
        $userId = (int)(CurrentUser::get()?->getId() ?? 0);
        $allowed = false;
        if ($ver['kind'] === self::KIND_PAGE) {
            $allowed = PageRights::can((int)$ver['item_id'], PageRights::RIGHT_ROLLBACK, $userId)
                || self::canGlobalRollback($userId);
        } else {
            $allowed = AccessController::can($userId, ActionDictionary::ACTION_ITEM_ROLLBACK, (int)$ver['item_id'])
                || self::canGlobalRollback($userId);
        }
        if (!$allowed) return false;
        \CIBlockElement::Delete((int)$versionId);
        return true;
    }

    /**
     * Настройки политики хранения снимков (кол-во хранимых версий):
     *  - дневные (новейший снимок каждого из последних N дней);
     *  - недельные (новейший снимок каждой из последних N недель);
     *  - месячные (новейший снимок каждого из последних N месяцев).
     * Самый свежий снимок элемента хранится всегда (точка отката текущего состояния).
     */
    public static function getSettings(): array
    {
        return [
            'daily' => (int)Option::get('awz.editor', 'VERSION_DAILY', '7'),
            'weekly' => (int)Option::get('awz.editor', 'VERSION_WEEKLY', '4'),
            'monthly' => (int)Option::get('awz.editor', 'VERSION_MONTHLY', '3'),
        ];
    }

    /**
     * Агент очистки снимков, не попадающих в политику хранения.
     * Запускается раз в 30 минут; один шаг ограничен 20 секундами
     * (опция VERSIONS_STEP_SECONDS), состояние курсора в файле
     * /upload/awz.editor/versions_agent.json, при следующем запуске
     * продолжается. Обрабатываются только снимки старше 1 суток — свежие
     * записи никогда не удаляются. За шаг решение принимается по каждому
     * исходному элементу (группа VER_ID): остаются самый свежий снимок,
     * новейшие в каждом дневном/недельном/месячном ведре; остальное удаляется.
     */
    public static function agent(): string
    {
        $start = microtime(true);
        $stepLimit = (float)Option::get('awz.editor', 'VERSIONS_STEP_SECONDS', (string)self::STEP_SECONDS);
        if ($stepLimit <= 0) {
            $stepLimit = (float)self::STEP_SECONDS;
        }
        $iblockId = Iblock::getIblockId();
        if (!$iblockId) {
            self::clearState();
            return self::AGENT_FUNC;
        }
        $settings = self::getSettings();
        if ($settings['daily'] <= 0 && $settings['weekly'] <= 0 && $settings['monthly'] <= 0) {
            // хранится только самый свежий снимок — без ограничения по ведрам
        }

        // трогаем только записи старше 1 суток
        $cutoff = new \Bitrix\Main\Type\DateTime();
        $cutoff->add('-'.self::MIN_AGE_SECONDS.' seconds');

        $state = self::loadState();
        $cursor = (int)($state['cursor'] ?? 0);
        $deletedTotal = 0;
        $timedOut = false;

        try {
            $res = \CIBlockElement::GetList(
                ['ID' => 'ASC'],
                [
                    'IBLOCK_ID' => $iblockId,
                    'PROPERTY_TYPE' => self::TYPE_VERSION,
                    'CHECK_PERMISSIONS' => 'N',
                    '>ID' => $cursor,
                ],
                false,
                ['nTopCount' => self::BATCH_SIZE],
                ['ID', 'PROPERTY_VER_ID']
            );
            $seen = [];
            while ($row = $res->Fetch()) {
                $cursor = (int)$row['ID'];
                $itemId = (int)($row['PROPERTY_VER_ID_VALUE'] ?? 0);
                if ($itemId > 0 && !isset($seen[$itemId])) {
                    $seen[$itemId] = true;
                    $deletedTotal += self::cleanItem($iblockId, $itemId, $settings, $cutoff);
                    if ((microtime(true) - $start) >= $stepLimit) {
                        $timedOut = true;
                        break;
                    }
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Versions::agent: ошибка чтения версий', [
                'error' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);
            self::clearState();
            return self::AGENT_FUNC;
        }

        if ($timedOut || $deletedTotal === 0) {
            // есть следующий шаг или круг завершен - фиксируем курсор
            $hasMore = true;
            if (!$timedOut) {
                try {
                    $next = \CIBlockElement::GetList(
                        ['ID' => 'ASC'],
                        ['IBLOCK_ID' => $iblockId, 'PROPERTY_TYPE' => self::TYPE_VERSION, 'CHECK_PERMISSIONS' => 'N', '>ID' => $cursor],
                        false,
                        ['nTopCount' => 1],
                        ['ID']
                    )->Fetch();
                    $hasMore = !empty($next);
                } catch (\Throwable $e) {
                    $hasMore = false;
                }
            }
            if ($timedOut || $hasMore) {
                self::saveState(['cursor' => $cursor, 'updated' => time()]);
                return self::AGENT_FUNC;
            }
        }

        self::clearState();
        return self::AGENT_FUNC;
    }

    /**
     * Очистка снимков одного исходного элемента по политике хранения
     * @return int количество удаленных снимков
     */
    protected static function cleanItem(int $iblockId, int $itemId, array $settings, \Bitrix\Main\Type\DateTime $cutoff): int
    {
        $res = \CIBlockElement::GetList(
            ['PROPERTY_VER_NUM' => 'DESC'],
            [
                'IBLOCK_ID' => $iblockId,
                'PROPERTY_TYPE' => self::TYPE_VERSION,
                'PROPERTY_'.self::PROP_VER_ID => $itemId,
                'CHECK_PERMISSIONS' => 'N',
                '<DATE_CREATE' => $cutoff,
            ],
            false,
            false,
            ['ID', 'DATE_CREATE', self::PROP_VER_NUM]
        );
        // самый свежий снимок старше суток всегда хранится (точка отката),
        // более свежие записи агенту запрещено трогать
        $newest = true;
        $deleteIds = [];
        $perBucket = [];
        while ($row = $res->Fetch()) {
            $verId = (int)$row['ID'];
            $created = $row['DATE_CREATE'] instanceof \Bitrix\Main\Type\DateTime ? $row['DATE_CREATE'] : null;
            $ts = $created ? $created->getTimestamp() : 0;
            if ($newest) {
                $newest = false; // первый в списке = самый свежий - не удаляем
                continue;
            }
            if (!$ts) continue;
            $kept = false;
            foreach (self::buckets($ts, $settings) as $bucket) {
                if (!isset($perBucket[$bucket['k']])) $perBucket[$bucket['k']] = 0;
                if ($perBucket[$bucket['k']] < $bucket['n']) {
                    $perBucket[$bucket['k']]++;
                    $kept = true;
                    break;
                }
            }
            if (!$kept) {
                $deleteIds[] = $verId;
            }
        }
        foreach ($deleteIds as $delId) {
            \CIBlockElement::Delete($delId);
        }
        return count($deleteIds);
    }

    /**
     * Ведра хранения для даты снимка: [ключ => кол-во разрешенных в ведре]
     * Дневное - N последних дней, недельное - N последних недель, месячное - N последних месяцев.
     */
    protected static function buckets(int $ts, array $settings): array
    {
        $result = [];
        if ($settings['daily'] > 0) {
            $result['d:'.date('Y-m-d', $ts)] = ['k' => 'd:'.date('Y-m-d', $ts), 'n' => $settings['daily']];
        }
        if ($settings['weekly'] > 0) {
            $result['w:'.date('oW', $ts)] = ['k' => 'w:'.date('oW', $ts), 'n' => $settings['weekly']];
        }
        if ($settings['monthly'] > 0) {
            $result['m:'.date('Ym', $ts)] = ['k' => 'm:'.date('Ym', $ts), 'n' => $settings['monthly']];
        }
        return $result;
    }

    protected static function stateFile(): string
    {
        $root = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
        if ($root === '') {
            $root = rtrim((string)realpath(__DIR__.'/../../../../'), '/\\');
        }
        $dir = $root.'/upload/awz.editor';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir.'/versions_agent.json';
    }

    protected static function loadState(): array
    {
        $file = self::stateFile();
        if (!is_file($file)) return [];
        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') return [];
        $decoded = @json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected static function saveState(array $state): void
    {
        $file = self::stateFile();
        $raw = Json::encode($state);
        @file_put_contents($file, $raw, LOCK_EX);
    }

    protected static function clearState(): void
    {
        $file = self::stateFile();
        if (is_file($file)) {
            @unlink($file);
        }
    }

    protected static function decodeOrder(string $raw): array
    {
        if ($raw === '') return [];
        try {
            $decoded = Json::decode($raw);
        } catch (\Throwable $e) {
            $decoded = null;
        }
        if (!is_array($decoded)) {
            // легаси-формат: id через запятую
            $decoded = explode(',', $raw);
        }
        return array_values(array_filter(array_map('intval', $decoded)));
    }

    protected static function userName(int $userId): string
    {
        if ($userId <= 0) return '';
        static $cache = [];
        if (isset($cache[$userId])) return $cache[$userId];
        $name = '';
        $res = \CUser::GetByID($userId);
        if ($row = $res->Fetch()) {
            $parts = array_filter([trim((string)$row['NAME']), trim((string)$row['LAST_NAME'])]);
            $name = implode(' ', $parts);
            if ($name === '') $name = (string)$row['LOGIN'];
        }
        return $cache[$userId] = $name;
    }
}
