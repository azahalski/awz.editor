<?php
namespace Awz\Editor\Items\Base\Items;

use Awz\Editor\ItemBase;
use Awz\Editor\Items\IconFa4;

/**
 * Блок «Сообщение (alert)» (класс AlertTemplate: Alert - ключевое слово PHP 8):
 * - тип сообщения - TYPE (alert-primary/success/info/warning/danger/light/dark из Bootstrap 5);
 * - заголовок сообщения - TITLE (в шаблоне это основной текст);
 * - описание - CONTENT (дополнительный текст);
 * - иконка - ICON (HTML: <i class="fas fa-circle-info"></i> или <svg>); ICON_POS - слева/справа;
 * - стили полей (TITLE/CONTENT/ICON) и блока - панель «Стили» (как у остальных блоков).
 */
class AlertTemplate extends ItemBase
{
    use IconFa4;

    /** Коды настроек, рендеримые суперблок-виджетами (панель «Оформление блока») */
    protected const SB_CODES = ['BP', 'MAR', 'PAD', 'RADIUS', 'BORDER', 'GAP', 'BG', 'ALIGN', 'BORDER_STYLE', 'BORDER_COLOR', 'BLOCK_CLASS', 'WRAP_CLASS', 'WRAP_BG'];

    /** Простые поля без панели «Стили» (значения-справочники) */
    protected const NO_STYLES = ['TYPE', 'ICON', 'ICON_POS'];

    /** Брейкпоинты виджетов (def = все устройства) */
    protected const SB_BPS = ['def', 'sm', 'md', 'lg', 'xl'];

    public static function getTitle(): string
    {
        return 'Сообщение (alert)';
    }

    public static function getDescription(): string
    {
        return 'Информационное сообщение-плашка (Bootstrap alert): тип (цвет), иконка, заголовок и описание';
    }

    public static function getSvg(): string
    {
        return '<svg viewBox="0 0 120 70" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="118" height="68" rx="6" fill="#fff" stroke="#ccd3dc"/><rect x="12" y="20" width="96" height="30" rx="4" fill="#cff4fc" stroke="#b6effb"/><circle cx="24" cy="35" r="6" fill="#0dcaf0"/><rect x="36" y="29" width="58" height="4" rx="2" fill="#055160" opacity=".65"/><rect x="36" y="38" width="40" height="4" rx="2" fill="#055160" opacity=".4"/></svg>';
    }

    /** Пресет: типовое сообщение с иконкой */
    public static function getPreset(): array
    {
        return [
            'params' => [
                'TYPE' => 'info',
                'TITLE' => 'Время доставки может меняться в зависимости от загруженности заведения.',
                'CONTENT' => 'Рекомендуем делать предварительные заказы.',
                'ICON' => '<i class="fas fa-circle-info"></i>',
            ],
        ];
    }

    public static function getSettingsConfig(): array
    {
        return [
            'TYPE' => [
                'NAME' => 'Тип сообщения',
                'TYPE' => 'SELECT',
                'DEFAULT' => 'info',
                'OPTIONS' => [
                    'primary' => 'Основное (primary)',
                    'success' => 'Успех (success)',
                    'info' => 'Информация (info)',
                    'warning' => 'Предупреждение (warning)',
                    'danger' => 'Опасность (danger)',
                    'light' => 'Светлое (light)',
                    'dark' => 'Тёмное (dark)',
                ],
            ],
            'TITLE' => ['NAME' => 'Заголовок сообщения', 'TYPE' => 'STRING'],
            'CONTENT' => ['NAME' => 'Дополнительный текст (описание)', 'TYPE' => 'TEXTAREA'],
            'ICON' => ['NAME' => 'Иконка (HTML: <i class="fas fa-circle-info"></i> или <svg>)', 'TYPE' => 'TEXTAREA'],
            'ICON_POS' => ['NAME' => 'Расположение иконки', 'TYPE' => 'SELECT', 'DEFAULT' => 'left', 'OPTIONS' => ['left' => 'Слева', 'right' => 'Справа']],
            // Общие настройки блока (стили)
            'BP' => ['NAME' => 'Брейкпоинты блока', 'TYPE' => 'SB'],
            'MAR' => ['NAME' => 'Отступы (m)', 'TYPE' => 'SB'],
            'PAD' => ['NAME' => 'Внутренние отступы (p)', 'TYPE' => 'SB'],
            'RADIUS' => ['NAME' => 'Скругления (rounded)', 'TYPE' => 'SB'],
            'BORDER' => ['NAME' => 'Границы', 'TYPE' => 'SB'],
            'GAP' => ['NAME' => 'Gap (в единицах)', 'TYPE' => 'SB'],
            'ALIGN' => ['NAME' => 'Выравнивание', 'TYPE' => 'SB'],
            'BORDER_STYLE' => ['NAME' => 'Стиль границы', 'TYPE' => 'SB'],
            'BORDER_COLOR' => ['NAME' => 'Цвет границы', 'TYPE' => 'SB'],

            'BLOCK_CLASS' => ['NAME' => 'Классы блока (awz-editor-block)', 'TYPE' => 'STRING'],
            'BG' => ['NAME' => 'Цвет фона блока (awz-editor-block)', 'TYPE' => 'SB'],
            'WRAP_CLASS' => ['NAME' => 'Классы контента (awz-editor-text)', 'TYPE' => 'STRING'],
            'WRAP_BG' => ['NAME' => 'Фон блока (awz-editor-text)', 'TYPE' => 'STRING'],
        ];
    }

