<?php
use Bitrix\Main\Localization\Loc,
    Bitrix\Main\EventManager,
    Bitrix\Main\ModuleManager,
	Bitrix\Main\Config\Option,
    Bitrix\Main\Application;

Loc::loadMessages(__FILE__);

class awz_editor extends CModule
{
	var $MODULE_ID = "awz.editor";
	var $MODULE_VERSION;
	var $MODULE_VERSION_DATE;
	var $MODULE_NAME;
	var $MODULE_DESCRIPTION;

    public function __construct()
	{
        $arModuleVersion = array();
        include(__DIR__.'/version.php');

        $this->MODULE_VERSION = $arModuleVersion["VERSION"];
        $this->MODULE_VERSION_DATE = $arModuleVersion["VERSION_DATE"];

        $this->MODULE_NAME = Loc::getMessage("AWZ_EDITOR_MODULE_NAME");
        $this->MODULE_DESCRIPTION = Loc::getMessage("AWZ_EDITOR_MODULE_DESCRIPTION");
		$this->PARTNER_NAME = Loc::getMessage("AWZ_PARTNER_NAME");
		$this->PARTNER_URI = "https://zahalski.dev/";

		return true;
	}

    function DoInstall()
    {
        global $APPLICATION, $step;

        $this->InstallFiles();
        $this->InstallDB();
        $this->checkOldInstallTables();
        $this->InstallEvents();
        $this->createAgents();
        $this->installRoles();
        $this->installIblock();

        ModuleManager::RegisterModule($this->MODULE_ID);

        $APPLICATION->IncludeAdminFile(
            Loc::getMessage("AWZ_EDITOR_MODULE_NAME"),
            $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/'. $this->MODULE_ID .'/install/solution.php'
        );

        return true;
    }

    function DoUninstall()
    {
        global $APPLICATION, $step;

        $step = intval($step);
        if($step < 2) {
            $APPLICATION->IncludeAdminFile(
                Loc::getMessage('AWZ_EDITOR_INSTALL_TITLE'),
                $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/'. $this->MODULE_ID .'/install/unstep.php'
            );
        }
        elseif($step == 2) {
            if($_REQUEST['save'] != 'Y' && !isset($_REQUEST['save'])) {
                $this->UnInstallDB();
            }
            $this->UnInstallFiles();
            $this->UnInstallEvents();
            $this->deleteAgents();

            if($_REQUEST['saveopts'] != 'Y' && !isset($_REQUEST['saveopts'])) {
                \Bitrix\Main\Config\Option::delete($this->MODULE_ID);
            }

            ModuleManager::UnRegisterModule($this->MODULE_ID);
            return true;
        }
		
    }

    function InstallDB()
    {
        global $DB, $DBType, $APPLICATION;
        $connection = \Bitrix\Main\Application::getConnection();
        $this->errors = false;
        // access.sql идемпотентен (CREATE TABLE IF NOT EXISTS) - запускается,
        // пока отсутствует любая из таблиц модуля (переустановка доделывает недостающие)
        if(!$this->errors && (!$DB->TableExists('awz_editor_permission') || !$DB->TableExists('awz_editor_style_set') || !$DB->TableExists('awz_editor_quick_variant'))) {
            $this->errors = $DB->RunSQLBatch($_SERVER['DOCUMENT_ROOT'] . "/bitrix/modules/" . $this->MODULE_ID . "/install/db/".$connection->getType()."/access.sql");
        }
        if (!$this->errors) {
            return true;
        } else {
            $APPLICATION->ThrowException(implode("", $this->errors));
            return $this->errors;
        }
    }

    function UnInstallDB()
    {
        global $DB, $DBType, $APPLICATION;
        $connection = \Bitrix\Main\Application::getConnection();
        $this->errors = false;
        if (!$this->errors) {
            $this->errors = $DB->RunSQLBatch($_SERVER['DOCUMENT_ROOT'] . "/bitrix/modules/" . $this->MODULE_ID . "/install/db/" . $connection->getType() . "/unaccess.sql");
        }
        if (!$this->errors) {
            return true;
        }
        else {
            $APPLICATION->ThrowException(implode("", $this->errors));
            return $this->errors;
        }
    }

