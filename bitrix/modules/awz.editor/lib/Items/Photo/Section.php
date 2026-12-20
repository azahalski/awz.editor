<?php
namespace Awz\Editor\Items\Photo;

/**
 * Кодовая группа «Фото» (lib/items/photo/).
 */
class Section extends \Awz\Editor\SectionBase
{
    public static function getName(): string
    {
        return 'Фото';
    }

    public static function getSort(): int
    {
        return 105;
    }
}
