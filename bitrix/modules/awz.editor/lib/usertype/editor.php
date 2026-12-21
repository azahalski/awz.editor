<?php

namespace Awz\Editor\UserType;

use Awz\Editor\ItemBase as Item;
use Awz\Editor\Items\Registry;
use Awz\Editor\SectionBase as Section;
use Bitrix\Main\Loader;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

Loader::includeModule('iblock');

/**
 * Пользовательское свойство инфоблока awz_editor_json - конструктор блоков.
 * Значение - JSON-список id элементов ИБ блоков в порядке вывода.
 */
class Editor
{
    public const USER_TYPE = 'awz_editor_json';

    /**
     * Описание типа свойства для события iblock:OnIBlockPropertyBuildList
     */
    public static function getUserTypeDescription(): array
    {
        return [
                'PROPERTY_TYPE'        => 'S',
                'USER_TYPE'            => self::USER_TYPE,
                'DESCRIPTION'          => 'AWZ: Редактор (блоки)',
                'GetPropertyFieldHtml' => [__CLASS__, 'getPropertyFieldHtml'],
                'GetAdminListViewHTML' => [__CLASS__, 'getAdminListViewHTML'],
                'GetPublicViewHTML'    => [__CLASS__, 'getPublicViewHTML'],
                'ConvertToDB'          => [__CLASS__, 'convertToDB'],
                'ConvertFromDB'        => [__CLASS__, 'convertFromDB'],
                'GetLength'            => [__CLASS__, 'getLength'],
        ];
    }

    /**
     * Подготовка значения перед сохранением в БД.
     * Свойство хранит два вида JSON:
     *  - список ID блоков страницы ([1,2,3]) - нормализуется к массиву int;
     *  - ассоциативный JSON (настройки блока PARAMS, права ACCESS, снимок VER_DATA) - сохраняется как есть.
     */
    public static function convertToDB($arProperty, $value): array
    {
        $raw = $value['VALUE'] ?? '';
        $ids = null;

        if (is_array($raw)) {
            if (!self::isIdList($raw)) {
                return [
                        'VALUE'       => Json::encode($raw),
                        'DESCRIPTION' => $value['DESCRIPTION'] ?? '',
                ];
            }
            $ids = $raw;
        } else {
            $str = trim((string)$raw);
            $decoded = null;
            if ($str !== '' && (substr($str, 0, 1) === '{' || substr($str, 0, 1) === '[')) {
                try {
                    $decoded = Json::decode($str);
                } catch (\Throwable $e) {
                    $decoded = null;
                }
            }
            if (is_array($decoded) && !self::isIdList($decoded)) {
                // ассоциативный JSON (PARAMS блока, ACCESS, VER_DATA) - без нормализации
                return [
                        'VALUE'       => $str,
                        'DESCRIPTION' => $value['DESCRIPTION'] ?? '',
                ];
            }
            $ids = is_array($decoded) ? $decoded : self::parseValue($str);
        }

        $ids = array_values(array_filter(array_map('intval', $ids)));

        return [
                'VALUE'       => $ids ? Json::encode($ids) : '',
                'DESCRIPTION' => $value['DESCRIPTION'] ?? '',
        ];
    }

    /**
     * Проверка: значение - непустой список числовых ID (порядок блоков страницы)
     */
    protected static function isIdList(array $data): bool
    {
        if ($data === []) {
            return false;
        }
        if (array_values($data) !== $data) {
            return false;
        }
        foreach ($data as $v) {
            if (!is_numeric($v) || (int)$v != $v || (int)$v <= 0) {
                return false;
            }
        }
        return true;
    }

    /**
     * Чтение значения из БД
     */
    public static function convertFromDB($arProperty, $value): array
    {
        if (!isset($value['VALUE'])) {
            $value['VALUE'] = '';
        }

        return $value;
    }

    /**
     * Проверка заполненности для обязательных свойств
     */
    public static function getLength($arProperty, $value): int
    {
        $raw = $value['VALUE'] ?? '';
        $ids = is_array($raw) ? $raw : self::parseValue((string)$raw);

        return count(array_filter($ids));
    }

