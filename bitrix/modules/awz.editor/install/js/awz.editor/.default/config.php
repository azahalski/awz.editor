<?php

return [
    'namespace' => 'Awz.Editor',
    'module' => 'awz.editor',
    'loading' => 'rel',
    'rel' => ['core', 'ajax', 'color_picker'],
    'js' => ['constructor.js', 'site-picker.js', 'site-editor.js', 'panels.js', 'quick-variants.js'],
    'css' => [
        '/bitrix/css/awz.editor/constructor.css',
        '/bitrix/css/awz.editor/site-editor.css',
        '/bitrix/css/awz.editor/font.css',
        '/bitrix/css/awz.editor/utilities.css',
    ],
];
