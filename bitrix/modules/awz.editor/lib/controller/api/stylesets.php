<?php
namespace Awz\Editor\Controller\Api;

use Bitrix\Main\Application;
use Bitrix\Main\Type\DateTime;

/**
 * Наборы стилей: сохранённые значения панели «Стили» (JSON {SUFFIX: value}),
 * привязываются к полям/блокам через параметр <BASE>_STYLE_SET и применяются
 * на рендере для всех блоков (правка набора меняет все связанные поля).
 */
trait Stylesets
{
    protected static function styleSetsTable(): string
    {
        return 'awz_editor_style_set';
    }

    public static function getStylesetsActions(): array
    {
        return [
            'styleSetList' => ['prefilters' => []],
            'styleSetSave' => ['prefilters' => []],
            'styleSetDelete' => ['prefilters' => []],
        ];
    }

    protected function styleSetsDecode(?string $raw): array
    {
        if ((string)$raw === '') return [];
        try {
            $d = \Bitrix\Main\Web\Json::decode((string)$raw);
            return is_array($d) ? $d : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** Список наборов: [{id, name, data}] */
    public function styleSetListAction(): array
    {
        $connection = Application::getConnection();
        $rs = $connection->query('SELECT ID, NAME, DATA FROM '.static::styleSetsTable().' ORDER BY NAME, ID');
        $list = [];
        while ($row = $rs->fetch()) {
            $list[] = [
                'id' => (int)$row['ID'],
                'name' => (string)$row['NAME'],
                'data' => $this->styleSetsDecode((string)$row['DATA']),
            ];
        }
        return ['sets' => $list];
    }

    /** Создание/обновление набора (id=0 - новый). Возвращает id. */
    public function styleSetSaveAction(int $id = 0, string $name = '', string $data = ''): array
    {
        $name = trim($name);
        if ($name === '') {
            throw new \Bitrix\Main\ArgumentException('NAME required');
        }
        $values = $this->styleSetsDecode($data);
        if (!$values) {
            throw new \Bitrix\Main\ArgumentException('DATA must be a non-empty object');
        }
        $connection = Application::getConnection();
        $dataJson = \Bitrix\Main\Web\Json::encode($values);
        if ($id > 0) {
            $connection->queryExecute(
                'UPDATE '.static::styleSetsTable().' SET NAME=\''.($connection->getSqlHelper()->forSql($name)).'\', DATA=\''.$connection->getSqlHelper()->forSql($dataJson).'\', TIMESTAMP_X='.$connection->getSqlHelper()->getCurrentDateTimeFunction().' WHERE ID='.(int)$id
            );
        } else {
            $connection->queryExecute(
                'INSERT INTO '.static::styleSetsTable().' (NAME, DATA, TIMESTAMP_X) VALUES (\''.($connection->getSqlHelper()->forSql($name)).'\', \''.$connection->getSqlHelper()->forSql($dataJson).'\', '.$connection->getSqlHelper()->getCurrentDateTimeFunction().')'
            );
            $rs = $connection->query('SELECT LAST_INSERT_ID() AS ID');
            if ($row = $rs->fetch()) $id = (int)$row['ID'];
        }
        return ['id' => $id];
    }

    /** Удаление набора (id) */
    public function styleSetDeleteAction(int $id = 0): array
    {
        if ($id <= 0) {
            throw new \Bitrix\Main\ArgumentException('ID required');
        }
        Application::getConnection()->queryExecute('DELETE FROM '.static::styleSetsTable().' WHERE ID='.(int)$id);
        return ['deleted' => true];
    }
}
