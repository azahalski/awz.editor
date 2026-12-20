<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Localization\Loc;

$arComponentDescription = [
	'NAME' => Loc::getMessage('AWZ_EDITOR_LANDINGBLOCK_DESCR_NAME'),
	'DESCRIPTION' => Loc::getMessage('AWZ_EDITOR_LANDINGBLOCK_DESCR_DESCR'),
	'SORT' => 20,
	'CACHE_PATH' => 'N',
	'PATH' => [
		'ID' => 'awz',
		'NAME' => Loc::getMessage('AWZ_EDITOR_DESCR_GROUP'),
		'CHILD' => [
			'ID' => 'awzeditor',
			'NAME' => Loc::getMessage('AWZ_EDITOR_DESCR_GROUP_EDITOR'),
		],
	],
];
