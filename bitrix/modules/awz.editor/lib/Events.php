<?php
namespace Awz\Editor;

/**
 * События модуля awz.editor
 */
class Events
{
    /**
     * Расширение списка блоков (D7).
     * Обработчик возвращает EventResult::SUCCESS с параметрами:
     * [
     *   'types' => ['<code>' => '\Vendor\Module\Block\Class', ...],
     *   'properties' => [['CODE'=>'','NAME'=>'','PROPERTY_TYPE'=>'S'], ...]
     * ]
     * Свойства будут автоматически созданы в системном инфоблоке (если их нет).
     */
    public const EVENT_BLOCK_TYPES = 'onBlockTypesCollect';
}
