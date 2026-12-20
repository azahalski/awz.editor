<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
/**
 * @var array $arParams
 * @var array $arResult
 */
// опциональное подключение Bootstrap 5 из дистрибутива в шаблоне компонента
if (($arParams['USE_BOOTSTRAP'] ?? 'N') === 'Y'):
	$bootstrapPath = $template->GetFolder() . '/bootstrap-5.0.2-dist';
	\Bitrix\Main\Page\Asset::getInstance()->addCss($bootstrapPath . '/css/bootstrap.min.css');
	\Bitrix\Main\Page\Asset::getInstance()->addJs($bootstrapPath . '/js/bootstrap.bundle.min.js');
endif;
?>
<?php if ($arResult['CAN_EDIT']):
?>
<script>
window.awzEditorCfg = {
	iblockId: <?= (int)$arResult['IBLOCK_ID'] ?>,
	elementId: <?= (int)$arResult['ELEMENT_ID'] ?>,
	propertyId: <?= (int)$arResult['PROPERTY_ID'] ?>,
	inputName: '<?= \CUtil::JSEscape($arResult['INPUT_NAME']) ?>',
	canAdd: '<?= !empty($arResult['CAN_ADD']) ? 'Y' : 'N' ?>',
	canDelete: '<?= !empty($arResult['CAN_DELETE']) ? 'Y' : 'N' ?>',
	canSort: '<?= !empty($arResult['CAN_SORT']) ? 'Y' : 'N' ?>',
	canRollback: '<?= !empty($arResult['CAN_ROLLBACK']) ? 'Y' : 'N' ?>',
	canRights: '<?= !empty($arResult['CAN_RIGHTS']) ? 'Y' : 'N' ?>',
	toolbarFixed: '<?= !empty($arResult['TOOLBAR_FIXED']) ? 'Y' : 'N' ?>'
};
</script>
<?php endif; ?>
<?php if ($arResult['INPUT_NAME'] !== '' && empty($arResult['JS_ONLY'])): ?>
<input type="hidden" name="<?= htmlspecialcharsbx($arResult['INPUT_NAME']) ?>"
       value="<?= htmlspecialcharsbx(\Bitrix\Main\Web\Json::encode($arResult['IDS'])) ?>">
<?php endif; ?>
<?php if (empty($arResult['JS_ONLY'])): ?>
<div class="awz-editor-page" data-page-id="<?= (int)$arResult['ELEMENT_ID'] ?>">
	<?php foreach ($arResult['BLOCKS'] as $item): ?>
		<?= $item->render() ?>
	<?php endforeach; ?>
</div>
<?php endif; ?>
