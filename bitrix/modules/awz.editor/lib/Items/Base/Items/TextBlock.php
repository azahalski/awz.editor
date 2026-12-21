<?php
namespace Awz\Editor\Items\Base\Items;

use Awz\Editor\ItemBase;
use Bitrix\Main\Web\Json;

class TextBlock extends ItemBase
{
    /** Коды настроек, рендеримые суперблок-виджетами */
    protected const SB_CODES = ['BP', 'ALIGN', 'GRID', 'GRID_W', 'GRID_CUSTOM', 'PAD', 'MAR', 'GAP', 'RADIUS', 'BORDER', 'LAY', 'ORDER', 'BLOCK_CLASS', 'BG', 'WRAP_CLASS', 'WRAP_BG'];

    /** Брейкпоинты виджетов (def = все устройства) */
    protected const SB_BPS = ['def', 'sm', 'md', 'lg', 'xl'];

    /** Допустимые классы радиуса (Bootstrap 5) */
    protected const SB_RADIUS = [
        '', 'rounded-1', 'rounded-2', 'rounded-3', 'rounded-4', 'rounded-5', 'rounded-circle', 'rounded-pill',
    ];

    public static function getTitle(): string
    {
        return 'Текстовый блок';
    }

    public static function getDescription(): string
    {
        return 'Блок с текстовым контентом';
    }

    /** У заголовка есть выбор тега (TITLE_TAG) */
    protected function useTitleTag(): bool
    {
        return true;
    }

    /**
     * SVG-схема блока для палитры выбора
     */
    public static function getSvg(): string
    {
        return '<svg viewBox="0 0 120 70" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="118" height="68" rx="6" fill="#fff" stroke="#ccd3dc"/><rect x="10" y="12" width="100" height="8" rx="3" fill="#dde3ea"/><rect x="10" y="28" width="100" height="4" rx="2" fill="#e7ebf0"/><rect x="10" y="37" width="80" height="4" rx="2" fill="#e7ebf0"/><rect x="10" y="46" width="90" height="4" rx="2" fill="#e7ebf0"/></svg>';
    }

    /**
     * HTML-разметка блока: куда применяется каждый параметр
     */
    public static function getMarkupDoc(): string
    {
        return <<<'HTML'
<!-- обертка блока -->
<div class="awz-editor-block {BLOCK_CLASS} {MAR|PAD|LAY|ALIGN|FONT блока - awz-edt-*}" style="background:{BG};border:{BORDER_STYLE}:{BORDER_COLOR}">
  <!-- контент блока -->
  <div class="awz-editor-text {WRAP_CLASS} {токены обёртки}" style="background:{WRAP_BG}">
    <!-- поле TITLE: тег из TITLE_TAG; все параметры TITLE_* из панели «Стили» поля
         (TITLE_MAR/PAD, TITLE_LAY, TITLE_RADIUS/BORDER/GAP, TITLE_ALIGN, TITLE_FONT_SIZE/LH/WEIGHT/STYLE/TRANSFORM,
         цвет TITLE_COLOR, фон TITLE_BG, свой класс TITLE_CLASS) -->
    <h2 class="awz-editor-text-title {TITLE_* -> классы awz-edt-*}" style="color:{TITLE_COLOR};background:{TITLE_BG}">{TITLE}</h2>
    <!-- поле CONTENT: все параметры CONTENT_* аналогично TITLE_* -->
    <div class="awz-editor-text-content {CONTENT_* -> классы awz-edt-*}" style="color:{CONTENT_COLOR};background:{CONTENT_BG}">{CONTENT html|text}</div>
  </div>
  <!-- сетка GRID/GRID_W/ORDER/GAP: колонки col-{bp}-{n}/order-{bp}-{n} + gap классы вокруг полей -->
</div>
HTML;
    }