    /**
     * HTML-разметка блока: куда применяется каждый параметр
     */
    public static function getMarkupDoc(): string
    {
        return <<<'HTML'
<!-- обертка блока (awz-editor-block): MAR/PAD/RADIUS/BORDER/LAY/ALIGN/FONT блока, BLOCK_CLASS -->
<div class="awz-editor-alert {BLOCK_CLASS} {токены блока}">
  <div class="{WRAP_CLASS}" style="background:{WRAP_BG}">
    <!-- плашка: тип TYPE (awz-edt-alert-<type>), панель стилей поля default (фон/рамка/радиус/отступы), BG/COLOR поля default -->
    <div class="awz-edt-alert awz-edt-alert-{TYPE} awz-edt-d-flex awz-edt-gap-3 awz-edt-align-items-{ICON_POS=='right'?end:start} {MAR|PAD|RADIUS|BORDER поля default}" data-prop="default">
      <!-- иконка ICON: панель стилей поля ICON (ICON_* -> awz-edt-*), ICON_BG, ICON_COLOR -->
      <span class="awz-editor-alert-ico awz-edt-d-inline-flex" data-prop="ICON">{ICON}</span>
      <!-- TITLE: панель стилей поля TITLE (TITLE_* -> awz-edt-*), TITLE_COLOR, TITLE_BG -->
      <div class="awz-editor-alert-title {TITLE_*}" data-prop="TITLE">{TITLE}</div>
      <!-- CONTENT: панель стилей поля CONTENT (CONTENT_* -> awz-edt-*), CONTENT_COLOR, CONTENT_BG -->
      <div class="awz-editor-alert-text {CONTENT_*}" data-prop="CONTENT">{CONTENT}</div>
    </div>
  </div>
</div>
HTML;
    }

    /** Каскад стилей блока рендерится самим блоком (без внешней обертки шаблона) */
    public function handlesWrapClass(): bool
    {
        return true;
    }

    /** Не в основных полях формы - рендерится через SB-виджеты */
    protected function canFieldStyles(string $code): bool
    {
        return !in_array($code, self::SB_CODES, true) && !in_array($code, self::NO_STYLES, true);
    }

    public function getEditFieldHtml(string $code, array $field): string
    {
        if (in_array($code, self::SB_CODES, true)) {
            switch ($code) {
                case 'BP':
                    return '<div class="awz-field-wrap"><div class="awz-field">'
                        .'<div class="awz-field-head"><label>Брейкпоинты блока</label>'
                        .'<a href="#" class="awz-field-styles-link">Стили</a></div>'
                        .$this->sbStylesPanel('', 'Стили', true)
                        .'</div></div>';
                case 'BLOCK_CLASS':
                    return '<div class="awz-sb-row" style="align-items:flex-end">'.$this->renderSbControl($code);
                case 'BG':
                case 'WRAP_CLASS':
                    return $this->renderSbControl($code);
                case 'WRAP_BG':
                    return $this->renderSbControl($code).'</div>';
                default:
                    return '';
            }
        }
        if ($code === 'ICON_POS') {
            return $this->renderSbControl($code);
        }
        if ($code === 'ICON') {
            return $this->getIconFieldHtml($field);
        }
        if ($code === 'TYPE') {
            return $this->getTypeFieldHtml($field);
        }
        return parent::getEditFieldHtml($code, $field);
    }

