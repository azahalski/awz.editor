# Вывод блоков в шаблонах и свой блок
<!-- dev-start -->

## Публикация страницы-конструктора

На нужной странице опубликуйте компонент **awz:editor.page**: в форме выбора компонента он находится по пути `Zahalski.dev` -> `AWZ: Редактор` -> `AWZ: Редактор (страница блоков)`.

Основные параметры компонента:

| Параметр | Значение |
|---|---|
| Элемент-страница | id элемента инфоблока `awz_editor`; пусто — страница определяется автоматически по хешу текущего URL (md5) и при отсутствии создается |
| Режим редактирования | «Блоки + конструктор редакторам» / «Без редактирования» / «Только кнопки по JS» (второй вызов к уже выведенным блокам, обычно кешируемым) |
| Система классов блоков | `awz-edt-*` (классы модуля, не зависят от Bootstrap) или Bootstrap 5 (классы сайта); в админке всегда `awz-edt-*` |
| Подключать Bootstrap 5 | подключение фреймворка из состава компонента |

## Работа через пользовательское поле

Редактор умеет работать как пользовательское свойство любого инфоблока:

1) В настройках инфоблока создайте свойство типа «Строка»;
2) выберите пользовательский тип **«AWZ: Редактор (блоки)»** (код типа `awz_editor_json`);
3) в форме редактирования элемента появится таб-конструктор — так же, как на сайте: подключается тот же компонент `awz:editor.page` с привязкой к элементу и коду свойства.

Значение свойства — JSON-список id элементов ИБ блоков в порядке вывода (например, `[10, 11, 12]`). Порядок на странице задается конструктором, состав — привязкой блоков.

## Вывод блоков в своих шаблонах

### Публичный API \Awz\Editor\Render

```php
use Awz\Editor\Render;

echo Render::item(15);            // один блок по id
echo Render::ids([10, 11, 12]);   // список блоков в заданном порядке
echo Render::section($sectionId); // все блоки раздела системного инфоблока
```

Права применяются автоматически: блок, запрещенный роли текущего пользователя, не выведется (`canView` проверяется на каждом блоке).

### Вывод по значению свойства-конструктора

```php
use Awz\Editor\Render;
use Bitrix\Main\Web\Json;

// $arParams["IBLOCK_ID"], $arResult["ID"] - элемент с свойством BLOCKS (awz_editor_json)
$row = \CIBlockElement::GetList(
    [],
    ['ID' => $arResult['ID'], 'IBLOCK_ID' => $arParams['IBLOCK_ID']],
    false, false,
    ['ID', 'PROPERTY_BLOCKS']
)->Fetch();

$ids = Json::decode((string)$row['PROPERTY_BLOCKS_VALUE']);
if (is_array($ids) && $ids) {
    echo Render::ids($ids);
}
```

В шаблонах, где свойство выводится через `$arResult["DISPLAY_PROPERTIES"]["BLOCKS"]["~DISPLAY_VALUE"]`, рендер блоков происходит автоматически: пользовательский тип свойства отрисовывает каждый блок с проверкой прав.

### Компонент awz:editor.landingblock

Вывод одного блока по id — компонент **awz:editor.landingblock** (параметр «Блок» — id элемента инфоблока `awz_editor`). Он же используется внутри всех блоков: делает общую обертку блока (`awz-editor-block`), применяет фоны и классы, выводит контент с проверкой прав.

### Система классов

На сайте классы блоков зависят от режима: по умолчанию всегда `awz-edt-*` (не зависят от Bootstrap), при параметре `STYLE_MODE=bs` — классы Bootstrap 5. Тот же режим задается параметром компонента страницы и компонента блока.

## Свой блок: событие onBlockTypesCollect

Список типов блоков расширяется событием модуля **awz.editor** `onBlockTypesCollect` (D7). Обработчик возвращает `EventResult::SUCCESS` с параметрами:

* `types` — список своих типов: код типа => класс блока;
* `properties` (необязательно) — свои свойства системного инфоблока: создадутся автоматически, если их нет.

### 1. Обработчик события

```php
// local/php_interface/init.php (или init.php своего модуля)
use Bitrix\Main\EventManager;
use Bitrix\Main\Event;
use Bitrix\Main\EventResult;

EventManager::getInstance()->addEventHandler(
    'awz.editor',
    'onBlockTypesCollect',
    function (Event $event): EventResult {
        return new EventResult(EventResult::SUCCESS, [
            'types' => [
                'timeline' => '\Local\Editor\Blocks\Timeline',
            ],
            'properties' => [
                [
                    'CODE' => 'TIMELINE_DATA',
                    'NAME' => 'Данные таймлайна',
                    'PROPERTY_TYPE' => 'S',
                    'MULTIPLE' => 'Y',
                ],
            ],
        ]);
    }
);
```

