<?php
namespace Awz\Editor;

use Bitrix\Main\Event;
use Bitrix\Main\EventResult;
use Bitrix\Main\Loader;

/**
 * MCP-инструменты для awz.bxorm (конструктор блоков в MCP-сессиях ИИ).
 * Регистрация обработчиков - в install/index.php (InstallEvents/UnInstallEvents):
 *   EventManager::registerEventHandlerCompatible('awz.bxorm', 'onBuildMcpTools', 'awz.editor', ...);
 * Обработчики вызываются только если модуль awz.bxorm установлен (сам от него зависит).
 *
 * Инструменты:
 *  - editor_api  — вызов любого экшена контроллера awz:editor.api.editor.<action>
 *                  (аргументы: action + именованные параметры экшена);
 *  - editor_docs — документация по блокам и API (экшен docsGet).
 *
 * ⚠️ Документацию по блокам нужно ОБНОВЛЯТЬ: при добавлении новых типов блоков /
 * экшенов править тексты и список экшенов в trait Controller\Api\Docs
 * и описания параметров ниже.
 */
class McpTools
{
    /** Прокси-вызов экшена контроллера \Awz\Editor\Controller\Api\Editor */
    protected static function callAction(string $action, array $args): array
    {
        $result = ['content' => [], 'isError' => false];
        try {
            if (!Loader::includeModule('awz.editor')) {
                $result['content'] = [['type' => 'text', 'text' => 'Module awz.editor is not installed']];
                $result['isError'] = true;
                return $result;
            }
            $action = preg_replace('/[^0-9a-zA-Z]/', '', (string)$action);
            if ($action === '') {
                $result['content'] = [['type' => 'text', 'text' => 'Empty action. Use action=docsGet for the action list']];
                $result['isError'] = true;
                return $result;
            }
            $method = $action.'Action';
            if (!method_exists(Controller\Api\Editor::class, $method)) {
                $result['content'] = [['type' => 'text', 'text' => 'Unknown action "'.$action.'". Available: sectionList, sectionAdd, sectionRename, sectionDelete, pageAdd, itemTypes, itemCreate, itemAdd, itemLoad, itemRender, itemSave, itemDelete, itemMove, itemsSave, rightsSave, rightsGet, pageRightsGet, pageRightsSave, quickVariantList, quickVariantSave, quickVariantDelete, quickVariantRecalc, docsGet, versionsGet, versionRestore, versionDelete']];
                $result['isError'] = true;
                return $result;
            }
            $controller = new Controller\Api\Editor();
            $ref = new \ReflectionMethod($controller, $method);
            $callArgs = [];
            foreach ($ref->getParameters() as $param) {
                $name = $param->getName();
                if (array_key_exists($name, $args)) {
                    $callArgs[] = self::castArg($param, $args[$name]);
                } elseif ($param->isDefaultValueAvailable()) {
                    $callArgs[] = $param->getDefaultValue();
                } else {
                    $result['content'] = [['type' => 'text', 'text' => 'Missing required argument "'.$name.'"']];
                    $result['isError'] = true;
                    return $result;
                }
            }
            $data = $ref->invokeArgs($controller, $callArgs);
            $errors = $controller->getErrors();
            $payload = ['data' => $data];
            if ($errors) {
                $payload['errors'] = array_map(static function ($e) { return $e->getMessage(); }, $errors);
                $result['isError'] = ($data === null);
            }
            $result['content'] = [['type' => 'text', 'text' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]];
            return $result;
        } catch (\Throwable $e) {
            $result['content'] = [['type' => 'text', 'text' => 'Error: '.$e->getMessage()]];
            $result['isError'] = true;
            return $result;
        }
    }

    /**
     * Приведение аргумента к типу экшена: MCP-передача даёт строки/JSON,
     * а экшены ждут массивы (params/access/items/list) и числа.
     */
    protected static function castArg(\ReflectionParameter $param, $value)
    {
        $type = $param->getType();
        $typeName = ($type instanceof \ReflectionNamedType) ? $type->getName() : '';
        if ($typeName === 'array' && !is_array($value)) {
            if (is_string($value)) {
                try {
                    $decoded = \Bitrix\Main\Web\Json::decode($value);
                    if (is_array($decoded)) return $decoded;
                } catch (\Throwable $e) {
                }
                // легаси-формат: "1,2,3"
                $list = array_filter(array_map('intval', explode(',', $value)), static function ($v) { return $v > 0; });
                if (count($list)) return $list;
            }
            return [];
        }
        if ($typeName === 'int' && is_string($value) && $value !== '' && is_numeric($value)) {
            return (int)$value;
        }
        if ($typeName === 'bool' && is_string($value)) {
            return in_array(strtolower($value), ['y', 'yes', 'true', '1'], true);
        }
        return $value;
    }