    function InstallEvents()
    {
        $eventManager = EventManager::getInstance();
        // новый EventManager: обработчики получают \Bitrix\Main\Event и сами распаковывают параметры
        $eventManager->registerEventHandler(
            'main', 'OnAfterUserUpdate',
            $this->MODULE_ID, '\\Awz\\Editor\\Access\\Handlers', 'OnAfterUserUpdate'
        );
        $eventManager->registerEventHandler(
            'main', 'OnAfterUserAdd',
            $this->MODULE_ID, '\\Awz\\Editor\\Access\\Handlers', 'OnAfterUserUpdate'
        );
        $eventManager->registerEventHandler(
            'iblock', 'OnIBlockPropertyBuildList',
            $this->MODULE_ID, '\\Awz\\Editor\\UserType\\Editor', 'getUserTypeDescription'
        );
        $eventManager->registerEventHandler(
            'main', 'OnEndBufferContent',
            $this->MODULE_ID, '\\Awz\\Editor\\Buffer', 'onEndBufferContent'
        );
        // редактор в отдельных табах формы элемента ИБ (совместимый обработчик)
        $eventManager->registerEventHandlerCompatible(
            'main', 'OnAdminTabControlBegin',
            $this->MODULE_ID, '\\Awz\\Editor\\AdminTabs', 'onAdminTabControlBegin'
        );
        // MCP-инструменты конструктора блоков (тиражно, через события awz.bxorm)
        $eventManager->registerEventHandler(
            'awz.bxorm', 'onBuildMcpTools',
            $this->MODULE_ID, '\\Awz\\Editor\\McpTools', 'onBuildMcpTools'
        );
        $eventManager->registerEventHandler(
            'awz.bxorm', 'onMcpToolCall',
            $this->MODULE_ID, '\\Awz\\Editor\\McpTools', 'onMcpToolCall'
        );
        return true;
    }

    function UnInstallEvents()
    {
        $eventManager = EventManager::getInstance();
        $eventManager->unRegisterEventHandler(
            'main', 'OnAfterUserUpdate',
            $this->MODULE_ID, '\\Awz\\Editor\\Access\\Handlers', 'OnAfterUserUpdate'
        );
        $eventManager->unRegisterEventHandler(
            'main', 'OnAfterUserAdd',
            $this->MODULE_ID, '\\Awz\\Editor\\Access\\Handlers', 'OnAfterUserUpdate'
        );
        $eventManager->unRegisterEventHandler(
            'main', 'OnUserTypeBuildList',
            $this->MODULE_ID, '\\Awz\\Editor\\UserType\\Editor', 'getUserTypeDescription'
        );
        $eventManager->unRegisterEventHandler(
            'iblock', 'OnIBlockPropertyBuildList',
            $this->MODULE_ID, '\\Awz\\Editor\\UserType\\Editor', 'getUserTypeDescription'
        );
        $eventManager->unRegisterEventHandler(
            'main', 'OnEndBufferContent',
            $this->MODULE_ID, '\\Awz\\Editor\\Buffer', 'onEndBufferContent'
        );
        $eventManager->unRegisterEventHandler(
            'main', 'OnAdminTabControlBegin',
            $this->MODULE_ID, '\\Awz\\Editor\\AdminTabs', 'onAdminTabControlBegin'
        );
        $eventManager->unRegisterEventHandler(
            'awz.bxorm', 'onBuildMcpTools',
            $this->MODULE_ID, '\\Awz\\Editor\\McpTools', 'onBuildMcpTools'
        );
        $eventManager->unRegisterEventHandler(
            'awz.bxorm', 'onMcpToolCall',
            $this->MODULE_ID, '\\Awz\\Editor\\McpTools', 'onMcpToolCall'
        );
        return true;
    }

