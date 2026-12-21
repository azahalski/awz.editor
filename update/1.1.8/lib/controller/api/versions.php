<?php
namespace Awz\Editor\Controller\Api;

use Awz\Editor\ItemBase as Item;

/**
 * Версионность блоков и страниц: список снимков, откат, удаление снимка.
 * Трейт для \Awz\Editor\Controller\Api\Editor.
 */
trait Versions
{
    public static function getVersionsActions(): array
    {
        return [
            'versionsGet' => ['prefilters' => []],
            'versionPreview' => ['prefilters' => []],
            'blockVersionHtml' => ['prefilters' => []],
            'versionRestore' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'versionDelete' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
        ];
    }

    /**
     * Список версий элемента (блока или страницы), новые сверху.
     * Право на просмотр списка - как на сам элемент; флаг canRollback - право отката.
     */
    public function versionsGetAction(int $id = 0): ?array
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
        $props = is_array($row['PROPERTIES'] ?? null) ? $row['PROPERTIES'] : [];
        $type = trim((string)($props['TYPE']['VALUE'] ?? ''));
        $rowIblockId = (int)($row['IBLOCK_ID'] ?? 0);
        // страница-контейнер может быть элементом целевого (не системного) ИБ
        $isPage = $type === 'page'
            || ($rowIblockId > 0 && $rowIblockId !== \Awz\Editor\Iblock::getIblockId());
        $kind = $isPage ? \Awz\Editor\Versions::KIND_PAGE : \Awz\Editor\Versions::KIND_BLOCK;
        if ($kind === \Awz\Editor\Versions::KIND_PAGE) {
            $canView = \Awz\Editor\PageRights::can($id, \Awz\Editor\PageRights::RIGHT_VIEW);
            $canRollback = \Awz\Editor\PageRights::can($id, \Awz\Editor\PageRights::RIGHT_ROLLBACK);
        } else {
            $item = Item::load($id);
            if (!$item) {
                $this->errorCollection[] = new \Bitrix\Main\Error('Not found');
                return null;
            }
            $canView = $item->canView();
            $canRollback = $item->canRollback();
        }
        if (!$canView) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        $versions = [];
        foreach (\Awz\Editor\Versions::getList($id) as $ver) {
            $versions[] = [
                'id' => $ver['id'],
                'num' => $ver['num'],
                'date' => $ver['date'],
                'user' => $ver['user'],
                'comment' => $ver['comment'],
            ];
        }
        return [
            'id' => $id,
            'kind' => $kind,
            'canRollback' => $canRollback ? 'Y' : 'N',
            'versions' => $versions,
        ];
    }

    /**
     * HTML отдельного блока в версии (для предпросмотра существующих блоков
     * в составе версии страницы). БЕЗ изменения БД: рендер из снимка версии.
     */
    public function blockVersionHtmlAction(int $versionId = 0, int $blockId = 0): array
    {
        if ($versionId <= 0 || $blockId <= 0) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Empty params');
            return [];
        }
        $ver = \Awz\Editor\Versions::load($versionId);
        if (!$ver) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Version not found');
            return [];
        }
        if ((int)$ver['item_id'] !== $blockId) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Version does not belong to block');
            return [];
        }
        $data = is_array($ver['data'] ?? null) ? $ver['data'] : [];
        $type = trim((string)($data['type'] ?? ''));
        $class = $type !== '' && class_exists($type)
            ? $type
            : (string)(\Awz\Editor\Items\Registry::resolveClass($type) ?? '');
        if ($class === '' || !class_exists($class)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Type unknown');
            return [];
        }
        $viewData = $data;
        $viewData['item_id'] = $blockId;
        $html = \Awz\Editor\Versions::renderBlockHtmlFromData($viewData, $class);
        return ['id' => $blockId, 'versionId' => $versionId, 'html' => $html];
    }

    /**
     * Данные версии (снимка) для предпросмотра отката (БЕЗ изменения данных).
     * Возвращает текущее состояние элемента (снимок «до»), состав/порядок блоков
     * версии, найденные и пересоздаваемые из снимков блоки и имя страницы.
     */
    public function versionPreviewAction(int $versionId = 0): ?array
    {
        if ($versionId <= 0) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Empty versionId');
            return null;
        }
        $data = \Awz\Editor\Versions::previewData($versionId);
        if (empty($data['ok'])) {
            $this->errorCollection[] = new \Bitrix\Main\Error((string)($data['error'] ?? 'Preview error'));
            return null;
        }
        return $data;
    }

    /**
     * Откат элемента к версии (versionId).
     * Текущее состояние перед откатом автоматически сохраняется новой версией.
     */
    public function versionRestoreAction(int $versionId = 0): array
    {
        $result = \Awz\Editor\Versions::restore($versionId);
        if (empty($result['ok'])) {
            $this->errorCollection[] = new \Bitrix\Main\Error((string)($result['error'] ?? 'Restore error'));
            return [];
        }
        return $result;
    }

    /**
     * Удаление одного снимка версии (при праве отката)
     */
    public function versionDeleteAction(int $versionId = 0): array
    {
        $ver = \Awz\Editor\Versions::load($versionId);
        if (!$ver) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Version not found');
            return [];
        }
        if (!\Awz\Editor\Versions::delete($versionId)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied or delete error');
            return [];
        }
        return ['id' => (int)$versionId];
    }
}
