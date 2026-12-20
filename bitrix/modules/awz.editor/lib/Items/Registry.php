<?php
namespace Awz\Editor\Items;

/**
 * Реестр групп и типов блоков.
 * Группа = папка lib/items/<код>/ с файлом section.php (класс Awz\Editor\items\<код>\section).
 * Тип блока = файл lib/items/<код>/items/<тип>.php (класс Awz\Editor\items\<код>\items\<Тип>).
 * Сканируются только имена файлов - классы подключает автозагрузчик Bitrix при обращении.
 */
class Registry
{
    /** @var array|null код группы => FQN секции */
    protected static ?array $groups = null;

    /** @var array|null код типа => FQN класса блока */
    protected static ?array $items = null;

    /** @var array|null код группы => [код типа => FQN] */
    protected static ?array $groupItems = null;

    public static function getGroups(): array
    {
        self::scan();
        return self::$groups;
    }

    /**
     * @return string|null FQN класса блока по коду типа (PROPERTY_TYPE)
     */
    public static function getItemClass(string $code): ?string
    {
        self::scan();
        return self::$items[self::getTypeCode($code)] ?? null;
    }

    /**
     * FQN класса блока по значению свойства TYPE (FQN в любом регистре или короткий код)
     */
    public static function resolveClass(string $stored): ?string
    {
        return self::getItemClass(self::getTypeCode($stored));
    }

    /**
     * Короткий код типа из значения свойства TYPE:
     * FQN класса (Awz\Editor\Items\Base\Items\Text) => text, либо уже код
     */
    public static function getTypeCode(string $stored): string
    {
        if (str_contains($stored, '\\')) {
            return mb_strtolower(basename(str_replace('\\', '/', $stored)));
        }
        return mb_strtolower($stored);
    }

    public static function getTypes(): array
    {
        self::scan();
        return self::$items;
    }

    public static function getGroupItemClasses(string $groupCode): array
    {
        self::scan();
        return self::$groupItems[mb_strtolower($groupCode)] ?? [];
    }

    protected static function scan(): void
    {
        if (self::$groups !== null) return;
        self::$groups = [];
        self::$items = [];
        self::$groupItems = [];
        foreach (glob(__DIR__.'/*/Section.php') ?: [] as $file) {
            $dir = basename(dirname($file));
            $group = mb_strtolower($dir);
            // FQN - по фактическому имени папки (Base), код группы - lowercase
            self::$groups[$group] = '\\Awz\\Editor\\Items\\'.$dir.'\\Section';
            self::$groupItems[$group] = [];
        }
        foreach (glob(__DIR__.'/*/Items/*.php') ?: [] as $file) {
            $dir = basename(dirname(dirname($file)));
            $group = mb_strtolower($dir);
            // класс - с фактическим регистром имени файла (TextBlock.php => TextBlock),
            // иначе автозагрузчик на case-sensitive FS не найдет файл
            $base = basename($file, '.php');
            $code = mb_strtolower($base);
            $class = '\\Awz\\Editor\\Items\\'.$dir.'\\Items\\'.$base;
            self::$items[$code] = $class;
            if (isset(self::$groupItems[$group])) {
                self::$groupItems[$group][$code] = $class;
            }
        }
    }
}
