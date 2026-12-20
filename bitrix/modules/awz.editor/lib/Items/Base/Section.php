<?php
namespace Awz\Editor\Items\Base;

/**
 * Кодовая группа «Базовые блоки» (lib/items/base/).
 */
class Section extends \Awz\Editor\SectionBase
{
    public static function getName(): string
    {
        return 'Базовые блоки';
    }

    public static function getSort(): int
    {
        return 100;
    }
}
