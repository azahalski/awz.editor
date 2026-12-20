<?php
namespace Awz\Editor;

use Awz\Editor\ItemBase as Item;
use Awz\Editor\SectionBase as Section;

/**
 * Публичный API вывода блоков редактора в коде.
 *
 * Примеры:
 *   \Awz\Editor\Render::section($sectionId);
 *   \Awz\Editor\Render::ids([10, 11, 12]);
 *   echo \Awz\Editor\Render::item(15);
 */
class Render
{
    /**
     * Вывод всех блоков раздела системного инфоблока
     */
    public static function section(int $sectionId): string
    {
        $result = '';
        foreach (Section::getById($sectionId)?->getItems() ?? [] as $row) {
            $result .= self::item((int)$row['ID']);
        }
        return $result;
    }

    /**
     * Вывод блоков по списку id в заданном порядке
     */
    public static function ids(array $ids): string
    {
        $result = '';
        foreach ($ids as $id) {
            $result .= self::item((int)$id);
        }
        return $result;
    }

    /**
     * Вывод одного блока
     */
    public static function item(int $id): string
    {
        $item = Item::load($id);
        if (!$item || !$item->canView()) return '';
        return $item->render();
    }
}