    /** Пресет: заголовок и текст по умолчанию (детальный текст) */
    public static function getPreset(): array
    {
        return [
            'params' => ['TITLE' => 'Заголовок блока'],
            'content' => '<p>Текст блока. Замените на свой — кликом по тексту на странице или в настройках блока.</p>',
        ];
    }

    public static function getSettingsConfig(): array
    {
        return [
            'TITLE' => ['NAME' => 'Заголовок', 'TYPE' => 'STRING'],
            'CONTENT' => ['NAME' => 'Текст', 'TYPE' => 'HTML'],
            'BP' => ['NAME' => 'Устройства', 'TYPE' => 'SB'],
            'MAR' => ['NAME' => 'Отступы (m)', 'TYPE' => 'SB'],
            'PAD' => ['NAME' => 'Отступы внутри (p)', 'TYPE' => 'SB'],
            'RADIUS' => ['NAME' => 'Радиус (rounded)', 'TYPE' => 'SB'],
            'BORDER' => ['NAME' => 'Рамка', 'TYPE' => 'SB'],
            'GAP' => ['NAME' => 'Gap (в сетке)', 'TYPE' => 'SB'],
            'LAY' => ['NAME' => 'Расположение', 'TYPE' => 'SB'],
            'ALIGN' => [
                'NAME' => 'Выравнивание', 'TYPE' => 'SELECT', 'DEFAULT' => 'left',
                'OPTIONS' => [
                    'left' => 'По левому краю',
                    'center' => 'По центру',
                    'right' => 'По правому краю',
                    'justify' => 'По ширине',
                ],
            ],
            'GRID' => [
                'NAME' => 'Сетка (Bootstrap 5)', 'TYPE' => 'SELECT', 'DEFAULT' => '',
                'OPTIONS' => [
                    '' => 'Без сетки (заголовок, текст друг под другом)',
                    'rows' => '2 строки (заголовок сверху, текст снизу)',
                    'cols' => '2 колонки (заголовок слева, текст справа)',
                    '4-8' => '2 колонки 4/8 (col-12 col-md-6 col-lg-4)',
                    '8-4' => '2 колонки 8/4 (col-12 col-md-6 col-lg-8)',
                    '5-7' => '2 колонки 5/7 (col-12 col-md-6 col-lg-5)',
                    '7-5' => '2 колонки 7/5 (col-12 col-md-6 col-lg-7)',
                ],
            ],
            'ORDER' => ['NAME' => 'Порядок (в сетке)', 'TYPE' => 'SB'],

            'GRID_W' => ['NAME' => 'Ширина колонок', 'TYPE' => 'SB'],
            'GRID_CUSTOM' => ['NAME' => 'Своя сетка (классы колонок через запятую)', 'TYPE' => 'SB'],

            'BLOCK_CLASS' => ['NAME' => 'Классы блока (awz-editor-block)', 'TYPE' => 'STRING'],
            'BG' => ['NAME' => 'Фон блока (awz-editor-block)', 'TYPE' => 'SB'],
            'WRAP_CLASS' => ['NAME' => 'Классы контента (awz-editor-text)', 'TYPE' => 'STRING'],
            'WRAP_BG' => ['NAME' => 'Фон блока (awz-editor-text)', 'TYPE' => 'SB'],
        ];
    }

    /**
     * Значение поля CONTENT - детальный текст элемента ИБ
     */
    public function getSettingValue(string $code): string
    {
        if ($code === 'CONTENT') {
            return (string)($this->getRaw()['DETAIL_TEXT'] ?? '');
        }
        return parent::getSettingValue($code);
    }

    /** Текстовый блок сам накладывает WRAP_CLASS на контент */
    public function handlesWrapClass(): bool
    {
        return true;
    }

