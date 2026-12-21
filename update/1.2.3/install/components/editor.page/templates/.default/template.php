<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
/**
 * @var array $arParams
 * @var array $arResult
 */
// опциональное подключение Bootstrap 5 из состава компонента (тот же путь, что в editor.landingblock)
if (($arParams['USE_BOOTSTRAP'] ?? 'N') === 'Y'):
	$bootstrapPath = '/bitrix/components/awz/editor.page/bootstrap-5.0.2-dist';
	\Bitrix\Main\Page\Asset::getInstance()->addCss($bootstrapPath . '/css/bootstrap.min.css');
	\Bitrix\Main\Page\Asset::getInstance()->addJs($bootstrapPath . '/js/bootstrap.bundle.min.js');
endif;
$rollback = is_array($arResult['ROLLBACK'] ?? null) ? $arResult['ROLLBACK'] : null;
if ($rollback !== null):
	// РЕЖИМ ПРЕДПРОСМОТРА ОТКАТА (?awzEdtRollback=<versionId>): страница выводится
	// в том виде, какой будет после отката — блоки из снимков версии, без редактирования.
	// Права на страницу/блоки не проверяются (только просмотр); право отката — только
	// для кнопки «Подтвердить откат» (версию подтвердит versionRestore).
	\Bitrix\Main\UI\Extension::load(['awz.editor.font']);
	$rbOk = !empty($rollback['OK']);
	$rbPageId = (int)($rollback['ITEM_ID'] ?: $rollback['PAGE_ID']);
	$rbVerId = (int)$rollback['VERSION_ID'];
	$rbNum = (int)$rollback['NUM'];
	$rbDate = (string)$rollback['DATE'];
	$rbName = (string)$rollback['NAME'];
	$rbCanRollback = !empty($rollback['CAN_ROLLBACK']);
	$rbBlocks = $rbOk ? $arResult['BLOCKS'] : [];
	$rbBackUrl = htmlspecialcharsbx($APPLICATION->GetCurPage(false));
	?>
<div class="awz-editor-rollback-page" data-page-id="<?= $rbPageId ?>" data-version-id="<?= $rbVerId ?>">
	<?php if (!$rbOk): ?>
		<div class="awz-editor-rollback-loading awz-editor-rollback-error">Версия недоступна для предпросмотра: <?= htmlspecialcharsbx((string)$rollback['ERROR']) ?></div>
		<div class="awz-editor-rollback-pageactions">
			<a class="awz-editor-rollback-back" href="<?= $rbBackUrl ?>">Вернуться к странице</a>
		</div>
	<?php else: ?>
		<div class="awz-editor-rollback-pagebar">
			<div class="awz-editor-rollback-pageinfo">
				<span class="awz-editor-rollback-pagebadge">Предпросмотр отката</span>
				Страница в том виде, какой <b>она будет после отката</b>. Версия <b>#<?= $rbNum ?></b><?php if ($rbDate !== ''): ?> от <b><?= htmlspecialcharsbx(str_replace('T', ' ', $rbDate)) ?></b><?php endif; ?><?php if ((string)$rollback['USER'] !== ''): ?>, автор: <?= htmlspecialcharsbx((string)$rollback['USER']) ?><?php endif; ?><?php if ((string)$rollback['COMMENT'] !== ''): ?>, комментарий: «<?= htmlspecialcharsbx((string)$rollback['COMMENT']) ?>»<?php endif; ?>.
				<?php if ($rbName !== ''): ?>Название страницы: «<?= htmlspecialcharsbx($rbName) ?>».<?php endif; ?>
				Блоков в версии: <b><?= (int)$rollback['COUNT'] ?></b><?php if ((int)$rollback['NOW_COUNT'] !== (int)$rollback['COUNT']): ?> (сейчас <?= (int)$rollback['NOW_COUNT'] ?>)<?php endif; ?><?php if ((int)$rollback['RECREATE'] > 0): ?>, будет восстановлено из снимков удалённых блоков: <b><?= (int)$rollback['RECREATE'] ?></b><?php endif; ?><?php if ((int)$rollback['REMOVED'] > 0): ?>, будет отвязано добавленных после этой версии: <b><?= (int)$rollback['REMOVED'] ?></b><?php endif; ?>.
				Текущее состояние сохранится как новая версия — откат можно будет отменить<?php if ($rbCanRollback): ?>; данные изменятся только после нажатия «Подтвердить откат»<?php endif; ?>.
			</div>
			<div class="awz-editor-rollback-pageactions">
				<?php if ($rbCanRollback): ?>
					<button type="button" class="awz-editor-rollback-confirm awz-editor-rollback-pageconfirm" data-version-id="<?= $rbVerId ?>"<?= ($rbVerId > 0 ? '' : ' disabled') ?>>Подтвердить откат</button>
				<?php else: ?>
					<span class="awz-editor-rollback-noright">Право отката не выдано — только просмотр</span>
				<?php endif; ?>
				<a class="awz-editor-rollback-back" href="<?= $rbBackUrl ?>">Назад к странице</a>
			</div>
		</div>
		<div class="awz-editor-rollback-pagebody">
			<?php foreach ($rbBlocks as $blockHtml): ?>
				<?= $blockHtml ?>
			<?php endforeach; ?>
			<?php if (!$rbBlocks): ?>
				<div class="awz-editor-rollback-loading">В версии нет блоков для отображения.</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
<?php
	return;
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
	guestView: '<?= !empty($arResult['GUEST_VIEW']) ? 'Y' : 'N' ?>'
};
</script>
<?php endif; ?>
<?php if ($arResult['INPUT_NAME'] !== '' && empty($arResult['JS_ONLY'])): ?>
<input type="hidden" name="<?= htmlspecialcharsbx($arResult['INPUT_NAME']) ?>"
       value="<?= htmlspecialcharsbx(\Bitrix\Main\Web\Json::encode($arResult['IDS'])) ?>">
<?php endif; ?>
<?php if (empty($arResult['JS_ONLY'])): ?>
<div class="awz-editor-page" data-page-id="<?= (int)$arResult['ELEMENT_ID'] ?>">
	<?php if (!empty($arResult['LAYOUT_HTML'])): ?>
		<?= $arResult['LAYOUT_HTML'] ?>
	<?php else: ?>
		<?php foreach ($arResult['BLOCKS'] as $item): ?>
			<?= $item instanceof \Awz\Editor\ItemBase ? $item->render() : $item ?>
		<?php endforeach; ?>
	<?php endif; ?>
</div>
<?php endif; ?>
<?php if (!empty($arResult['VIEW_MODE']) && empty($arResult['JS_ONLY'])): ?>
<?php // режим просмотра (?awzEdtView=1): страница выведена как для посетителя -
      // панель с кнопкой возврата в редактор (JS убирает awzEdtView из адреса) ?>
<div class="awz-editor-view-bar">
	<button type="button" class="awz-editor-view-return">
		<svg viewBox="0 0 16 16" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M8 3C4.5 3 1.7 5.1.5 8c1.2 2.9 4 5 7.5 5s6.3-2.1 7.5-5C14.3 5.1 11.5 3 8 3zm0 8.2A3.2 3.2 0 1 1 8 4.8a3.2 3.2 0 0 1 0 6.4zm0-5.2a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>
		Вернуться в редактор
	</button>
</div>
<?php endif; ?>
