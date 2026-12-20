<?php
return [
    'controllers' => [
        'value' => [
            'namespaces' => [
                '\\Awz\\Editor\\Controller\\Api' => 'api',
            ],
        ],
        'readonly' => true,
    ],
    'ui.entity-selector' => [
        'value' => [
            'entities' => [
                [
                    'entityId' => 'awzeditor-user',
                    'provider' => [
                        'moduleId' => 'awz.editor',
                        'className' => '\\Awz\\Editor\\Access\\EntitySelectors\\User'
                    ],
                ],
                [
                    'entityId' => 'awzeditor-group',
                    'provider' => [
                        'moduleId' => 'awz.editor',
                        'className' => '\\Awz\\Editor\\Access\\EntitySelectors\\Group'
                    ],
                ],
            ]
        ],
        'readonly' => true,
    ]
];