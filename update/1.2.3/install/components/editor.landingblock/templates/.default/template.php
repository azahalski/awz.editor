<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
/**
 * @var array $arParams
 * @var array $arResult
 */
$elId = (int)$arResult['ELEMENT_ID'];
$type = htmlspecialcharsbx($arResult['TYPE']);
$editable = $arResult['CAN_EDIT'] ? 'Y' : 'N';
// скрытый блок: посетителям не выводится вообще, редактору - обёртка с подписью «Блок скрыт»
$hidden = !empty($arResult['HIDDEN']);
if ($hidden && !$arResult['CAN_EDIT']) return;
$blockCls = trim((string)($arParams['PARAMS']['BLOCK_CLASS'] ?? ''));
$blockBg = trim((string)($arParams['PARAMS']['BG'] ?? ''));
$blockStyle = $blockBg !== '' ? ' style="background:'.htmlspecialcharsbx($blockBg).'"' : '';
// классы и фон контента (awz-editor-text): централизованно для блоков, которые сами их не применяют
$wrapCls = '';
$wrapStyle = '';
if ($arResult['ITEM'] && !$arResult['ITEM']->handlesWrapClass()) {
	$wrapCls = trim((string)($arParams['PARAMS']['WRAP_CLASS'] ?? ''));
	$wrapBg = trim((string)($arParams['PARAMS']['WRAP_BG'] ?? ''));
	$wrapStyle = $wrapBg !== '' ? ' style="background:'.htmlspecialcharsbx($wrapBg).'"' : '';
}
?>
<div class="awz-editor-block<?= $blockCls !== '' ? ' '.htmlspecialcharsbx($blockCls) : '' ?><?= $hidden ? ' awz-editor-block-hidden' : '' ?>" data-block-id="<?= $elId ?>" data-awz-id="<?= $elId ?>" data-block-type="<?= $type ?>" data-awz-type="<?= $type ?>" data-prop="default" data-editable="<?= $editable ?>"<?= $blockStyle ?>><?php if ($wrapCls !== '' || $wrapStyle !== ''): ?><div class="awz-editor-text<?= $wrapCls !== '' ? ' '.htmlspecialcharsbx($wrapCls) : '' ?>" data-awz-id="<?= $elId ?>" data-awz-type="<?= $type ?>" data-prop="default"<?= $wrapStyle ?>><?php endif ?>
	<?= $arResult['CONTENT'] ?>
<?php if ($wrapCls !== '' || $wrapStyle !== ''): ?></div><?php endif ?>
</div>
