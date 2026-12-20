# Системный инфоблок AWZ: Редактор

Код инфоблока: `awz_editor_blocks`, тип: `awz_editor`. ID хранится в опции модуля `IBLOCK_ID`.

Каждый **блок конструктора** — элемент этого инфоблока. Каждая **группа блоков** (section в палитре) — секция инфоблока (`lib/editor/section`).

## Поля и свойства элемента (блока)

| Поле | Код | Тип | Назначение |
|---|---|---|---|
| Название | `NAME` | — | Название экземпляра блока; показывается в конструкторе и в заголовке всплывашки редактирования |
| Символьный код | `CODE` | — | Резерв: произвольная идентификация блока в шаблонах |
| Сортировка | `SORT` | — | Порядок блока внутри группы в палитре (на странице порядок задается свойством-конструктором целевого ИБ) |
| Активность | `ACTIVE` | — | Выключенный блок не рендерится |
| Секция | `IBLOCK_SECTION_ID` | — | Группа блоков в палитре конструктора |
| Тип блока | `PROPERTY_TYPE` | S (строка) | Код класса блока в `lib/editor/section/item/types/` или зарегистрированного через событие `onBlockTypesCollect`. Определяет, какой класс рендерит блок и какая конфигурация настроек подключается во всплывашке |
| Параметры блока | `PROPERTY_PARAMS` | S, USER_TYPE `awz_editor_json` | JSON настроек экземпляра блока. Ключи задает `getSettingsConfig()` класса типа блока. Редактируются во всплывашке блока, сохранение — только через контроллер `awz:editor.Api.itemSave` |
| Права доступа | `PROPERTY_ACCESS` | S, USER_TYPE `awz_editor_json` | JSON индивидуальных прав по ролям: `{"<NAME роли>":{"view":"Y","edit":"Y"}}`. Проверяется правилами `lib/access/custom/rules/itemview.php` / `itemedit.php`. Редактирование — `awz:editor.Api.rightsSave` (доступно только с правом редактирования прав модуля) |

## Секции (группы блоков)

| Поле | Назначение |
|---|---|
| `NAME` | Название группы в палитре |
| `SORT` | Порядок группы в палитре |

Управление группами: админ-страница `Блоки` (`/bitrix/admin/awz_editor_blocks.php`) или контроллер `awz:editor.Api.sectionAdd/sectionRename/sectionDelete`.

## Целевой инфоблок (страница)

Свойство с USER_TYPE `awz_editor_json` в любом инфоблоке = конструктор страницы. Значение свойства — JSON-список ID элементов-блоков в порядке вывода:
`[12,15,18]`. Порядок сохраняется контроллером `awz:editor.Api.itemsSave`.

## Расширение списка блоков (D7-событие)

Событие `\Awz\Editor\Events::EVENT_BLOCK_TYPES` (`awz.editor`, `onBlockTypesCollect`). Обработчик может:

1. Добавить свой тип блока — класс с наследованием `\Awz\Editor\Section\Item\Item` (методы `getTitle()`, `getSettingsConfig()`, `getViewHtml()`, `renderEdit()` и т.д.);
2. Создать свои свойства системного инфоблока (автоматически, идемпотентно по CODE) или использовать уже существующие — данные свойства читайте в своем классе блока напрямую из элемента ИБ.

Пример регистрации в другом модуле:

```php
\Bitrix\Main\EventManager::getInstance()->registerEventHandlerCompatible(
    'awz.editor', 'onBlockTypesCollect',
    'vendor.myblock', '\Vendor\Myblock\Events', 'onBlockTypesCollect'
);

// \Vendor\Myblock\Events
public static function onBlockTypesCollect(\Bitrix\Main\Event $event)
{
    return new \Bitrix\Main\EventResult(
        \Bitrix\Main\EventResult::SUCCESS,
        [
            'types' => [
                'slider' => '\Vendor\Myblock\Block\Slider',
            ],
            'properties' => [
                ['CODE' => 'SLIDER_IBLOCK', 'NAME' => 'Инфоблок слайдера', 'PROPERTY_TYPE' => 'N'],
            ],
        ]
    );
}
```

После регистрации тип `slider` появится в палитре групп, а свойство `SLIDER_IBLOCK` — в системном инфоблоке.

## Контроллеры (все операции — только через них)

| Action | Назначение |
|---|---|
| `sectionList` | Список групп и блоков |
| `sectionAdd` / `sectionRename` / `sectionDelete` | Группы |
| `itemTypes` | Палитра типов блоков (включая зарегистрированные событием) |
| `itemAdd` | Создание блока (элемента ИБ) |
| `itemLoad` | Данные блока для всплывашки (editHtml + rightsHtml) |
| `itemSave` | Сохранение параметров/имени блока |
| `rightsSave` | Сохранение прав по ролям (JSON в ACCESS) |
| `itemDelete` | Удаление блока |
| `itemMove` | Сдвиг блока вверх/вниз |
| `itemsSave` | Сохранение порядка блоков страницы в свойстве-конструкторе |

Endpoint: `/bitrix/services/main/ajax.php?action=awz:editor.Api.<action>` (CSRF-фильтр, кроме read-методов).
