<?php
namespace Awz\Editor;

use Bitrix\Main\Config\Option;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\Web\Json;

/**
 * Агент расчёта быстрых вариантов: собирает самые частые значения полей
 * по всем блокам каждого типа и пишет в awz_editor_quick_variant (TYPE=auto).
 * Один шаг агента ограничен 20 секундами (QUICK_VARIANTS_STEP_SECONDS);
 * состояние курсора/счётчиков хранится в опции модуля, при следующем запуске
 * расчёт продолжается. Старые auto-варианты удаляются, на поле - максимум 20.
 * Ручные варианты (TYPE=manual) не затрагиваются.
 */
class QuickVariantAgent
{
    public const STATE_OPTION = 'QUICK_VARIANTS_AGENT_STATE';
    public const STEP_OPTION = 'QUICK_VARIANTS_STEP_SECONDS';
    public const AGENT_FUNC = '\\Awz\\Editor\\QuickVariantAgent::run();';

    public const STEP_SECONDS = 20;
    public const BATCH_SIZE = 200;
    public const MAX_VALUE_LEN = 300;
    public const MAX_CANDIDATES = 40;

    public static function run(): string
    {
        $start = microtime(true);
        $stepLimit = (float)Option::get('awz.editor', self::STEP_OPTION, (string)self::STEP_SECONDS);
        if ($stepLimit <= 0) {
            $stepLimit = (float)self::STEP_SECONDS;
        }
        $iblockId = (int)Iblock::getIblockId();
        if ($iblockId <= 0 || !QuickVariantTable::ensureTable()) {
            self::clearState();
            return '';
        }

        $state = self::loadState();
        $cursor = (int)($state['cursor'] ?? 0);
        $counts = is_array($state['counts'] ?? null) ? $state['counts'] : [];
        $timedOut = false;

        try {
            $res = \CIBlockElement::GetList(
                ['ID' => 'ASC'],
                ['IBLOCK_ID' => $iblockId, 'ID' => '>'.$cursor, 'CHECK_PERMISSIONS' => 'N'],
                false,
                ['nTopCount' => self::BATCH_SIZE],
                ['ID', 'IBLOCK_ID', 'PROPERTIES']
            );
            while ($row = $res->Fetch()) {
                $cursor = (int)$row['ID'];
                $props = is_array($row['PROPERTIES'] ?? null) ? $row['PROPERTIES'] : [];
                $type = trim((string)($props['TYPE']['VALUE'] ?? ''));
                if ($type === '' || $type === 'page') {
                    continue;
                }
                $params = self::decodeParams($props['PARAMS']['~VALUE'] ?? ($props['PARAMS']['VALUE'] ?? ''));
                foreach ($params as $code => $value) {
                    if (!is_string($code) || !preg_match('/^[A-Z][A-Z0-9_]*$/', $code)) {
                        continue;
                    }
                    if (!is_scalar($value) && $value !== null) {
                        continue;
                    }
                    $v = trim((string)$value);
                    if ($v === '' || mb_strlen($v) > self::MAX_VALUE_LEN) {
                        continue;
                    }
                    if (strpos($v, "\n") !== false || strpos($v, "\r") !== false) {
                        continue;
                    }
                    if ($v[0] === '{' || $v[0] === '[') {
                        continue;
                    }
                    // варианты сквозные: группируем только по коду параметра (FIELD_CODE)
                    $key = $code;
                    if (!isset($counts[$key]) || !is_array($counts[$key])) {
                        $counts[$key] = [];
                    }
                    if (!isset($counts[$key][$v])) {
                        $counts[$key][$v] = 0;
                    }
                    $counts[$key][$v]++;
                    if (count($counts[$key]) > self::MAX_CANDIDATES * 2) {
                        arsort($counts[$key]);
                        $counts[$key] = array_slice($counts[$key], 0, self::MAX_CANDIDATES, true);
                    }
                }
                if ((microtime(true) - $start) >= $stepLimit) {
                    $timedOut = true;
                    break;
                }
            }
        } catch (\Throwable $e) {
            Logger::error('QuickVariantAgent: ошибка чтения блоков', [
                'error' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);
            self::clearState();
            return '';
        }

        $hasMore = false;
        if (!$timedOut) {
            try {
                $next = \CIBlockElement::GetList(
                    ['ID' => 'ASC'],
                    ['IBLOCK_ID' => $iblockId, 'ID' => '>'.$cursor, 'CHECK_PERMISSIONS' => 'N'],
                    false,
                    ['nTopCount' => 1],
                    ['ID']
                )->Fetch();
                $hasMore = !empty($next);
            } catch (\Throwable $e) {
                $hasMore = false;
            }
        }

        if ($timedOut || $hasMore) {
            self::saveState([
                'cursor' => $cursor,
                'counts' => $counts,
                'started' => (int)($state['started'] ?? time()),
                'updated' => time(),
            ]);
            return self::AGENT_FUNC;
        }

        self::apply($counts);
        self::clearState();
        return '';
    }

    protected static function decodeParams($raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        try {
            $decoded = Json::decode($raw);
            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Перезапись auto-вариантов: все старые удаляются, на каждый параметр
     * (FIELD_CODE, общий для всех типов блоков) пишется не более 20 самых частых значений.
     */
    protected static function apply(array $counts): void
    {
        try {
            QuickVariantTable::getEntity();
            $autoRows = QuickVariantTable::getList([
                'select' => ['ID'],
                'filter' => ['TYPE' => QuickVariantTable::TYPE_AUTO],
            ]);
            $ids = [];
            while ($row = $autoRows->fetch()) {
                $ids[] = (int)$row['ID'];
            }
            foreach ($ids as $autoId) {
                QuickVariantTable::delete($autoId);
            }
        } catch (\Throwable $e) {
            Logger::error('QuickVariantAgent: ошибка очистки auto-вариантов', ['error' => $e->getMessage()]);
            return;
        }

        $manualValues = [];
        try {
            $manualRows = QuickVariantTable::getList([
                'select' => ['ID', 'BLOCK_TYPE', 'FIELD_CODE', 'VALUE'],
                'filter' => ['TYPE' => QuickVariantTable::TYPE_MANUAL],
            ]);
            while ($row = $manualRows->fetch()) {
                $key = (string)$row['FIELD_CODE'];
                $manualValues[$key][(string)$row['VALUE']] = true;
            }
        } catch (\Throwable $e) {}

        foreach ($counts as $key => $values) {
            if (!is_array($values) || !$values) continue;
            $field = trim((string)$key);
            // легаси-состояние агента хранило ключ "тип\0код"
            if (strpos($field, "\0") !== false) {
                $parts = explode("\0", $field);
                $field = trim((string)end($parts));
            }
            if ($field === '') continue;
            arsort($values);
            $sort = 500;
            $added = 0;
            foreach ($values as $value => $cnt) {
                if ($added >= QuickVariantTable::MAX_AUTO_PER_FIELD) break;
                if (!empty($manualValues[$field][(string)$value])) continue;
                try {
                    QuickVariantTable::add([
                        'BLOCK_TYPE' => '',
                        'FIELD_CODE' => $field,
                        'TYPE' => QuickVariantTable::TYPE_AUTO,
                        'VALUE' => (string)$value,
                        'SORT' => $sort,
                        'DATE_CREATE' => new DateTime(),
                    ]);
                    $added++;
                    $sort += 10;
                } catch (\Throwable $e) {
                    Logger::error('QuickVariantAgent: ошибка записи варианта', [
                        'field' => $field,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }
    }

    protected static function stateFile(): string
    {
        $root = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
        if ($root === '') {
            $root = rtrim((string)realpath(__DIR__.'/../../../../'), '/\\');
        }
        $dir = $root.'/upload/awz.editor';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir.'/quick_variants_agent.json';
    }

    protected static function loadState(): array
    {
        $file = self::stateFile();
        if (!is_file($file)) return [];
        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') return [];
        $decoded = @json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    protected static function saveState(array $state): void
    {
        $file = self::stateFile();
        $raw = Json::encode($state);
        @file_put_contents($file, $raw, LOCK_EX);
    }

    protected static function clearState(): void
    {
        $file = self::stateFile();
        if (is_file($file)) {
            @unlink($file);
        }
    }
}