    /** Поле «Тип сообщения» - кнопки-пресеты цветов Bootstrap alert */
    protected function getTypeFieldHtml(array $field): string
    {
        $cur = (string)$this->getParam('TYPE', 'info');
        $types = [
            'primary' => ['#084298', '#cfe2ff', '#b6d4fe'],
            'success' => ['#0f5132', '#d1e7dd', '#badbcc'],
            'info' => ['#055160', '#cff4fc', '#b6effb'],
            'warning' => ['#664d03', '#fff3cd', '#ffecb5'],
            'danger' => ['#842029', '#f8d7da', '#f5c2c7'],
            'light' => ['#636464', '#fefefe', '#fdfdfe'],
            'dark' => ['#141619', '#d3d3d4', '#bcbebf'],
        ];
        $names = ['primary' => 'Основное', 'success' => 'Успех', 'info' => 'Информация', 'warning' => 'Предупреждение', 'danger' => 'Опасность', 'light' => 'Светлое', 'dark' => 'Тёмное'];
        $btns = '';
        foreach ($types as $key => $c) {
            $active = $key === $cur;
            $btns .= '<button type="button" data-type="'.$key.'" title="'.htmlspecialcharsbx($names[$key]).'"'
                .' style="cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:4px;padding:6px 10px;'
                .'border:1px solid '.($active ? '#2f6db5' : '#d5dbe3').';border-radius:6px;background:'
                .($active ? '#eef4fb' : '#fff').';color:#3a4653;font-size:11px">'
                .'<span style="display:block;width:28px;height:16px;border-radius:3px;border:1px solid '.$c[2].';background:'.$c[1].'"></span>'
                .'<span>'.htmlspecialcharsbx($names[$key]).'</span>'
                .'</button>';
        }
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Тип сообщения')).'</label></div>'
            .'<div id="awzAlertType" style="display:flex;gap:6px;flex-wrap:wrap">'.$btns.'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="TYPE" id="awzAlertTypeVal" value="'.htmlspecialcharsbx($cur).'">'
            .'<script>
(function(){
    var box = document.getElementById("awzAlertType");
    if (box && !box.__awzInit) {
        box.__awzInit = 1;
        box.addEventListener("click", function(e){
            var b = e.target && e.target.closest ? e.target.closest("button[data-type]") : null;
            if (!b) return;
            var v = document.getElementById("awzAlertTypeVal");
            if (v) v.value = b.getAttribute("data-type");
            box.querySelectorAll("button[data-type]").forEach(function(x){
                x.style.borderColor = x === b ? "#2f6db5" : "#d5dbe3";
                x.style.background = x === b ? "#eef4fb" : "#fff";
            });
        });
    }
})();
</script>'
            .'</div></div>';
    }

    /** Поле иконки: HTML-код + панель стилей иконки (ICON_*) */
    protected function getIconFieldHtml(array $field): string
    {
        $icon = (string)$this->getParam('ICON', '');
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Иконка')).'</label>'
            .'<a href="#" class="awz-field-styles-link">стили</a></div>'
            .$this->sbStylesPanel('ICON', 'Иконка')
            .'<textarea class="awz-editor-input" data-field="ICON" placeholder="&lt;i class=&quot;fas fa-circle-info&quot;&gt;&lt;/i&gt; либо &lt;svg&gt;...&lt;/svg&gt;" style="width:100%;min-height:70px;resize:vertical;box-sizing:border-box;padding:8px 10px;border:1px solid #d5dbe3;border-radius:4px;font:13px/1.4 monospace">'.htmlspecialcharsbx($icon).'</textarea>'
            .'</div></div>';
    }