    /**
     * Суперблок-виджеты для настроек оформления (контроллер рендерит через класс блока)
     */
    public function getEditFieldHtml(string $code, array $field): string
    {
        if (in_array($code, self::SB_CODES, true)) {
            switch ($code) {
                case 'BP':
                    // стили блока - тот же компонент, что у полей: скрыты до клика по «стили»
                    return '<div class="awz-field-wrap"><div class="awz-field">'
                        .'<div class="awz-field-head"><label>Оформление блока</label>'
                        .'<a href="#" class="awz-field-styles-link">стили</a></div>'
                        .$this->sbStylesPanel('', 'блока', false)
                        .'</div></div>';
                case 'GRID':
                    // общие настройки блока - всегда открыты
                    return '<div class="awz-sb-panel">'.$this->renderSbControl($code);
                case 'GRID_W':
                case 'GRID_CUSTOM':
                    return $this->renderSbControl($code);
                case 'BLOCK_CLASS':
                    // четыре опции в колонку: классы блока / фон / классы и фон контента
                    return '<div class="awz-sb-row" style="align-items:flex-end">'.$this->renderSbControl($code);
                case 'BG':
                case 'WRAP_CLASS':
                    return $this->renderSbControl($code);
                case 'WRAP_BG':
                    return $this->renderSbControl($code).'</div>';
                case 'ORDER':
                    return $this->renderSbControl($code).'</div>';
                default:
                    // остальные стили уже внутри панели (BP) - отдельного вывода не требуют
                    return '';
            }
        }
        return parent::getEditFieldHtml($code, $field);
    }

    /** Под полями - свой класс (у заголовка рядом с тегом, у текста под редактором) */
    protected function sbFieldAfterWidget(string $code): string
    {
        if ($code === 'TITLE') {
            $assets = self::sbAssets();
            $titleClass = (string)$this->getParam('TITLE_CLASS', '');
            return $assets.'<div class="awz-sb-row">'
                .$this->renderSbControl('TITLE_TAG')
                .'<div class="awz-sb awz-sb-col-right">'
                .'<div class="awz-sb-label">Свой класс</div>'
                .'<input type="text" class="awz-editor-input awz-sb-class" data-field="TITLE_CLASS" value="'.htmlspecialcharsbx($titleClass).'">'
                .'</div>'
                .'</div>';
        }
        if ($code === 'CONTENT') {
            $assets = self::sbAssets();
            $contentClass = (string)$this->getParam('CONTENT_CLASS', '');
            return $assets.'<div class="awz-sb-row">'
                .'<div class="awz-sb awz-sb-col-right">'
                .'<div class="awz-sb-label">Свой класс</div>'
                .'<input type="text" class="awz-editor-input awz-sb-class" data-field="CONTENT_CLASS" value="'.htmlspecialcharsbx($contentClass).'">'
                .'</div>'
                .'</div>';
        }
        return '';
    }



