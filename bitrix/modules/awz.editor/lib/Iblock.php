<?php
namespace Awz\Editor;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;

class Iblock
{
    public const IBLOCK_CODE = 'awz_editor_blocks';
    public const IBLOCK_TYPE = 'awz_editor';

    public static function getIblockId(): int
    {
        $id = (int)Option::get('awz.editor', 'IBLOCK_ID');
        if (!$id && Loader::includeModule('iblock')) {
            $res = \CIBlock::GetList([], ['CODE' => self::IBLOCK_CODE, 'CHECK_PERMISSIONS' => 'N']);
            if ($row = $res->Fetch()) {
                $id = (int)$row['ID'];
            }
        }
        return $id;
    }

    public static function getTypes(bool $withEvent = true): array
    {
        $result = \Awz\Editor\Items\Registry::getTypes();
        if ($withEvent) {
            // расширение списка блоков сторонними модулями (D7-событие)
            $event = new \Bitrix\Main\Event('awz.editor', Events::EVENT_BLOCK_TYPES, [
                'types' => $result,
            ]);
            $event->send();
            foreach ($event->getResults() as $eventResult) {
                if ($eventResult->getType() !== \Bitrix\Main\EventResult::SUCCESS) continue;
                $params = $eventResult->getParameters();
                if (!is_array($params['types'] ?? null)) continue;
                foreach ($params['types'] as $code => $class) {
                    $code = mb_strtolower((string)$code);
                    if (!$code || !class_exists($class)) continue;
                    $result[$code] = $class;
                }
                // обработчик может объявить свои свойства системного ИБ
                if (!empty($params['properties']) && is_array($params['properties'])) {
                    self::ensureProperties($params['properties']);
                }
            }
        }
        return $result;
    }

    /**
     * Идемпотентное создание свойств системного инфоблока по коду
     * @param array $props [['CODE'=>'','NAME'=>'','PROPERTY_TYPE'=>'S','MULTIPLE'=>'N',...], ...]
     */
    public static function ensureProperties(array $props): void
    {
        if (!\Bitrix\Main\Loader::includeModule('iblock')) return;
        $iblockId = self::getIblockId();
        if (!$iblockId) return;

        $existing = [];
        $res = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId]);
        while ($row = $res->Fetch()) {
            $existing[$row['CODE']] = (int)$row['ID'];
        }
        foreach ($props as $prop) {
            $code = (string)($prop['CODE'] ?? '');
            if (!$code || isset($existing[$code])) continue;
            (new \CIBlockProperty())->Add(array_merge([
                'IBLOCK_ID' => $iblockId,
                'ACTIVE' => 'Y',
                'MULTIPLE' => 'N',
                'IS_REQUIRED' => 'N',
                'SORT' => 1000,
            ], $prop));
        }
    }
}
