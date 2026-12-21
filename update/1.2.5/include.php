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
    'rel'  => ['core', 'ajax', 'color_picker'],
        'version' => '1.0.112',
));

\CJSCore::RegisterExt('awz.editor.font', array(
    'css'  => [
        '/bitrix/css/awz.editor/font.css',
        '/bitrix/css/awz.editor/utilities.css',
    ],
    'rel'  => ['core'],
    'version' => '1.0.38',
));

