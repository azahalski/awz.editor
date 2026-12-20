<?php
namespace Awz\Editor;

use Bitrix\Main\Loader;

Loader::includeModule('iblock');

/**
 * Базовый класс группы блоков (раздела).
 * Инстанс - раздел системного инфоблока (группа, созданная в админке).
 * Наследники в lib/items/<группа>/section.php описывают кодовые группы блоков:
 *   Awz\Editor\Items\Titles\Section и т.п.
 */
abstract class SectionBase
{
    protected int $id;
    protected array $fields;

    public function __construct(int $id = 0, array $fields = [])
    {
        $this->id = $id;
        $this->fields = $fields;
    }

    /**
     * Код группы (совпадает с именем папки в lib/items/)
     */
    public static function getCode(): string
    {
        $parts = explode('\\', static::class);
        $group = $parts[count($parts) - 2] ?? '';
        if (!$group || mb_strtolower($group) === 'editor') return '';
        return mb_strtolower($group);
    }

    /**
     * Название группы для конструктора
     */
    public static function getName(): string
    {
        return static::getCode();
    }

    /**
     * Сортировка группы в палитре
     */
    public static function getSort(): int
    {
        return 500;
    }

    /**
     * Классы блоков группы (код типа => FQN) - определяются реестром по папке группы
     */
    public static function getItemClasses(): array
    {
        return Items\Registry::getGroupItemClasses(static::getCode());
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return (string)($this->fields['NAME'] ?? static::getName());
    }

    public static function getById(int $id): ?Section
    {
        $res = \CIBlockSection::GetList([], ['ID' => $id, 'IBLOCK_ID' => Iblock::getIblockId()], false, [], ['nTopCount' => 1]);
        if ($row = $res->GetNext(true, false)) {
            return new Section((int)$row['ID'], $row);
        }
        return null;
    }

    public static function getList(): array
    {
        $result = [];
        $iblockId = Iblock::getIblockId();
        if (!$iblockId) return $result;
        // без $arNavStartParams: массив без nPageSize включает постраничку с размером по умолчанию (10),
        // из-за чего список разделов в палитре «Добавить блок» обрезался/смещался по PAGEN из сессии
        $res = \CIBlockSection::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => $iblockId],
            false,
            ['ID', 'NAME', 'SORT', 'CODE']
        );
        while ($row = $res->GetNext(true, false)) {
            $result[] = new Section((int)$row['ID'], $row);
        }
        return $result;
    }

    public static function add(string $name, int $sort = 500): ?Section
    {
        $iblockId = Iblock::getIblockId();
        if (!$iblockId) return null;
        $bs = new \CIBlockSection();
        $id = (int)$bs->Add([
            'NAME' => $name,
            'IBLOCK_ID' => $iblockId,
            'IBLOCK_SECTION_ID' => 0,
            'SORT' => $sort,
            'ACTIVE' => 'Y',
        ]);
        if (!$id) return null;
        return Section::getById($id);
    }

    public function rename(string $name): bool
    {
        $bs = new \CIBlockSection();
        return (bool)$bs->Update($this->id, ['NAME' => $name]);
    }

    public function delete(): bool
    {
        return (bool)\CIBlockSection::Delete($this->id);
    }

    /**
     * Блоки (элементы ИБ) внутри группы
     */
    public function getItems(): array
    {
        ItemBase::ensurePreviewProperty();
        $result = [];
        $res = \CIBlockElement::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => Iblock::getIblockId(), 'SECTION_ID' => $this->id],
            false,
            false,
            ['ID', 'NAME', 'SORT', 'CODE', 'PROPERTY_TYPE', 'PROPERTY_PARAMS', 'PROPERTY_ACCESS', 'PROPERTY_PREVIEW_PIC']
        );
        while ($row = $res->GetNext(true, false)) {
            $result[] = $row;
        }
        return $result;
    }

    /**
     * Блоки без привязки к группе (SECTION_ID = 0)
     */
    public static function getUngroupedItems(): array
    {
        ItemBase::ensurePreviewProperty();
        $result = [];
        $iblockId = Iblock::getIblockId();
        if (!$iblockId) return $result;
        $res = \CIBlockElement::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => $iblockId],
            false,
            false,
            ['ID', 'NAME', 'SORT', 'CODE', 'PROPERTY_TYPE', 'PROPERTY_PARAMS', 'PROPERTY_ACCESS', 'PROPERTY_PARENT', 'IBLOCK_SECTION_ID', 'PROPERTY_PREVIEW_PIC']
        );
        while ($row = $res->GetNext(true, false)) {
            // в палитре — только шаблоны: без раздела, не «страница», не снимок версии
            // (TYPE=version) и не экземпляр блока на странице (PARENT)
            if ((int)($row['IBLOCK_SECTION_ID'] ?? 0) === 0
                && (string)($row['PROPERTY_TYPE_VALUE'] ?? '') !== 'page'
                && (string)($row['PROPERTY_TYPE_VALUE'] ?? '') !== \Awz\Editor\Versions::TYPE_VERSION
                && (string)($row['PROPERTY_PARENT_VALUE'] ?? '') === '') {
                $result[] = $row;
            }
        }
        return $result;
    }
}