    function InstallFiles()
    {
        CopyDirFiles(
            $_SERVER['DOCUMENT_ROOT']."/bitrix/modules/".$this->MODULE_ID."/install/components/editor.config.permissions/",
            $_SERVER['DOCUMENT_ROOT']."/bitrix/components/awz/editor.config.permissions",
            true, true
        );
        CopyDirFiles(
            $_SERVER['DOCUMENT_ROOT']."/bitrix/modules/".$this->MODULE_ID."/install/components/editor.landingblock/",
            $_SERVER['DOCUMENT_ROOT']."/bitrix/components/awz/editor.landingblock",
            true, true
        );
        CopyDirFiles(
            $_SERVER['DOCUMENT_ROOT']."/bitrix/modules/".$this->MODULE_ID."/install/components/editor.page/",
            $_SERVER['DOCUMENT_ROOT']."/bitrix/components/awz/editor.page",
            true, true
        );
        CopyDirFiles(
            $_SERVER['DOCUMENT_ROOT']."/bitrix/modules/".$this->MODULE_ID."/install/js/",
            $_SERVER['DOCUMENT_ROOT']."/bitrix/js/awz.editor",
            true, true
        );
        CopyDirFiles(
            $_SERVER['DOCUMENT_ROOT']."/bitrix/modules/".$this->MODULE_ID."/install/css/",
            $_SERVER['DOCUMENT_ROOT']."/bitrix/css/awz.editor",
            true, true
        );
        // обертка админ-страницы правки блока (слайдер)
        CopyDirFiles(
            $_SERVER['DOCUMENT_ROOT']."/bitrix/modules/".$this->MODULE_ID."/install/admin/awz_editor_block_edit.php",
            $_SERVER['DOCUMENT_ROOT']."/bitrix/admin/awz_editor_block_edit.php",
            true, true
        );
        return true;
    }

    function UnInstallFiles()
    {
        DeleteDirFilesEx("/bitrix/components/awz/editor.config.permissions");
        DeleteDirFilesEx("/bitrix/components/awz/editor.landingblock");
        DeleteDirFilesEx("/bitrix/components/awz/editor.page");
        DeleteDirFilesEx("/bitrix/js/awz.editor");
        DeleteDirFilesEx("/bitrix/css/awz.editor");
        DeleteDirFilesEx("/bitrix/admin/awz_editor_blocks.php"); // удаление копии со старых установок
        return true;
    }

