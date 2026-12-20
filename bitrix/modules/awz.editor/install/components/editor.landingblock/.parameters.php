<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Localization\Loc;

$arComponentParameters = [
	'GROUPS' => [],
	'PARAMETERS' => [
		'ELEMENT_ID' => [
			'PARENT' => 'BASE',
			'NAME' => Loc::getMessage('AWZ_EDITOR_LANDINGBLOCK_PARAM_ELEMENT_ID'),
			'TYPE' => 'STRING',
			'DEFAULT' => '',
		],
		'STYLE_MODE' => [
			'PARENT' => 'BASE',
			'NAME' => Loc::getMessage('AWZ_EDITOR_LANDINGBLOCK_PARAM_STYLE_MODE'),
			'TYPE' => 'LIST',
			'DEFAULT' => 'awz',
			'OPTIONS' => [
				'awz' => Loc::getMessage('AWZ_EDITOR_PAGE_PARAM_STYLE_MODE_AWZ'),
				'bs' => Loc::getMessage('AWZ_EDITOR_PAGE_PARAM_STYLE_MODE_BS'),
			],
		],
		'USE_BOOTSTRAP' => [
			'PARENT' => 'BASE',
			'NAME' => Loc::getMessage('AWZ_EDITOR_PAGE_PARAM_USE_BOOTSTRAP'),
			'TYPE' => 'CHECKBOX',
			'DEFAULT' => 'N',
		],
	],
];
