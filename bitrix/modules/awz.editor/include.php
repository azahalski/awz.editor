<?php
use Bitrix\Main\Loader;

\CJSCore::RegisterExt('awz.editor', array(
    'js'   => [
        '/bitrix/js/awz.editor/.default/constructor.js',
        '/bitrix/js/awz.editor/.default/site-picker.js',
        '/bitrix/js/awz.editor/.default/site-editor.js',
        '/bitrix/js/awz.editor/.default/panels.js',
        '/bitrix/js/awz.editor/.default/quick-variants.js',
    ],
    'css'  => [
        '/bitrix/css/awz.editor/constructor.css',
        '/bitrix/css/awz.editor/site-editor.css',
        '/bitrix/css/awz.editor/font.css',
        '/bitrix/css/awz.editor/utilities.css',
    ],
    'rel'  => ['core', 'ajax'],
    'version' => '1.0.77',
));

\CJSCore::RegisterExt('awz.editor.font', array(
    'css'  => [
        '/bitrix/css/awz.editor/font.css',
        '/bitrix/css/awz.editor/utilities.css',
    ],
    'rel'  => ['core'],
    'version' => '1.0.34',
));

// ленивая регистрация агента расчёта быстрых вариантов (если модуль обновлён без переустановки)
try {
    $awzEditorQuickAgent = '\\Awz\\Editor\\QuickVariantAgent::run();';
    if (\Bitrix\Main\Config\Option::get('awz.editor', 'QUICK_AGENT_INSTALLED', 'N') !== 'Y' && class_exists('\\CAgent')) {
        $awzEditorAgentRes = \CAgent::GetList([], ['MODULE_ID' => 'awz.editor', 'NAME' => $awzEditorQuickAgent]);
        if (!$awzEditorAgentRes || !$awzEditorAgentRes->Fetch()) {
            \CAgent::AddAgent($awzEditorQuickAgent, 'awz.editor', 'N', 3600, '', 'Y', '', 100);
        }
        \Bitrix\Main\Config\Option::set('awz.editor', 'QUICK_AGENT_INSTALLED', 'Y');
    }
} catch (\Throwable $e) {
}

// ленивая регистрация агента очистки версий (если модуль обновлён без переустановки)
try {
    $awzEditorVerAgent = '\\Awz\\Editor\\Versions::agent();';
    if (\Bitrix\Main\Config\Option::get('awz.editor', 'VERSIONS_AGENT_INSTALLED', 'N') !== 'Y' && class_exists('\\CAgent')) {
        $awzEditorVerAgentRes = \CAgent::GetList([], ['MODULE_ID' => 'awz.editor', 'NAME' => $awzEditorVerAgent]);
        if (!$awzEditorVerAgentRes || !$awzEditorVerAgentRes->Fetch()) {
            \CAgent::AddAgent($awzEditorVerAgent, 'awz.editor', 'N', 1800, '', 'Y', '', 100);
        }
        \Bitrix\Main\Config\Option::set('awz.editor', 'VERSIONS_AGENT_INSTALLED', 'Y');
    }
} catch (\Throwable $e) {
}

