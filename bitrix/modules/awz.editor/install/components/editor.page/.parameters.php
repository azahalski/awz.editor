<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Localization\Loc;

$arComponentParameters = [
	'GROUPS' => [],
	'PARAMETERS' => [
		'ELEMENT_ID' => [
			'PARENT' => 'BASE',
			'NAME' => Loc::getMessage('AWZ_EDITOR_PAGE_PARAM_ELEMENT_ID'),
			'TYPE' => 'STRING',
			'DEFAULT' => '',
		],
		'EDIT_MODE' => [
			'PARENT' => 'BASE',
			'NAME' => Loc::getMessage('AWZ_EDITOR_PAGE_PARAM_EDIT'),
			'TYPE' => 'LIST',
			'DEFAULT' => 'Y',
			'VALUES' => [
				'Y' => Loc::getMessage('AWZ_EDITOR_PAGE_PARAM_EDIT_Y'),
				'N' => Loc::getMessage('AWZ_EDITOR_PAGE_PARAM_EDIT_N'),
				'JS' => Loc::getMessage('AWZ_EDITOR_PAGE_PARAM_EDIT_JS'),
			],
		],
		'STYLE_MODE' => [
			'PARENT' => 'BASE',
			'NAME' => Loc::getMessage('AWZ_EDITOR_PAGE_PARAM_STYLE_MODE'),
			'TYPE' => 'LIST',
			'DEFAULT' => 'awz',
			'VALUES' => [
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