    /** awz.bxorm::onBuildMcpTools — объявление инструментов editor_api / editor_docs */
    public static function onBuildMcpTools(): void
    {
        // D7-стиль: параметры лежат в \Bitrix\Main\Event (последний аргумент при любом стиле вызова)
        $args = func_get_args();
        $event = null;
        foreach ($args as $arg) {
            if ($arg instanceof \Bitrix\Main\Event) {
                $event = $arg;
                break;
            }
        }
        try {
            if (!class_exists('\awz\bxorm\api\controller\mcp\DTO\Tool\ToolListItem')) return;
            $event->addResult(new EventResult(EventResult::SUCCESS, [
                'tools' => [
                    new \awz\bxorm\api\controller\mcp\DTO\Tool\ToolListItem(
                        name: 'editor_api',
                        description: 'Конструктор блоков awz.editor: вызов экшена контроллера awz:editor.api.editor.<action>. action — один из: sectionList, sectionAdd (name), sectionRename (id,name), sectionDelete (id), pageAdd (name,params), itemTypes, itemCreate (sectionId,type), itemAdd (parentId,itemId,copy), itemLoad (id), itemRender (id), itemSave (id,params,name,section), itemDelete (id,pageId), itemMove (id,direction,list), itemsSave (iblockId,elementId,propertyId,items), rightsSave (id,access), pageRightsGet (id), pageRightsSave (id,access), quickVariantList (id или blockType,field), quickVariantSave (id или blockType,field,value), quickVariantDelete (id), quickVariantRecalc, docsGet (документация по блокам), versionsGet (id — список версий блока/страницы), versionRestore (versionId — откат), versionDelete (versionId). Дополнительные аргументы — именованные параметры экшена.',
                        inputSchema: new \awz\bxorm\api\controller\mcp\DTO\Tool\InputSchema(
                            type: 'object',
                            properties: [
                                'action' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'Код экшена без суффикса Action (напр. itemLoad, docsGet)'
                                ),
                                'id' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'id блока/группы/страницы (itemLoad/itemRender/itemSave/itemDelete/section*)'
                                ),
                                'parentId' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'id элемента-страницы (itemAdd)'
                                ),
                                'type' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'Код типа блока из itemTypes (itemCreate/itemAdd)'
                                ),
                                'params' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'JSON-настройки блока (itemSave) или JSON-список (pageAdd)'
                                ),
                                'name' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'Название (sectionAdd/sectionRename/itemSave/pageAdd)'
                                ),
                                'items' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'JSON-список id блоков в нужном порядке (itemsSave)'
                                ),
                                'iblockId' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'id инфоблока-приемника (itemsSave)'
                                ),
                                'elementId' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'id элемента-страницы (itemsSave)'
                                ),
                                'propertyId' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'id свойства-конструктора (itemsSave)'
                                ),
                                'direction' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'up|down (itemMove)'
                                ),
                                'list' => new \awz\bxorm\api\controller\mcp\DTO\Tool\PropertySchema(
                                    type: 'string', description: 'JSON-список id блоков страницы (itemMove)'
                                ),
                            ],
                            required: ['action'],
                        )
                    ),
                    new \awz\bxorm\api\controller\mcp\DTO\Tool\ToolListItem(
                        name: 'editor_docs',
                        description: 'Документация конструктора блоков awz.editor: тексты, эндпоинты, список экшенов API, все типы блоков со схемами настроек. ⚠️ Документацию по блокам нужно обновлять при добавлении новых типов/экшенов (trait Docs).',
                        inputSchema: new \awz\bxorm\api\controller\mcp\DTO\Tool\InputSchema(
                            type: 'object',
                            properties: [],
                            required: [],
                        )
                    ),
                ]
            ]));
        } catch (\Throwable $e) {
            // нет DTO (старый awz.bxorm) — инструменты не объявляем
        }
    }

    /** awz.bxorm::onMcpToolCall — обработка editor_api / editor_docs */
    public static function onMcpToolCall(): void
    {
        // менеджер событий может вызвать обработчик в старом стиле (без Event) — берем параметры из последнего аргумента
        $args = func_get_args();
        $event = null;
        foreach ($args as $arg) {
            if ($arg instanceof \Bitrix\Main\Event) {
                $event = $arg;
                break;
            }
        }
        if (!$event instanceof \Bitrix\Main\Event) return;
        try {
            $name = (string)$event->getParameter('name');
            if ($name === 'editor_api') {
                $argsParams = (array)($event->getParameter('arguments') ?? []);
                $action = (string)($argsParams['action'] ?? '');
                unset($argsParams['action']);
                $event->addResult(new EventResult(EventResult::SUCCESS, ['result' => self::callAction($action, $argsParams)]));
            } elseif ($name === 'editor_docs') {
                $event->addResult(new EventResult(EventResult::SUCCESS, ['result' => self::callAction('docsGet', [])]));
            }
        } catch (\Throwable $e) {
            $event->addResult(new EventResult(EventResult::SUCCESS, ['result' => [
                'content' => [['type' => 'text', 'text' => 'Error: '.$e->getMessage()]],
                'isError' => true,
            ]]));
        }
    }
}