После подключения обработчика тип появится в палитре конструктора (группу выбирает редактор — секция инфоблока), а свойства создадутся в системном инфоблоке `awz_editor_blocks` автоматически.

### 2. Класс блока

Класс наследует `\Awz\Editor\ItemBase`:

```php
<?php
namespace Local\Editor\Blocks;

use Awz\Editor\ItemBase;

class Timeline extends ItemBase
{
    public static function getTitle(): string
    {
        return 'Таймлайн'; // название в палитре конструктора
    }

    public static function getDescription(): string
    {
        return 'Этапы процесса во времени'; // описание в палитре
    }

    /** SVG-превью блока в палитре выбора */
    public static function getSvg(): string
    {
        return '<svg viewBox="0 0 120 70" xmlns="http://www.w3.org/2000/svg">'
            . '<rect x="1" y="1" width="118" height="68" rx="6" fill="#fff" stroke="#ccd3dc"/>'
            . '<circle cx="20" cy="20" r="6" fill="#9aa7b5"/><rect x="34" y="16" width="70" height="8" rx="3" fill="#dde3ea"/>'
            . '<circle cx="20" cy="44" r="6" fill="#9aa7b5"/><rect x="34" y="40" width="70" height="8" rx="3" fill="#dde3ea"/>'
            . '<rect x="18" y="24" width="4" height="14" fill="#dde3ea"/></svg>';
    }

    /**
     * Конфигурация полей всплывашки редактирования блока.
     * Типы: STRING (строка), HTML (визуальный редактор, значение хранится в DETAIL_TEXT),
     * TEXTAREA (многострочное), SB (стиль-виджет: отступы, границы, выравнивание и т.д.)
     */
    public static function getSettingsConfig(): array
    {
        return [
            'TITLE'   => ['NAME' => 'Заголовок', 'TYPE' => 'STRING'],
            'CONTENT' => ['NAME' => 'Содержимое (HTML)', 'TYPE' => 'HTML'],

            // стили блока — те же, что у встроенных блоков
            'BP'     => ['NAME' => 'Брейкпоинты блока', 'TYPE' => 'SB'],
            'MAR'    => ['NAME' => 'Отступы (m)', 'TYPE' => 'SB'],
            'PAD'    => ['NAME' => 'Отступы внутри (p)', 'TYPE' => 'SB'],
            'RADIUS' => ['NAME' => 'Скругления (rounded)', 'TYPE' => 'SB'],
            'BORDER' => ['NAME' => 'Границы', 'TYPE' => 'SB'],
            'ALIGN'  => ['NAME' => 'Выравнивание', 'TYPE' => 'SB'],
            'BG'     => ['NAME' => 'Цвет фона блока', 'TYPE' => 'SB'],
        ];
    }

    /** HTML блока на сайте (view). Обертка awz-editor-block, фон и классы применяются автоматически */
    public function getViewHtml(): string
    {
        $title = trim((string)$this->getParam('TITLE', ''));
        // HTML-поле хранится в детальном тексте элемента ИБ
        $content = (string)($this->getRaw()['DETAIL_TEXT'] ?? '');

        $result = '';
        if ($title !== '') {
            $result .= '<h3>' . htmlspecialcharsbx($title) . '</h3>';
        }
        if ($content !== '') {
            $result .= '<div class="local-timeline">' . $content . '</div>';
        }
        return $result;
    }
}
```

### 3. Поля настроек и хранение значений

* каждое поле `getSettingsConfig()` — свой ключ в JSON-параметрах блока (свойство `PROPERTY_PARAMS` элемента ИБ блока); сохранение — только через контроллер `awz:editor.Api.itemSave`;
* поля `TYPE => HTML` хранятся в детальном тексте элемента (читаются через `$this->getRaw()["DETAIL_TEXT"]`);
* поля `TYPE => SB` подключают виджеты стилей: брейкпоинты, отступы, границы, выравнивание — панель «Брейкпоинты блока» и поля внизу формы, как у встроенных блоков;
* общая обертка блока (маржа/паддинги/радиусы/границы/фон/выравнивание) применяется компонентом `awz:editor.landingblock` — своя верстка нужна только внутри `getViewHtml()`.

### 4. Права на свой блок

Права задаются как у встроенных блоков: индивидуальные права блока (`PROPERTY_ACCESS`, JSON по ролям) проверяются правилами `itemview` / `itemedit`; просмотр прав и откат версий — по правам модуля (см. раздел «Права доступа»).

<!-- dev-end -->