    public function getViewHtml(): string
    {
        $raw = $this->getRaw();
        $content = (string)($raw['DETAIL_TEXT'] ?? '');
        if ($content === '') {
            // легаси: контент сохранялся в PARAMS JSON
            $content = (string)$this->getParam('CONTENT', '');
        }
        $title = (string)$this->getParam('TITLE', '');

        $tag = (string)$this->getParam('TITLE_TAG', 'h2');
        if (!in_array($tag, ['h1', 'h2', 'h3', 'h4', 'p', 'b'], true)) {
            $tag = 'h2';
        }

        // суперблок: система классов (в админке всегда awz-edt-*, на сайте - по компоненту)
        $edt = $this->useEdtMode();

        // токены утилит
        $tokens = [];
        foreach ($this->sbSpacingTokens('PAD', 'pad', 'PADDING') as $token) $tokens[] = $token;
        foreach ($this->sbSpacingTokens('MAR', 'mar', 'MARGIN') as $token) $tokens[] = $token;

        // радиус/рамка: каскад по брейкпоинтам (в BS-режиме - только значение def)
        $radiusState = $this->sbStateArr('RADIUS');
        $borderState = $this->sbStateArr('BORDER');
        $radiusCur = '';
        $borderCur = '';
        foreach (self::SB_BPS as $bp) {
            $rv = (string)($radiusState[$bp] ?? '');
            if ($rv !== '') $radiusCur = $rv;
            if ($radiusCur !== '' && $radiusCur !== 'rounded-0') {
                $tokens[] = $edt ? 'radius:'.$bp.':'.$radiusCur : 'radius:def:'.$radiusCur;
            }
            $bv = (string)($borderState[$bp] ?? '');
            if ($bv !== '') $borderCur = $bv;
            if ($borderCur !== '' && $borderCur !== 'border-0') {
                $tokens[] = $edt ? 'border:'.$bp.':'.substr($borderCur, 7) : 'border:def:'.substr($borderCur, 7);
            }
        }
        // стиль/цвет рамки (токены в awz-edt-*, inline в BS) - после токенов ширины
        [$blockBorderSTokens, $blockBorderStyle] = $this->sbFieldBorderStyleParts('', $edt);
        foreach ($blockBorderSTokens as $token) $tokens[] = $token;

        // выравнивание: только явно выбранные значения (каскад по табам); сплошные 'left' - мусор по умолчанию
        $alignState = $this->sbCleanAlignState('ALIGN');
        $justifyInline = false;
        foreach (self::SB_BPS as $bp) {
            $v = (string)($alignState[$bp] ?? '');
            if ($v === '') continue;
            $mode = ['left' => 'start', 'right' => 'end'][$v] ?? $v;
            if (!$edt && $mode === 'justify') {
                // в BS5 нет text-justify: def - inline style, bp - fallback на start
                if ($bp === 'def') {
                    $justifyInline = true;
                } else {
                    $tokens[] = 'align:'.$bp.':start';
                }
                continue;
            }
            $tokens[] = 'align:'.$bp.':'.$mode;
        }

        // расположение блока: display + flex-свойства (единый виджет, каскад по табам)
        foreach ($this->sbLayoutTokens('LAY') as $token) $tokens[] = $token;

        // классы обертки из токенов (система классов - по компоненту)
        $wrap = ['awz-editor-text'];
        foreach ($tokens as $token) {
            $class = $this->sbTokenClass($token, $edt);
            if ($class !== '') $wrap[] = $class;
        }
        // свой класс контента (awz-editor-text)
        $wrapClsExtra = trim((string)$this->getParam('WRAP_CLASS', ''));
        $wrapClass = trim(implode(' ', $wrap).($wrapClsExtra !== '' ? ' '.$wrapClsExtra : ''));
        $alignStyle = (!$edt && $justifyInline) ? ' style="text-align: justify"' : '';
        // фон контента (awz-editor-text)
        $wrapBg = trim((string)$this->getParam('WRAP_BG', ''));
        $wrapBgStyle = $wrapBg !== '' ? 'background:'.htmlspecialcharsbx($wrapBg).';' : '';
        // здесь - только стиль/цвет рамки в BS-режиме
        $blockCss = $blockBorderStyle;
        $blockStyle = $blockCss !== '' ? ' style="'.$blockCss.'"' : '';

        // единая обёртка полей: все токены панели «Стили» (отступы, расположение,
        // decor, рамка, выравнивание, шрифт) - гарантированное применение всех параметров
        $titleFieldTokens = $this->sbFieldWrapTokens('TITLE', $edt);
        $contentFieldTokens = $this->sbFieldWrapTokens('CONTENT', $edt);
        foreach ($titleFieldTokens as $token) $tokens[] = $token;
        foreach ($contentFieldTokens as $token) $tokens[] = $token;
        $titleFieldCls = $this->sbFieldWrapCls($titleFieldTokens, $edt);
        $contentFieldCls = $this->sbFieldWrapCls($contentFieldTokens, $edt);

        // фон полей (произвольное значение background) + inline-стили панели «Стили»
        $titleBg = (string)$this->getParam('TITLE_BG', '');
        $contentBg = (string)$this->getParam('CONTENT_BG', '');
        $titleStyle = $this->sbFieldWrapStyle('TITLE', $titleBg !== '' ? 'background:'.htmlspecialcharsbx($titleBg).';' : '', $edt);
        $contentStyle = $this->sbFieldWrapStyle('CONTENT', $contentBg !== '' ? 'background:'.htmlspecialcharsbx($contentBg).';' : '', $edt);

        // свой класс заголовка
        $titleCustomCls = trim((string)$this->getParam('TITLE_CLASS', ''));
        $titleHtml = $title !== ''
            ? '<'.$tag.' class="awz-editor-text-title'.($titleFieldCls !== '' ? ' '.$titleFieldCls : '').($titleCustomCls !== '' ? ' '.$titleCustomCls : '').'"'.$this->awzPropAttr('TITLE').$titleStyle.'>'.htmlspecialcharsbx($title).'</'.$tag.'>'
            : '';
        // свой класс контента (элемент текста)
        $contentCustomCls = trim((string)$this->getParam('CONTENT_CLASS', ''));
        $contentHtml = '';
        if ($content !== '') {
            $textType = (string)($raw['DETAIL_TEXT_TYPE'] ?? 'html');
            $contentHtml = '<div class="awz-editor-text-content'.($contentFieldCls !== '' ? ' '.$contentFieldCls : '').($contentCustomCls !== '' ? ' '.$contentCustomCls : '').'"'.$this->awzPropAttr('CONTENT').$contentStyle.'>'
                .($textType === 'text' ? nl2br(htmlspecialcharsbx($content)) : $content)
                .'</div>';
        }

        // сетка: каскад по брейкпоинтам + order + gap
        $gridState = $this->sbStateArr('GRID');
        $gridWState = $this->sbStateArr('GRID_W');
        $orderState = $this->sbStateArr('ORDER');
        $gapState = $this->sbStateArr('GAP');
        $gridCur = '';
        $orderCur = '';
        $anyGrid = false;
        $cell1 = [];
        $cell2 = [];
        $gapCls = '';
        $customApplied = false;
        // свои классы колонок применяются при любой выбранной сетке, если заполнены
        $sGridCustom = trim((string)$this->getParam('GRID_CUSTOM', ''));
        foreach (self::SB_BPS as $bp) {
            $gv = (string)($gridState[$bp] ?? '');
            if ($gv !== '') $gridCur = $gv;
            if ($gridCur !== '') {
                $anyGrid = true;
                // свои классы колонок заданы строкой через запятую (1-я, 2-я) - перекрывают сетку
                if ($sGridCustom !== '') {
                    if (!$customApplied) {
                        $customApplied = true;
                        $arCustom = array_map('trim', explode(',', $sGridCustom));
                        $c1 = (string)($arCustom[0] ?? '');
                        $c2 = (string)($arCustom[1] ?? $c1);
                        if ($c1 !== '') $cell1[] = $c1;
                        if ($c2 !== '') $cell2[] = $c2;
                    }
                } else {
                    // классы сетки - только когда сетка выбрана; ширина - из индивидуальных настроек, иначе по карточке
                    // сплит-варианты сетки "N-M": ширины колонок def/sm - 12, md - 6, lg/xl - N/M
                    $gridSplit = null;
                    if (preg_match('/^(\d{1,2})-(\d{1,2})$/', (string)$gridCur, $sm2)) {
                        $gridSplit = [(int)$sm2[1], (int)$sm2[2]];
                    }
                    $gw = (string)($gridWState[$bp] ?? '');
                    if (preg_match('/^(?:[1-9]|1[0-2])$/', $gw)) {
                        $w1 = $w2 = (int)$gw;
                    } elseif ($gridSplit !== null) {
                        $w1 = $w2 = 12;
                        if ($bp === 'md') $w1 = $w2 = 6;
                        elseif ($bp === 'lg' || $bp === 'xl') { $w1 = $gridSplit[0]; $w2 = $gridSplit[1]; }
                    } else {
                        $w1 = $w2 = ($gridCur === 'cols' ? 6 : 12);
                    }
                    $tokens[] = 'col:'.$bp.':'.$w1;
                    $cell1[] = $this->sbTokenClass('col:'.$bp.':'.$w1, $edt);
                    $tokens[] = 'col:'.$bp.':'.$w2;
                    $cell2[] = $this->sbTokenClass('col:'.$bp.':'.$w2, $edt);
                    $ov = (string)($orderState[$bp] ?? '');
                    if ($ov !== '') $orderCur = $ov;
                    if ($orderCur === 'text') {
                        $tokens[] = 'order:'.$bp.':first';
                        $cell2[] = $this->sbTokenClass('order:'.$bp.':first', $edt);
                        $tokens[] = 'order:'.$bp.':last';
                        $cell1[] = $this->sbTokenClass('order:'.$bp.':last', $edt);
                    }
                }
            }
            // gap - только явно выбранные значения, без каскадного дублирования по табам
            $gn = (string)($gapState[$bp] ?? '');
            if ($gn !== '') {
                $tokens[] = 'gap:'.$bp.':'.$gn;
                $gapCls = trim($gapCls.' '.$this->sbTokenClass('gap:'.$bp.':'.$gn, $edt));
            }
        }

        if ($anyGrid) {
            // CSS строки сетки (.awz-edt-row) генерируется только при наличии токена 'row'
            $tokens[] = 'row';
        }

        if ($anyGrid && $titleHtml !== '' && $contentHtml !== '') {
            // без gap - просто .row (у Bootstrap свой дефолтный гаттер 1.5rem)
            $rowClass = trim(($edt ? 'awz-edt-row' : 'row').' '.$gapCls);
            return ($edt ? $this->sbCss($tokens) : '')
                .'<div class="'.$wrapClass.'"'.$this->awzIdAttr().$this->awzPropAttr('default').$alignStyle.$blockStyle.'><div class="'.$rowClass.'">'
                .'<div class="'.implode(' ', $cell1).'">'.$titleHtml.'</div>'
                .'<div class="'.implode(' ', $cell2).'">'.$contentHtml.'</div>'
                .'</div></div>';
        }
        return ($edt ? $this->sbCss($tokens) : '')
            .'<div class="'.$wrapClass.'"'.$this->awzIdAttr().$this->awzPropAttr('default').$alignStyle.$blockStyle.'>'.$titleHtml.$contentHtml.'</div>';
    }

