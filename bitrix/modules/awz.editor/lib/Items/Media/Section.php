<?php
namespace Awz\Editor\Items\Media;

/**
 * Кодовая группа «Медиа» (lib/items/media/).
 */
class Section extends \Awz\Editor\SectionBase
{
    public static function getName(): string
    {
        return 'Медиа';
    }

    public static function getSort(): int
    {
        return 110;
    }
}