    function installIblock()
    {
        if(!\Bitrix\Main\Loader::includeModule('iblock')){
            return false;
        }
        // идемпотентность: при пере-установке (после удаления без инфоблока) существующий не дублируем
        $existingId = 0;
        $res = \CIBlock::GetList([], ['CODE' => 'awz_editor_blocks', 'CHECK_PERMISSIONS' => 'N']);
        if ($row = $res->Fetch()) {
            $existingId = (int)$row['ID'];
        }

        if (!$existingId) {
            $obIblockType = new \CIBlockType();
            $obIblockType->Add([
                'ID' => 'awz_editor',
                'SECTIONS' => 'Y',
                'IN_RSS' => 'N',
                'SORT' => 500,
                'LANG' => [
                    'ru' => ['NAME' => 'AWZ: Редактор (системный)'],
                    'en' => ['NAME' => 'AWZ: Editor (system)'],
                ]
            ]);

            $ib = new \CIBlock();
            $existingId = (int)$ib->Add([
                'ACTIVE' => 'Y',
                'NAME' => 'AWZ: Блоки редактора',
                'CODE' => 'awz_editor_blocks',
                'IBLOCK_TYPE_ID' => 'awz_editor',
                'SITE_ID' => ['s1'],
                'SORT' => 500,
                'GROUP_ID' => ['2' => 'R'],
                'WORKFLOW' => 'N',
                'BIZPROC' => 'N',
                'VERSION' => 2,
            ]);
        }
        if (!$existingId) return false;

        // свойства: создаем только отсутствующие (по CODE) - переустановка не дублирует
        $existingProps = [];
        $resProps = \CIBlock::GetProperties($existingId, [], []);
        while ($row = $resProps->Fetch()) {
            if ((string)$row['CODE'] !== '') $existingProps[(string)$row['CODE']] = (int)$row['ID'];
        }
        foreach ([
            'TYPE' => ['NAME' => 'Тип блока', 'CODE' => 'TYPE', 'PROPERTY_TYPE' => 'S', 'SORT' => 100],
            'PARAMS' => ['NAME' => 'Параметры блока (JSON)', 'CODE' => 'PARAMS', 'PROPERTY_TYPE' => 'S', 'SORT' => 200],
            'ACCESS' => ['NAME' => 'Права доступа (JSON)', 'CODE' => 'ACCESS', 'PROPERTY_TYPE' => 'S', 'SORT' => 300],
            'PARENT' => ['NAME' => 'Родительская страница (ID)', 'CODE' => 'PARENT', 'PROPERTY_TYPE' => 'N', 'SORT' => 400],
            'PREVIEW_PIC' => ['NAME' => 'Preview picture (превью для списка блоков)', 'CODE' => 'PREVIEW_PIC', 'PROPERTY_TYPE' => 'F', 'SORT' => 350, 'FILE_TYPE' => 'jpg, jpeg, png, webp, gif, svg'],
            // системные свойства версионности (снимки хранятся элементами TYPE=version)
            'VER_ID' => ['NAME' => 'Версия: исходный элемент (ID)', 'CODE' => 'VER_ID', 'PROPERTY_TYPE' => 'N', 'SORT' => 1100],
            'VER_NUM' => ['NAME' => 'Версия: номер', 'CODE' => 'VER_NUM', 'PROPERTY_TYPE' => 'N', 'SORT' => 1110],
            'VER_KIND' => ['NAME' => 'Версия: тип объекта (block/page)', 'CODE' => 'VER_KIND', 'PROPERTY_TYPE' => 'S', 'SORT' => 1120],
            'VER_DATA' => ['NAME' => 'Версия: снимок (JSON)', 'CODE' => 'VER_DATA', 'PROPERTY_TYPE' => 'S', 'SORT' => 1130],
            'VER_USER' => ['NAME' => 'Версия: автор (ID)', 'CODE' => 'VER_USER', 'PROPERTY_TYPE' => 'N', 'SORT' => 1140],
        ] as $code => $prop) {
            if (isset($existingProps[$code])) continue;
            (new \CIBlockProperty())->Add(array_merge($prop, [
                'IBLOCK_ID' => $existingId,
                'ACTIVE' => 'Y',
                'MULTIPLE' => 'N',
                'IS_REQUIRED' => 'N',
                'USER_TYPE' => in_array($code, ['PARAMS', 'ACCESS', 'VER_DATA'], true) ? 'awz_editor_json' : '',
            ]));
        }

        Option::set($this->MODULE_ID, 'IBLOCK_ID', $existingId);
        return true;
    }