    public function renderEdit(): string
    {
        // детальный текст элемента ИБ (все поля доступны в getRaw() после load())
        $element = parent::load($this->getId());
        $detailText = '';
        if ($element && (int)$element->getId() === $this->getId()) {
            $detailText = (string)($element->getRaw()['DETAIL_TEXT'] ?? '');
        }

        $id = 'awz_editor_html_'.$this->getId();
        $result = '<div class="awz-editor-field">';
        $result .= '<label>Текст</label>';
        ob_start();
        if (\Bitrix\Main\Loader::includeModule('fileman')) {
            $editor = new \CHTMLEditor;
            $editor->Show([
                'name' => 'PARAMS[CONTENT]',
                'id' => $id,
                'width' => '100%',
                'height' => 350,
                'content' => $detailText,
                'bAllowPhp' => false,
                'limitPhpAccess' => false,
                'showTaskbars' => false,
                'showNodeNavi' => true,
                'setFocusAfterShow' => false,
                'bbCode' => false,
            ]);
        } else {
            echo '<textarea name="PARAMS[CONTENT]" style="width:100%;height:250px">'.htmlspecialcharsbx($detailText).'</textarea>';
        }
        $result .= (string)ob_get_clean();
        $result .= '</div>';
        return $result.parent::renderEdit();
    }
}