    /**
     * Вывод конструктора в форме редактирования элемента ИБ.
     * Как на сайте: подключается компонент awz:editor.page, ид элемента
     * и код свойства передаются параметрами (резолв по URL не используется).
     * Для еще не сохраненного элемента - конструктор без привязки к странице.
     */
    public static function getPropertyFieldHtml($arProperty, $value, $strHTMLControlName): string
    {
        global $APPLICATION;

        $name = (string)$strHTMLControlName['VALUE'];
        $elementId = (int)($_REQUEST['ID'] ?? 0);
        $iblockId = (int)($arProperty['IBLOCK_ID'] ?? 0);

        ob_start();
        if ($elementId > 0 && $iblockId > 0) {
            $APPLICATION->IncludeComponent(
                'awz:editor.page',
                '',
                [
                        'ELEMENT_ID'    => $elementId,
                        'PROPERTY_CODE' => (string)($arProperty['CODE'] ?? ''),
                        'INPUT_NAME'    => $name,
                ],
                false,
                ['HIDE_ICONS' => 'Y']
            );
        } else {
            $raw = is_array($value['VALUE'] ?? null)
                    ? Json::encode($value['VALUE'])
                    : (string)($value['VALUE'] ?? '');

            self::includeAssets();
            echo self::renderConstructor($name, self::parseValue($raw));
        }

        // стабильная обёртка: обработчик main::OnAdminTabControlBegin
        // переносит поле в отдельный таб формы элемента ИБ
        return '<div class="awz-editor-prop-field" data-prop-id="' . (int)($arProperty['ID'] ?? 0) . '">'
                . (string)ob_get_clean()
                . '</div>';
    }

    /**
     * Отображение значения в ячейке списка элементов ИБ
     */
    public static function getAdminListViewHTML($arProperty, $value, $strHTMLControlName): string
    {
        $items = self::parseValue((string)($value['VALUE'] ?? ''));
        if (!$items) {
            return '&nbsp;';
        }

        $titles = [];
        foreach ($items as $id) {
            $item = Item::load((int)$id);
            if ($item) {
                $titles[] = htmlspecialcharsbx($item->getName())
                        . ' <span style="color:#888;">[' . htmlspecialcharsbx($item::getTitle()) . ' #' . $id . ']</span>';
            } else {
                $titles[] = '<span style="color:#c00;">#' . $id . ' (не найден)</span>';
            }
        }

        return implode('<br>', $titles);
    }

    /**
     * Публичный вывод свойства (если используется стандартный рендер свойств)
     */
    public static function getPublicViewHTML($arProperty, $value, $strHTMLControlName): string
    {
        $items = self::parseValue((string)($value['VALUE'] ?? ''));
        $result = '';

        foreach ($items as $id) {
            $item = Item::load((int)$id);
            if (!$item || !$item->canView()) {
                continue;
            }
            $result .= $item->render();
        }

        return $result;
    }

