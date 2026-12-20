<?php
namespace Awz\Editor\Items\Advantages;

/**
 * Кодовая группа «Преимущества» (lib/items/advantages/).
 */
class Section extends \Awz\Editor\SectionBase
{
    public static function getName(): string
    {
        return 'Преимущества';
    }

    public static function getSort(): int
    {
        return 110;
    }
}
