<?php
namespace Awz\Editor\Controller\Api;

use Awz\Editor\ItemBase as Item;
use Awz\Editor\QuickVariantAgent;
use Awz\Editor\QuickVariantTable;
use Bitrix\Main\Type\DateTime;

/**
 * Быстрые варианты полей блоков: список/добавление своих/удаление.
 * Авто-варианты (TYPE=auto) рассчитывает агент QuickVariantAgent (макс 20 на поле).
 */
trait Quickvariants
{
    public static function getQuickvariantsActions(): array
    {
        return [
            'quickVariantList' => ['prefilters' => []],
            'quickVariantSave' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'quickVariantDelete' => ['prefilters' => [new \Bitrix\Main\Engine\ActionFilter\Csrf()]],
            'quickVariantRecalc' => ['prefilters' => []],
        ];
    }

    protected function quickVariantFieldNorm(string $field): string
    {
        $field = trim($field);
        return preg_match('/^[A-Z][A-Z0-9_]*$/', $field) ? $field : '';
    }

    /**
     * Контекст поля: тип блока (+ блок для проверки прав).
     * @return array{0: string, 1: ?Item}
     */
    protected function quickVariantContext(int $id, string $blockType): array
    {
        if ($id > 0) {
            $item = Item::load($id);
            if ($item) {
                return [$item::getTypeCode(), $item];
            }
            return ['', null];
        }
        $blockType = trim($blockType);
        if ($blockType !== '' && preg_match('/^[a-z0-9_]+$/i', $blockType)
            && \Awz\Editor\Access\AccessController::isEditSettings()) {
            return [$blockType, null];
        }
        return ['', null];
    }

    /** Список быстрых вариантов поля блока: [{id, value, type}] (manual первыми, затем auto) */
    public function quickVariantListAction(int $id = 0, string $blockType = '', string $field = ''): ?array
    {
        $field = $this->quickVariantFieldNorm($field);
        [$type, $item] = $this->quickVariantContext($id, $blockType);
        if ($field === '' || $type === '') {
            $this->errorCollection[] = new \Bitrix\Main\Error('Bad params');
            return null;
        }
        if ($item && !$item->canEdit()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        $variants = [];
        $seen = [];
        try {
            if (QuickVariantTable::ensureTable()) {
                $res = QuickVariantTable::getList([
                'select' => ['ID', 'VALUE', 'TYPE', 'SORT'],
                // варианты сквозные: ключ - только код параметра (FIELD_CODE)
                'filter' => ['=FIELD_CODE' => $field],
                'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
            ]);
            while ($row = $res->fetch()) {
                $val = (string)$row['VALUE'];
                $rowType = (string)$row['TYPE'];
                if (isset($seen[$val])) {
                    // дубли из старых записей по типам блоков: manual важнее auto
                    if ($rowType === QuickVariantTable::TYPE_MANUAL) {
                        $variants[$seen[$val]]['type'] = QuickVariantTable::TYPE_MANUAL;
                    }
                    continue;
                }
                $seen[$val] = count($variants);
                $variants[] = [
                    'id' => (int)$row['ID'],
                    'value' => $val,
                    'type' => $rowType,
                ];
            }
            }
        } catch (\Throwable $e) {
            \Awz\Editor\Logger::error('quickVariantList: ошибка чтения', ['error' => $e->getMessage()]);
        }
        return ['blockType' => $type, 'field' => $field, 'variants' => $variants];
    }

    /** Добавление своего варианта (TYPE=manual); существующий auto-вариант с тем же значением становится manual */
    public function quickVariantSaveAction(int $id = 0, string $blockType = '', string $field = '', string $value = ''): ?array
    {
        $field = $this->quickVariantFieldNorm($field);
        $value = trim($value);
        if ($value === '' || mb_strlen($value) > 1000) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Bad value');
            return null;
        }
        [$type, $item] = $this->quickVariantContext($id, $blockType);
        if ($field === '' || $type === '') {
            $this->errorCollection[] = new \Bitrix\Main\Error('Bad params');
            return null;
        }
        if ($item && !$item->canEdit()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        try {
            if (!QuickVariantTable::ensureTable()) {
                $this->errorCollection[] = new \Bitrix\Main\Error('Table error');
                return null;
            }
            $existingId = 0;
            $res = QuickVariantTable::getList([
                'select' => ['ID', 'TYPE'],
                'filter' => ['=FIELD_CODE' => $field, '=VALUE' => $value],
                'limit' => 1,
            ]);
            if ($row = $res->fetch()) {
                $existingId = (int)$row['ID'];
            }
            if ($existingId > 0) {
                QuickVariantTable::update($existingId, [
                    'BLOCK_TYPE' => '',
                    'TYPE' => QuickVariantTable::TYPE_MANUAL,
                    'SORT' => 100,
                ]);
                return ['id' => $existingId, 'value' => $value, 'type' => QuickVariantTable::TYPE_MANUAL];
            }
            $add = QuickVariantTable::add([
                'BLOCK_TYPE' => '',
                'FIELD_CODE' => $field,
                'TYPE' => QuickVariantTable::TYPE_MANUAL,
                'VALUE' => $value,
                'SORT' => 100,
                'DATE_CREATE' => new DateTime(),
            ]);
            if (!$add->isSuccess()) {
                $this->errorCollection[] = new \Bitrix\Main\Error(implode('; ', $add->getErrorMessages()));
                return null;
            }
            return ['id' => (int)$add->getId(), 'value' => $value, 'type' => QuickVariantTable::TYPE_MANUAL];
        } catch (\Throwable $e) {
            \Awz\Editor\Logger::error('quickVariantSave: ошибка записи', ['error' => $e->getMessage()]);
            $this->errorCollection[] = new \Bitrix\Main\Error('Save error');
            return null;
        }
    }

    /** Удаление варианта по id (свой или auto) */
    public function quickVariantDeleteAction(int $id = 0): ?array
    {
        if ($id <= 0) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Empty id');
            return null;
        }
        if (!\Awz\Editor\Access\AccessController::isEditSettings()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        try {
            if (!QuickVariantTable::ensureTable()) {
                $this->errorCollection[] = new \Bitrix\Main\Error('Table error');
                return null;
            }
            $res = QuickVariantTable::delete($id);
            if (!$res->isSuccess()) {
                $this->errorCollection[] = new \Bitrix\Main\Error(implode('; ', $res->getErrorMessages()));
                return null;
            }
        } catch (\Throwable $e) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Delete error');
            return null;
        }
        return ['deleted' => true, 'id' => $id];
    }

    /** Ручной запуск одного шага расчёта вариантов (агент ограничен 20 сек за шаг) */
    public function quickVariantRecalcAction(): ?array
    {
        if (!\Awz\Editor\Access\AccessController::isEditSettings()) {
            $this->errorCollection[] = new \Bitrix\Main\Error('Access denied');
            return null;
        }
        $next = QuickVariantAgent::run();
        return ['finished' => $next === '' ? 'Y' : 'N'];
    }
}