    /**
     * Парсинг значения из JSON или строки через запятую в массив int ID
     */
    protected static function parseValue(string $value): array
    {
        $value = trim($value);
        if ($value === '') {
            return [];
        }

        try {
            $decoded = Json::decode($value);
        } catch (\Throwable $e) {
            $decoded = explode(',', $value);
        }

        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_map('intval', array_filter($decoded)));
    }

    /**
     * Подключение JS/CSS расширений
     */
    public static function includeAssets(): void
    {
        Extension::load([
                'ui.sidepanel-content',
                'ui.buttons',
                'ui.dialogs.messagebox',
                'awz.editor',
        ]);
    }

    /**
     * Конструктор блоков: список добавленных блоков + палитра групп
     */
    protected static function renderConstructor(string $name, array $items): string
    {
        $blocks = [];
        foreach ($items as $id) {
            $item = Item::load((int)$id);
            if (!$item) {
                continue;
            }
            $blocks[] = [
                    'id'    => $item->getId(),
                    'name'  => $item->getName(),
                    'type'  => $item::getTypeCode(),
                    'title' => $item::getTitle(),
            ];
        }

        $sections = [];

        // шаблоны без раздела, сгруппированные по коду типа
        $byType = [];
        foreach (Section::getUngroupedItems() as $row) {
            $byType[(string)$row['PROPERTY_TYPE_VALUE']][] = $row;
        }

        // кодовые группы блоков (lib/items/*/section.php)
        foreach (Registry::getGroups() as $groupCode => $groupClass) {
            $types = [];
            foreach ($groupClass::getItemClasses() as $typeCode => $cls) {
                foreach ($byType[$typeCode] ?? [] as $row) {
                    $types[] = [
                            'id'   => (int)$row['ID'],
                            'name' => $row['NAME'],
                            'type' => $typeCode,
                    ];
                }
            }
            if (!$types) {
                // шаблонов еще нет - палитра создания по типам группы
                foreach ($groupClass::getItemClasses() as $typeCode => $cls) {
                    $types[] = [
                            'id'   => 0,
                            'name' => $cls::getTitle(),
                            'type' => $typeCode,
                    ];
                }
            }
            $sections[] = [
                    'id'    => $groupCode,
                    'name'  => $groupClass::getName(),
                    'items' => $types,
            ];
        }

        // типы без кодовой группы
        $rest = [];
        foreach ($byType as $typeCode => $rows) {
            if (Registry::getItemClass($typeCode)) {
                continue;
            }
            foreach ($rows as $row) {
                $rest[] = [
                        'id'   => (int)$row['ID'],
                        'name' => $row['NAME'],
                        'type' => $typeCode,
                ];
            }
        }
        if ($rest) {
            $sections[] = [
                    'id'    => 'other',
                    'name'  => 'Другое',
                    'items' => $rest,
            ];
        }

        // разделы, созданные в админке
        foreach (Section::getList() as $section) {
            $types = [];
            foreach ($section->getItems() as $row) {
                $types[] = [
                        'id'   => (int)$row['ID'],
                        'name' => $row['NAME'],
                        'type' => $row['PROPERTY_TYPE_VALUE'],
                ];
            }
            $sections[] = [
                    'id'    => $section->getId(),
                    'name'  => $section->getTitle(),
                    'items' => $types,
            ];
        }

        ob_start();
        ?>
        <div class="awz-editor-constructor" data-input-name="<?= htmlspecialcharsbx($name) ?>">
            <input type="hidden"
                   class="awz-editor-value"
                   name="<?= htmlspecialcharsbx($name) ?>"
                   value="<?= htmlspecialcharsbx(Json::encode($items)) ?>">

            <div class="awz-editor-blocks-list">
                <?php foreach ($blocks as $block): ?>
                    <div class="awz-editor-block-row" data-id="<?= (int)$block['id'] ?>">
                        <span class="awz-editor-block-title">
                            <?= htmlspecialcharsbx($block['name']) ?> [<?= htmlspecialcharsbx($block['title']) ?>]
                        </span>
                        <span class="awz-editor-block-actions">
                            <a href="#" class="awz-editor-up">↑</a>
                            <a href="#" class="awz-editor-down">↓</a>
                            <a href="#" class="awz-editor-edit">изменить</a>
                            <a href="#" class="awz-editor-remove">удалить</a>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="awz-editor-palette">
                <?php foreach ($sections as $section): ?>
                    <div class="awz-editor-palette-group">
                        <div class="awz-editor-palette-title"><?= htmlspecialcharsbx($section['name']) ?></div>
                        <?php foreach ($section['items'] as $tpl): ?>
                            <a href="#"
                               class="awz-editor-add-block"
                               data-section="<?= htmlspecialcharsbx((string)$section['id']) ?>"
                               data-type="<?= htmlspecialcharsbx($tpl['type']) ?>"
                               data-template-id="<?= (int)$tpl['id'] ?>">
                                + <?= htmlspecialcharsbx($tpl['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return (string)ob_get_clean();
    }
}
