# Документация для разработчиков
<!-- dev-start -->

## 1. Структура классов

### Awz\Editor

| Класс | Описание |
|-------|----------|
| Iblock | Системный инфоблок `awz_editor_blocks` (код модуля, опция `IBLOCK_ID`) |
| ItemBase | Базовый абстрактный класс блока: параметры, конфиг настроек, стили, рендер |
| SectionBase / Section | Базовый класс и реализация группы блоков (секция палитры) |
| Render | Публичный вывод блоков: `Render::item($id)`, `Render::ids([...])`, `Render::section($sectionId)` |
| Versions | Версионность блоков и страниц: снимки, политика хранения, откат |
| Events | События модуля (`onBlockTypesCollect` и др.) |
| PageRights | Права на страницу-конструктор (свойство страницы: просмотр, правка, откат) |
| Buffer | Буферизация вывода при рендере страницы из блоков |
| Usertype\Editor | Пользовательское свойство `awz_editor_json` («AWZ: Редактор (блоки)») |
| Controller\Api\* | Контроллеры `awz:editor.Api.*` (см. раздел 5) |
| Access\Permission\PermissionDictionary | Права модуля: просмотр/редактирование/удаление всех блоков, откат версий |
| McpTools | MCP-инструменты ИИ-агента (требуется модуль awz.bxorm) |
| Logger | Журналирование |

### Awz\Editor\Items

Реестр групп и типов блоков. Группа — папка `lib/items/<код>/` с файлом `Section.php` (класс `Awz\Editor\Items\<Группа>\Section`). Тип блока — файл `lib/items/<код>/items/<Тип>.php` (класс `Awz\Editor\Items\<Группа>\Items\<Тип>`). Сканируются только имена файлов — классы подключает автозагрузчик Bitrix.

| Группа | Типы блоков |
|--------|-------------|
| Base | TextBlock, Component |
| Photo | Image |
| Media | Video |
| Banners | Banner |
| Advantages | Advantages |

Код типа (свойство `PROPERTY_TYPE`) — FQN класса или короткий код; разрешение — `Awz\Editor\Items\Registry::resolveClass()`.

## 2. Системный инфоблок

Код инфоблока `awz_editor_blocks`, тип `awz_editor`, ID в опции модуля `IBLOCK_ID`. Блок — элемент инфоблока, группа блоков — секция. Порядок блока на странице задается свойством-конструктором целевого инфоблока (JSON-список id, порядок сохранения — `awz:editor.Api.itemsSave`).

| Свойство | Тип | Назначение |
|----------|-----|-----------|
| TYPE | S | Код класса блока (встроенный или зарегистрированный событием `onBlockTypesCollect`) |
| PARAMS | S, USER_TYPE `awz_editor_json` | JSON параметров экземпляра блока (ключи задает `getSettingsConfig()`); сохранение — `awz:editor.Api.itemSave` |
| ACCESS | S, USER_TYPE `awz_editor_json` | JSON индивидуальных прав по ролям; правила `itemview` / `itemedit` |

## 3. Компоненты

| Компонент | Назначение |
|-----------|-----------|
| awz:editor.page | Страница из блоков системного инфоблока; для редакторов — встроенный конструктор. Параметры: ELEMENT_ID, EDIT (Y/N/JS), STYLE_MODE (awz/bs), USE_BOOTSTRAP |
| awz:editor.landingblock | Вывод одного блока по id: общая обертка `awz-editor-block`, фоны и классы, контент с проверкой прав |
| awz:editor.config.permissions | Управление правами доступа (`Контент` -> `AWZ: Редактор` -> `Права доступа`) |

Система классов блоков: по умолчанию `awz-edt-*` (не зависят от Bootstrap), при `STYLE_MODE=bs` — классы Bootstrap 5; в админке всегда `awz-edt-*`.

## 4. Пользовательское поле и вывод в шаблонах

Свойство любого инфоблока типа «Строка» с пользовательским типом **«AWZ: Редактор (блоки)»** (`awz_editor_json`) становится страницей-конструктором: в форме элемента — таб-конструктор, значение — JSON-список id блоков в порядке вывода, например `[10, 11, 12]`.

Вывод в своих шаблонах:

```php
use Awz\Editor\Render;

echo Render::item(15);            // один блок по id
echo Render::ids([10, 11, 12]);   // список блоков в заданном порядке
echo Render::section($sectionId); // все блоки раздела системного инфоблока
```

Права применяются автоматически (`canView` проверяется на каждом блоке). Свойство-конструктор выводится стандартно через `$arResult["DISPLAY_PROPERTIES"]` — рендер блоков происходит автоматически (пользовательский тип свойства отрисовывает каждый блок с проверкой прав).

## 5. Контроллер API

Все запросы конструктора — контроллер **awz:editor.Api.editor** (`lib/controller/api/editor.php`), собирающий действия трейтов `Sections`, `Items`, `EditPage`, `Docs`, `Stylesets`, `Quickvariants`, `Versions`:

| Группа действий | Действия |
|----------------|----------|
| Sections / страницы | `sectionList`, `sectionAdd`, `sectionRename`, `sectionDelete`, `pageAdd` (элемент инфоблока TYPE=page, начальный снимок версии) |
| Items / блок | `itemTypes`, `itemAdd`, `itemCreate`, `itemLoad`, `itemRender`, `itemSave`, `itemDelete`, `itemMove` |
| Права | `rightsSave`, `rightsGet` (индивидуальные права блока), `pageRightsGet`, `pageRightsSave` (права страницы-конструктора) |
| Versions | `versionsGet`, `versionRestore`, `versionDelete` |
| Stylesets | `styleSetList`, `styleSetSave`, `styleSetDelete` |
| Прочее | `docsGet`, `editPage`, действия quickvariants |

## 6. Свой блок: событие onBlockTypesCollect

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
* поля `TYPE => SB` подключают виджеты стилей: брейкпоинты, отступы, границы, выравнивание — как у встроенных блоков;
* общая обертка блока (маржа/паддинги/радиусы/границы/фон/выравнивание) применяется компонентом `awz:editor.landingblock` — своя верстка нужна только внутри `getViewHtml()`.

### 4. Права на свой блок

Права задаются как у встроенных блоков: индивидуальные права блока (`PROPERTY_ACCESS`, JSON по ролям) проверяются правилами `itemview` / `itemedit`; права модуля — «Просмотр всех блоков», «Редактирование всех блоков», «Удаление всех блоков», «Откат версий блоков и страниц» (адресаты: роли, группы пользователей, пользователи).

<!-- dev-end -->