    /**
     * Роли по умолчанию (идемпотентно, по имени роли):
     *  - «Гость» привязана к группе 2 «Все, включая незарегистрированных» (G2),
     *    право только на просмотр блоков (MODULE_ITEM_VIEW);
     *  - «Админ» без привязки к группам — все права модуля;
     *  - «Контент-менеджер» без привязки к группам — права редактора
     *    (просмотр, редактирование, добавление и сортировка блоков; прав модуля/удаления/отката нет).
     * Привязка ролей к группам пользователей — в админке модуля (awz_editor_role_relation).
     */
    function installRoles()
    {
        $connection = \Bitrix\Main\Application::getConnection();
        // роли уже созданы ранее (любая из) - не дублируем
        $exists = $connection->queryScalar("SELECT COUNT('x') FROM awz_editor_role");
        if ($exists > 0) {
            // гарантируем только привязку «Гость» к G2 и её право просмотра
            $guestRoleId = 0;
            $res = $connection->query("SELECT ID FROM awz_editor_role WHERE NAME='Гость'");
            if ($row = $res->fetch()) {
                $guestRoleId = (int)$row['ID'];
            }
            if ($guestRoleId > 0) {
                $this->ensureRoleRelation($connection, $guestRoleId, 'G2');
                $this->ensureRolePermission($connection, $guestRoleId, \Awz\Editor\Access\Custom\PermissionDictionary::MODULE_ITEM_VIEW);
            }
            return true;
        }
        // во время установки модуль ещё не зарегистрирован — автозагрузчик классов модуля
        // не работает, ID прав задаём строками (см. Access\Custom\PermissionDictionary)
        $allRights = ['96', '97', '98', '99', '100', '101', '102', '103', '104', '105'];
        $editorRights = ['100', '101', '104', '105'];
        $roles = [
            'Гость' => ['relation' => 'G2', 'permissions' => []],
            'Админ' => ['relation' => '', 'permissions' => $allRights],
            'Контент-менеджер' => ['relation' => '', 'permissions' => $editorRights],
        ];
        foreach ($roles as $name => $role) {
            $connection->queryExecute("INSERT INTO awz_editor_role (NAME) VALUES ('".$connection->getSqlHelper()->forSql($name)."')");
            $roleId = (int)$connection->getInsertedId();
            if ($roleId <= 0) continue;
            if ($role['relation'] !== '') {
                $this->ensureRoleRelation($connection, $roleId, $role['relation']);
            }
            foreach ($role['permissions'] as $permissionId) {
                $this->ensureRolePermission($connection, $roleId, $permissionId);
            }
        }
        return true;
    }

    protected function ensureRoleRelation($connection, int $roleId, string $relation)
    {
        $rel = $connection->getSqlHelper()->forSql($relation);
        $exists = $connection->queryScalar(
            "SELECT COUNT('x') FROM awz_editor_role_relation WHERE ROLE_ID=".(int)$roleId." AND RELATION='".$rel."'"
        );
        if (!$exists) {
            $connection->queryExecute(
                "INSERT INTO awz_editor_role_relation (ROLE_ID, RELATION) VALUES (".(int)$roleId.", '".$rel."')"
            );
        }
    }

    protected function ensureRolePermission($connection, int $roleId, string $permissionId)
    {
        $pid = $connection->getSqlHelper()->forSql($permissionId);
        $exists = $connection->queryScalar(
            "SELECT COUNT('x') FROM awz_editor_permission WHERE ROLE_ID=".(int)$roleId." AND PERMISSION_ID='".$pid."'"
        );
        if (!$exists) {
            $connection->queryExecute(
                "INSERT INTO awz_editor_permission (ROLE_ID, PERMISSION_ID, VALUE) VALUES (".(int)$roleId.", '".$pid."', 1)"
            );
        }
    }

    function createAgents() {        $agents = [
            ['name' => '\\Awz\\Editor\\QuickVariantAgent::run();', 'interval' => 3600],
            ['name' => '\\Awz\\Editor\\Versions::agent();', 'interval' => 1800],
        ];
        foreach ($agents as $agent) {
            $exists = false;
            try {
                $res = CAgent::GetList([], ['MODULE_ID' => $this->MODULE_ID, 'NAME' => $agent['name']]);
                if ($res && $res->Fetch()) {
                    $exists = true;
                }
            } catch (\Throwable $e) {}
            if (!$exists) {
                CAgent::AddAgent($agent['name'], $this->MODULE_ID, 'N', $agent['interval'], '', 'Y', '', 100);
            }
        }
        return true;
    }

    function deleteAgents() {
        CAgent::RemoveModuleAgents($this->MODULE_ID);
        return true;
    }

    function checkOldInstallTables()
    {
        return true;
    }

}