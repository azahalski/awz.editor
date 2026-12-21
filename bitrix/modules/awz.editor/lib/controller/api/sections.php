<?php
namespace Awz\Editor\Controller\Api;

use Awz\Editor\Iblock;
use Awz\Editor\SectionBase as Section;

/**
 * Группы блоков (разделы ИБ) и создание страниц-контейнеров.
 * Трейт для \Awz\Editor\Controller\Api\Editor.
 */
trait Sections
{
    public static function getSectionsActions(): array
    {
        return [
            'sectionList' => ['prefilters' => []],
            'sectionAdd' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'sectionRename' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'sectionDelete' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'pageAdd' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
        ];
    }

    /** Список групп блоков: кодовые группы из реестра + разделы ИБ */
    public function sectionListAction(): array
    {
        $result = [];
        // шаблоны без раздела, сгруппированные по коду типа
        $byType = [];
        foreach (Section::getUngroupedItems() as $row) {
            $byType[\Awz\Editor\Items\Registry::getTypeCode((string)$row['PROPERTY_TYPE_VALUE'])][] = $row;
        }
        $itemCard = static function ($row): array {
            $typeCode = \Awz\Editor\Items\Registry::getTypeCode((string)$row['PROPERTY_TYPE_VALUE']);
            $cls = \Awz\Editor\Items\Registry::getItemClass($typeCode) ?? '';
            return [
                'id' => (int)$row['ID'],
                'name' => $row['NAME'],
                'type' => $typeCode,
                'description' => $cls && class_exists($cls) ? $cls::getDescription() : '',
                'svg' => $cls && class_exists($cls) ? $cls::getSvg() : '',
                'preview' => \Awz\Editor\ItemBase::getRowListPreviewHtml($row, $cls),
            ];
        };
        // кодовые группы блоков (lib/items/*/section.php), порядок - по getSort()
        $groups = \Awz\Editor\Items\Registry::getGroups();
        uasort($groups, function ($a, $b) {
            return $a::getSort() <=> $b::getSort();
        });
        foreach ($groups as $groupCode => $groupClass) {
            $items = [];
            foreach ($groupClass::getItemClasses() as $typeCode => $cls) {
                foreach ($byType[$typeCode] ?? [] as $row) {
                    $items[] = $itemCard($row);
                }
            }
            if (!$items) {
                // шаблонов еще нет - палитра создания по типам группы
                foreach ($groupClass::getItemClasses() as $typeCode => $cls) {
                    $items[] = [
                        'id' => 0,
                        'name' => $cls::getTitle(),
                        'type' => $typeCode,
                        'description' => $cls::getDescription(),
                        'svg' => $cls::getSvg(),
                        'preview' => $cls::getSvg(),
                    ];
                }
            }
            $result[] = ['id' => $groupCode, 'name' => $groupClass::getName(), 'items' => $items];
        }
        // типы без кодовой группы
        $rest = [];
        foreach ($byType as $typeCode => $rows) {
            if (\Awz\Editor\Items\Registry::getItemClass($typeCode)) continue;
            foreach ($rows as $row) {
                $rest[] = $itemCard($row);
            }
        }
        if ($rest) {
            $result[] = [
                'id' => 'other',
                'name' => 'Другое',
                'note' => 'Блоки с повреждёнными идентификаторами: их тип (PROPERTY_TYPE) не найден в реестре блоков. Такие блоки нельзя добавить на страницу — их следует удалить.',
                'broken' => true,
                'items' => $rest,
            ];
        }
        // разделы, созданные в админке (системный ИБ блоков и другие ИБ)
        foreach (Section::getList() as $section) {
            $items = [];
            foreach ($section->getItems() as $row) {
                $items[] = $itemCard($row);
            }
            $result[] = [
                'id' => $section->getId(),
                // NAME раздела ИБ (getName() - код кодовой группы, у разделов админки пустой)
                'name' => $section->getTitle() !== '' ? $section->getTitle() : 'Без названия',
                'items' => $items,
            ];
        }
        return ['sections' => $result];
    }

    public function sectionAddAction(string $name = ''): ?array
    {
        if (!$this->checkEditSettings()) return null;
        $section = Section::add($name);
        if (!$section) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Add error');
            return null;
        }
        return ['id' => $section->getId(), 'name' => $section->getTitle()];
    }

    public function sectionRenameAction(int $id = 0, string $name = ''): ?array
    {
        if (!$this->checkEditSettings()) return null;
        $section = Section::getById($id);
        if (!$section || !$section->rename($name)) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Rename error');
            return null;
        }
        return ['id' => $id, 'name' => $name];
    }

    public function sectionDeleteAction(int $id = 0): ?array
    {
        if (!$this->checkEditSettings()) return null;
        $section = Section::getById($id);
        if (!$section || !$section->delete()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Delete error');
            return null;
        }
        return ['id' => $id];
    }

    /** Создание пустого элемента-страницы в системном инфоблоке (для параметров awz:editor.page) */
    public function pageAddAction(string $name = ''): ?array
    {
        if (!$this->checkEditSettings()) return null;
        $iblockId = Iblock::getIblockId();
        if (!$iblockId) {
            $this->errorCollection[] = new \Bitrix\Main\Error('No iblock');
            return null;
        }
        $el = new \CIBlockElement();
        $id = (int)$el->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => $name !== '' ? $name : 'Новая страница',
            'ACTIVE' => 'Y',
            'SORT' => 500,
            'PROPERTY_VALUES' => [
                'TYPE' => 'page',
                'PARAMS' => \Bitrix\Main\Web\Json::encode([]),
                // права новой страницы: просмотр явно включен для всех ролей,
                // остальные права не заданы - действуют глобальные настройки роли
                'ACCESS' => \Bitrix\Main\Web\Json::encode(\Awz\Editor\PageRights::defaultAccess()),
            ],
        ]);
        if (!$id) {
            $this->errorCollection[] = new \Bitrix\Main\Error($el->LAST_ERROR ?: 'Add error');
            return null;
        }
        // версионность: начальный снимок страницы
        \Awz\Editor\Versions::snapshot($id, \Awz\Editor\Versions::KIND_PAGE, 'страница создана');
        return ['id' => $id, 'name' => $name !== '' ? $name : 'Новая страница'];
    }
}
