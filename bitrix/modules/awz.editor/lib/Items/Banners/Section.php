<?php
namespace Awz\Editor\Items\Banners;

/**
 * Кодовая группа «Баннеры» (lib/items/banners/).
 */
class Section extends \Awz\Editor\SectionBase
{
    public static function getName(): string
    {
        return 'Баннеры';
    }

    public static function getSort(): int
    {
        return 120;
    }
}