    public function getViewHtml(): string
    {
        $title = trim((string)$this->getParam('TITLE', ''));
        $text = trim((string)$this->getParam('CONTENT', ''));
        $icon = trim((string)$this->getParam('ICON', ''));
        $type = (string)$this->getParam('TYPE', 'info');
        $allowedTypes = ['primary', 'success', 'info', 'warning', 'danger', 'light', 'dark'];
        if (!in_array($type, $allowedTypes, true)) $type = 'info';
        if ($title === '' && $text === '' && $icon === '') return '';

        $iconPos = (string)$this->getParam('ICON_POS', 'left');
        if ($iconPos !== 'right') $iconPos = 'left';

        // стили блока (корневая обёртка): MAR/PAD/RADIUS/BORDER/LAY/ALIGN/FONT
        $blockTokens = [];
        foreach ($this->sbSpacingTokens('PAD', 'pad', 'PADDING') as $token) $blockTokens[] = $token;
        foreach ($this->sbSpacingTokens('MAR', 'mar', 'MARGIN') as $token) $blockTokens[] = $token;
        foreach ($this->sbFieldDecorTokens('', true) as $token) $blockTokens[] = $token;
        foreach ($this->sbFontTokens() as $token) $blockTokens[] = $token;
        [$blockBorderTokens, $blockBorderStyle] = $this->sbFieldBorderStyleParts('', true);
        foreach ($blockBorderTokens as $token) $blockTokens[] = $token;
        [$blockAlignTokens, $blockAlignStyle] = $this->sbFieldAlignParts('', true);
        foreach ($blockAlignTokens as $token) $blockTokens[] = $token;
        foreach ($this->sbLayoutTokens('LAY') as $token) $blockTokens[] = $token;

        $blockCls = ['awz-editor-alert'];
        $blockClassExtra = trim((string)$this->getParam('BLOCK_CLASS', ''));
        if ($blockClassExtra !== '') $blockCls[] = $blockClassExtra;
        foreach ($blockTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $blockCls[] = $c;
        }
        $blockBg = trim((string)$this->getParam('BG', ''));
        $blockStyle = ($blockBg !== '' ? 'background:'.htmlspecialcharsbx($blockBg).';' : '').$blockBorderStyle.$blockAlignStyle;
        $blockStyleAttr = $blockStyle !== '' ? ' style="'.$blockStyle.'"' : '';

        // обёртка контента (awz-editor-text): WRAP_CLASS / WRAP_BG
        $wrapCls = trim((string)$this->getParam('WRAP_CLASS', ''));
        $wrapBg = trim((string)$this->getParam('WRAP_BG', ''));
        $wrapStyleAttr = $wrapBg !== '' ? ' style="background:'.htmlspecialcharsbx($wrapBg).';"' : '';

        // плашка (поле default): стили поля default + тип TYPE
        $plaqueTokens = array_merge(
            $this->sbSpacingTokens('PAD', 'pad', 'PADDING'),
            $this->sbSpacingTokens('MAR', 'mar', 'MARGIN'),
            $this->sbFieldDecorTokens('', true),
            $this->sbFieldBorderStyleParts('', true)[0]
        );
        $plaqueCls = ['awz-edt-alert', 'awz-edt-alert-'.$type, 'awz-edt-d-flex', 'awz-edt-gap-3', 'awz-edt-align-items'.($iconPos === 'right' ? '-end' : '-start')];
        foreach ($plaqueTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $plaqueCls[] = $c;
        }
        // фон/цвет текста плашки из панели стилей поля default (BG/COLOR) - перекрывает тип
        $plaqueBg = trim((string)$this->getParam('BG', ''));
        $plaqueColor = $this->sbFieldColor('');
        $plaqueStyle = ($plaqueBg !== '' ? 'background:'.htmlspecialcharsbx($plaqueBg).';' : '')
            .($plaqueColor !== '' ? 'color:'.htmlspecialcharsbx($plaqueColor).';' : '');
        $plaqueStyleAttr = $plaqueStyle !== '' ? ' style="'.$plaqueStyle.'"' : '';

        // иконка (ICON_*)
        $iconTokens = $this->sbFieldWrapTokens('ICON', true);
        $iconCls = ['awz-editor-alert-ico', 'awz-edt-d-inline-flex', 'awz-edt-align-items-start'];
        foreach ($iconTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $iconCls[] = $c;
        }
        $iconStyleAttr = $this->sbFieldWrapStyle('ICON', $this->sbFieldBgCss('ICON'), true);
        if (!$this->sbHasSpacing(['ICON_MAR', 'ICON_PAD'])) $iconCls[] = 'awz-edt-flex-shrink-0';
        $iconHtml = $icon !== ''
            ? '<span class="'.htmlspecialcharsbx(trim(implode(' ', $iconCls))).'"'.$this->awzPropAttr('ICON').$iconStyleAttr.'>'.$this->renderIconHtml($icon).'</span>'
            : '';


        // заголовок (TITLE) - основной текст сообщения; в шаблоне это блок div, не заголовок
        $titleTokens = $this->sbFieldWrapTokens('TITLE', true);
        $titleCls = ['awz-editor-alert-title'];
        $titleCls = array_merge($titleCls, $this->sbFontClasses('TITLE', [
            'size' => ['awz-edt-font-14', 'awz-edt-font-lg-16'],
            'weight' => ['awz-edt-fw-semibold'],
        ]));
        foreach ($titleTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $titleCls[] = $c;
        }
        $titleHtml = $title !== ''
            ? '<div class="'.htmlspecialcharsbx(trim(implode(' ', array_filter($titleCls)))).'"'.$this->awzPropAttr('TITLE').$this->sbFieldWrapStyle('TITLE', $this->sbFieldBgCss('TITLE'), true).'>'.nl2br(htmlspecialcharsbx($title)).'</div>'
            : '';

        // дополнительный текст (CONTENT)
        $textTokens = $this->sbFieldWrapTokens('CONTENT', true);
        $textCls = ['awz-editor-alert-text'];
        $textCls = array_merge($textCls, $this->sbFontClasses('CONTENT', [
            'size' => ['awz-edt-font-14', 'awz-edt-font-lg-16'],
        ]));
        foreach ($textTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $textCls[] = $c;
        }
        $textHtml = $text !== ''
            ? '<div class="'.htmlspecialcharsbx(trim(implode(' ', array_filter($textCls)))).'"'.$this->awzPropAttr('CONTENT').$this->sbFieldWrapStyle('CONTENT', $this->sbFieldBgCss('CONTENT'), true).'>'.nl2br(htmlspecialcharsbx($text)).'</div>'
            : '';

        $bodyHtml = ($titleHtml !== '' || $textHtml !== '')
            ? '<div class="awz-editor-alert-body">'.$titleHtml.$textHtml.'</div>'
            : '';

        $plaqueHtml = '<div class="'.htmlspecialcharsbx(trim(implode(' ', $plaqueCls))).'"'.$this->awzPropAttr('default').$plaqueStyleAttr.'>'
            .($iconPos === 'right' ? $bodyHtml.$iconHtml : $iconHtml.$bodyHtml)
            .'</div>';
        $blockHtml = $plaqueHtml;
        if ($wrapCls !== '' || $wrapBg !== '') {
            $blockHtml = '<div class="'.htmlspecialcharsbx($wrapCls).'"'.$wrapStyleAttr.'>'.$blockHtml.'</div>';
        }
        $blockHtml = '<div class="'.htmlspecialcharsbx(trim(implode(' ', $blockCls))).'"'.$this->awzIdAttr().$blockStyleAttr.'>'
            .$blockHtml
            .'</div>';
        return $blockHtml.'<style>'
            .'.awz-editor-alert .awz-editor-alert-ico{line-height:1;font-size:1.15em}'
            .'.awz-editor-alert .awz-editor-alert-ico > i,.awz-editor-alert .awz-editor-alert-ico > svg{line-height:1}'
            .'.awz-editor-alert .awz-editor-alert-ico > span{min-width:40px}'
            .'.awz-editor-alert .awz-editor-alert-body{flex:1 1 auto;min-width:0}'
            .'.awz-editor-alert .awz-editor-alert-title{color:inherit}'
            .'.awz-editor-alert .awz-editor-alert-text{color:inherit}'
            .'.awz-editor-alert .awz-editor-alert-title + .awz-editor-alert-text{margin-top:.25rem}'
            .'</style>';
    }

    /** Есть ли у поля/блока заданные отступы (MAR/PAD) - чтобы не дублировать дефолтные */
    protected function sbHasSpacing(array $codes): bool
    {
        foreach ($codes as $spacingCode) {
            foreach ($this->sbStateArr($spacingCode) as $bpState) {
                $flat = is_array($bpState) ? implode('', $bpState) : (string)$bpState;
                if ($flat !== '' && $flat !== '0') return true;
            }
        }
        return false;
    }
}
