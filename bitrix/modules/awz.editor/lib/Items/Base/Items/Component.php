<?php
namespace Awz\Editor\Items\Base\Items;

use Awz\Editor\ItemBase;
use Bitrix\Main\Web\Json;

class Component extends ItemBase
{
    public static function getTitle(): string
    {
        return 'Компонент';
    }

    public static function getDescription(): string
    {
        return 'Вывод произвольного компонента по имени и параметрам (JSON)';
    }

    /**
     * HTML-разметка блока: куда применяется каждый параметр
     */
    public static function getMarkupDoc(): string
    {
        return <<<'HTML'
<!-- общая обертка блока (getCommonWrapHtml): MAR/PAD/RADIUS/BORDER/LAY/ALIGN/FONT блока, WRAP_BG/WRAP_CLASS -->
<div class="awz-editor-block {BLOCK_CLASS} {токены блока}" style="background:{BG}">
  <div class="awz-editor-text {WRAP_CLASS}">
    <div class="awz-editor-component-block">
      <!-- поля TITLE/SUBTITLE/CONTENT: fieldRenderParts -> sbFieldWrapTokens (MAR/PAD/LAY/RADIUS/BORDER/ALIGN/FONT_*, COLOR) -->
      <h2 class="awz-edt-font-lg-32 awz-edt-font-24 mb-3 mb-lg-4 {TITLE_* -> awz-edt-*}" style="color:{TITLE_COLOR}">{TITLE}</h2>
      <div class="awz-editor-text-content ... {SUBTITLE_*}" style="color:{SUBTITLE_COLOR}">{SUBTITLE}</div>
      <!-- битрикс-компонент: COMPONENT_NAME, TEMPLATE, стандартные параметры (getComponentParams) -->
      <?$APPLICATION->IncludeComponent(COMPONENT_NAME, TEMPLATE, PARAMS);?>
      <div class="awz-editor-text-content mt-4 {CONTENT_*}" style="color:{CONTENT_COLOR}">{CONTENT}</div>
    </div>
  </div>
</div>
HTML;
    }
    /**
     * SVG-схема блока для палитры выбора
     */
    public static function getSvg(): string
    {
        return '<svg viewBox="0 0 120 70" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="118" height="68" rx="6" fill="#fff" stroke="#ccd3dc"/><rect x="10" y="10" width="48" height="22" rx="4" fill="#dde3ea"/><rect x="62" y="10" width="48" height="22" rx="4" fill="#dde3ea"/><rect x="10" y="38" width="48" height="22" rx="4" fill="#dde3ea"/><rect x="62" y="38" width="48" height="22" rx="4" fill="#9aa7b5"/></svg>';
    }

    public static function getSettingsConfig(): array
    {
        return [
            'TITLE' => ['NAME' => 'Заголовок', 'TYPE' => 'STRING'],
            'SUBTITLE' => ['NAME' => 'Описание под заголовком', 'TYPE' => 'HTML'],
            'CONTENT' => ['NAME' => 'Описание под компонентом', 'TYPE' => 'HTML'],
            'COMPONENT' => ['NAME' => 'Компонент (например, bitrix:news.list)', 'TYPE' => 'STRING'],
            'TEMPLATE' => ['NAME' => 'Шаблон (пусто = .default)', 'TYPE' => 'STRING'],
            'PARAMS' => ['NAME' => 'Параметры компонента (JSON)', 'TYPE' => 'TEXTAREA'],

            // стили блока (как во всех блоках): панель «Брейкпоинты блока» + поля внизу формы
            'BP' => ['NAME' => 'Брейкпоинты блока', 'TYPE' => 'SB'],
            'MAR' => ['NAME' => 'Отступы (m)', 'TYPE' => 'SB'],
            'PAD' => ['NAME' => 'Отступы внутри (p)', 'TYPE' => 'SB'],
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
     * Значение поля CONTENT - детальный текст элемента ИБ (описание под компонентом)
     */
    public function getSettingValue(string $code): string
    {
        if ($code === 'CONTENT') {
            return (string)($this->getRaw()['DETAIL_TEXT'] ?? '');
        }
        if ($code === 'SUBTITLE') {
            return (string)$this->getParam('SUBTITLE', '');
        }
        return parent::getSettingValue($code);
    }

    /** Коды настроек, рендеримые суперблок-виджетами (панель «Брейкпоинты блока») */
    protected const SB_CODES = ['BP', 'MAR', 'PAD', 'RADIUS', 'BORDER', 'GAP', 'BG', 'ALIGN', 'BORDER_STYLE', 'BORDER_COLOR', 'BLOCK_CLASS', 'WRAP_CLASS', 'WRAP_BG'];

    /** Блок сам применяет WRAP_CLASS к контенту (обертка через getCommonWrapHtml) */
    public function handlesWrapClass(): bool
    {
        return true;
    }

    protected function canFieldStyles(string $code): bool
    {
        return !in_array($code, self::SB_CODES, true)
            && !in_array($code, ['COMPONENT', 'TEMPLATE', 'PARAMS', 'SP'], true);
    }

    public function getEditFieldHtml(string $code, array $field): string
    {
        if (in_array($code, self::SB_CODES, true)) {
            switch ($code) {
                case 'BP':
                    // панель стилей блока - скрыта до клика по «стили»
                    return '<div class="awz-field-wrap"><div class="awz-field">'
                        .'<div class="awz-field-head"><label>Брейкпоинты блока</label>'
                        .'<a href="#" class="awz-field-styles-link">Стили</a></div>'
                        .$this->sbStylesPanel('', 'Стили', false)
                        .'</div></div>';
                case 'BLOCK_CLASS':
                    return '<div class="awz-sb-row" style="align-items:flex-end">'.$this->renderSbControl($code);
                case 'BG':
                case 'WRAP_CLASS':
                    return $this->renderSbControl($code);
                case 'WRAP_BG':
                    return $this->renderSbControl($code).'</div>';
                default:
                    // остальные стили уже внутри панели (BP) - отдельного вывода не требуют
                    return '';
            }
        }
        return parent::getEditFieldHtml($code, $field);
    }

    protected function getComponentName(): string
    {
        $name = trim((string)$this->getParam('COMPONENT', ''));
        if ($name === '' || !preg_match('#^[a-z0-9_.]+:[a-z0-9_.]+$#i', $name)) {
            return '';
        }
        return $name;
    }

    /**
     * Свои параметры (CUSTOM_PARAMS) - маппятся поверх JSON
     */
    protected function getCustomParamsList(): array
    {
        $raw = (string)$this->getParam('CUSTOM_PARAMS', '');
        if ($raw === '') return [];
        try {
            $decoded = Json::decode($raw);
        } catch (\Throwable $e) {
            return [];
        }
        return is_array($decoded) ? $decoded : [];
    }

    protected function getComponentParams(): array
    {
        $raw = (string)$this->getParam('PARAMS', '');
        $params = [];
        if ($raw !== '') {
            try {
                $decoded = Json::decode($raw);
            } catch (\Throwable $e) {
                $decoded = [];
            }
            $params = is_array($decoded) ? $decoded : [];
        }
        foreach ($this->getCustomParamsList() as $row) {
            $name = trim((string)($row['NAME'] ?? ''));
            if ($name === '') continue;
            $params[$name] = (string)($row['VALUE'] ?? '');
        }
        return $params;
    }

    /**
     * Описание стандартных параметров компонента: CComponentUtil::GetComponentProps
     * (+ дефолты из .description.php). Пустой массив = компонент не найден/описания нет.
     */
    protected function getStdParams(): array
    {
        $name = $this->getComponentName();
        if ($name === '' || !\Bitrix\Main\Loader::includeModule('main')) {
            return [];
        }
        $arComponentParameters = [];
        try {
            $ok = \CComponentUtil::GetComponentProps($name, $arComponentParameters);
        } catch (\Throwable $e) {
            return [];
        }
        if (!$ok || empty($arComponentParameters['PARAMETERS']) || !is_array($arComponentParameters['PARAMETERS'])) {
            return [];
        }
        $defaults = [];
        [$vendor, $comp] = array_pad(explode(':', $name, 2), 2, '');
        if ($vendor !== '' && $comp !== '') {
            $relPath = getLocalPath('components/'.$vendor.'/'.$comp.'/.description.php');
            if ($relPath !== false && $relPath !== null && file_exists($_SERVER['DOCUMENT_ROOT'].$relPath)) {
                $arComponentDescription = null;
                $descr = include $_SERVER['DOCUMENT_ROOT'].$relPath;
                $descrArr = is_array($descr) ? $descr : (is_array($arComponentDescription) ? $arComponentDescription : []);
                $defaults = (array)($descrArr['PARAMS']['PARAMS'] ?? []);
            }
        }
        return ['PARAMETERS' => $arComponentParameters['PARAMETERS'], 'DEFAULTS' => $defaults];
    }

    /**
     * Стандартные параметры формы (params.SP - JSON "код"=>"значение")
     * маппятся поверх PARAMS JSON: непустое значение заменяет, пустое удаляет
     * (возвращается к дефолту). SP в хранилище не остается.
     */
    public function setParams(array $params): void
    {
        if (isset($params['SP']) && is_string($params['SP']) && trim($params['SP']) !== '') {
            $sp = null;
            try {
                $sp = Json::decode($params['SP']);
            } catch (\Throwable $e) {
                $sp = null;
            }
            if (is_array($sp)) {
                $base = [];
                $raw = (string)($params['PARAMS'] ?? '');
                if ($raw !== '') {
                    try {
                        $d = Json::decode($raw);
                    } catch (\Throwable $e) {
                        $d = [];
                    }
                    $base = is_array($d) ? $d : [];
                }
                foreach ($sp as $k => $v) {
                    if (!is_string($k) || $k === '') continue;
                    if (is_array($v)) {
                        $v = implode(', ', $v);
                    }
                    if (trim((string)$v) === '') {
                        unset($base[$k]);
                    } else {
                        $base[$k] = $v;
                    }
                }
                $params['PARAMS'] = Json::encode($base);
            }
            unset($params['SP']);
        }
        parent::setParams($params);
    }

    /** HTML контрола стандартного параметра */
    protected function getStdParamControl(string $code, array $p, string $val): string
    {
        $type = strtoupper((string)($p['TYPE'] ?? 'STRING'));
        $fld = ' class="awz-editor-input" data-field="SP['.htmlspecialcharsbx($code).']"';
        if ($type === 'CHECKBOX') {
            $checked = ($val === 'Y' || $val === 'y' || $val === '1' || $val === 'true') ? ' checked' : '';
            return '<input type="checkbox"'.$fld.' value="Y"'.$checked.'>';
        }
        if ($type === 'LIST' && ($p['ADDITIONAL_VALUES'] ?? '') !== 'Y'
            && isset($p['VALUES']) && is_array($p['VALUES']) && $p['VALUES'] !== []) {
            $opts = '';
            $has = false;
            foreach ($p['VALUES'] as $ov => $ol) {
                if ((string)$ov === (string)$val) $has = true;
                $opts .= '<option value="'.htmlspecialcharsbx((string)$ov).'"'.((string)$ov === (string)$val ? ' selected' : '').'>'.htmlspecialcharsbx((string)$ol).'</option>';
            }
            if (!$has && $val !== '') {
                $opts = '<option value="'.htmlspecialcharsbx($val).'" selected>'.htmlspecialcharsbx($val.' (своё значение)').'</option>'.$opts;
            }
            return '<select'.$fld.'>'.$opts.'</select>';
        }
        if ($type === 'TEXTAREA' || $type === 'HTML') {
            return '<textarea'.$fld.' style="width:100%;height:80px">'.htmlspecialcharsbx($val).'</textarea>';
        }
        return '<input type="text"'.$fld.' value="'.htmlspecialcharsbx($val).'">';
    }

    /** Блок стандартных параметров компонента в форме (пусто, если описания нет) */
    protected function getStdParamsHtml(): string
    {
        $std = $this->getStdParams();
        if ($std === []) {
            return '';
        }
        $cur = $this->getComponentParams();
        $ctl = '';
        foreach ($std['PARAMETERS'] as $code => $p) {
            if (!is_array($p) || (string)$code === '') continue;
            $type = strtoupper((string)($p['TYPE'] ?? 'STRING'));
            if ($type === 'HIDDEN' || (string)$code === 'PARENT' || ($p['HIDDEN'] ?? '') !== '') continue;
            $def = $std['DEFAULTS'][$code] ?? ($p['DEFAULT'] ?? '');
            $val = array_key_exists($code, $cur) ? $cur[$code] : $def;
            $val = is_array($val) ? implode(', ', $val) : (string)$val;
            $ctl .= '<div class="awz-sp-row" style="margin-bottom:8px">'
                .'<label style="display:block;font-size:12px;color:#5a6a7a;margin-bottom:2px">'
                .htmlspecialcharsbx((string)($p['NAME'] ?? $code)).' <span style="opacity:.6">['.htmlspecialcharsbx((string)$code).']</span></label>'
                .$this->getStdParamControl((string)$code, $p, $val)
                .'</div>';
        }
        if ($ctl === '') {
            return '';
        }
        return '<div class="awz-editor-field">'
            .'<label>Параметры компонента (стандартные)</label>'
            .'<div class="awz-sp-wrap" style="max-height:420px;overflow:auto;border:1px solid #dde3ea;border-radius:4px;padding:10px">'
            .$ctl
            .'</div>'
            .'</div>';
    }

    /** Классы/стили поля - единая обёртка sbFieldWrapTokens (отступы, decor, рамка, align, шрифт, цвет) */
    protected function fieldRenderParts(string $field): array
    {
        $tokens = $this->sbFieldWrapTokens($field, true);
        $cls = $this->sbFieldWrapCls($tokens, true);
        return [$cls, $this->sbFieldWrapStyle($field, $this->sbFieldBgCss($field), true)];
    }

    public function getViewHtml(): string
    {
        $componentName = $this->getComponentName();
        if (!$componentName || !\Bitrix\Main\Loader::includeModule('main')) {
            return '';
        }
        $title = trim((string)$this->getParam('TITLE', ''));
        $subtitle = trim((string)$this->getParam('SUBTITLE', ''));
        $content = (string)($this->getRaw()['DETAIL_TEXT'] ?? '');
        if ($content === '') {
            // легаси: контент сохранялся в PARAMS JSON
            $content = (string)$this->getParam('CONTENT', '');
        }
        [$titleCls, $titleStyle] = $this->fieldRenderParts('TITLE');
        [$subtitleCls, $subtitleStyle] = $this->fieldRenderParts('SUBTITLE');
        [$contentCls, $contentStyle] = $this->fieldRenderParts('CONTENT');

        $inner = '<div class="awz-editor-component-block">';
        if ($title !== '') {
            $titleBase = implode(' ', array_merge(
                $this->sbFontClasses('TITLE', ['size' => ['awz-edt-font-lg-32', 'awz-edt-font-24']]),
                ['awz-edt-mb-3', 'awz-edt-mb-lg-4']
            ));
            $inner .= '<h2 class="'.$titleBase
                .($titleCls !== '' ? ' '.htmlspecialcharsbx($titleCls) : '').'"'.$this->awzPropAttr('TITLE').$titleStyle.'>'
                .htmlspecialcharsbx($title).'</h2>';
        }
        if ($subtitle !== '') {
            $subtitleBase = implode(' ', array_merge(
                $this->sbFontClasses('SUBTITLE', ['size' => ['awz-edt-font-lg-18', 'awz-edt-font-16']]),
                ['awz-edt-text-secondary', 'awz-edt-mb-4', 'awz-edt-mb-lg-5']
            ));
            $inner .= '<div class="awz-editor-text-content '.$subtitleBase
                .($subtitleCls !== '' ? ' '.htmlspecialcharsbx($subtitleCls) : '').'"'.$this->awzPropAttr('SUBTITLE').$subtitleStyle.'>'.$subtitle.'</div>';
        }

        global $APPLICATION;
        ob_start();
        $APPLICATION->IncludeComponent(
            $componentName,
            (string)$this->getParam('TEMPLATE', ''),
            $this->getComponentParams(),
            false,
            ['HIDE_ICONS' => 'Y']
        );
        $inner .= (string)ob_get_clean();

        if ($content !== '') {
            $textType = (string)($this->getRaw()['DETAIL_TEXT_TYPE'] ?? 'html');
            $inner .= '<div class="awz-editor-text-content awz-edt-mt-4 awz-edt-mt-lg-5'
                .($contentCls !== '' ? ' '.htmlspecialcharsbx($contentCls) : '').'"'.$this->awzPropAttr('CONTENT').$contentStyle.'>'
                .($textType === 'text' ? nl2br(htmlspecialcharsbx($content)) : $content)
                .'</div>';
        }
        $inner .= '</div>';

        // общая обертка блока: MAR/PAD/RADIUS/BORDER/GAP/LAY/ALIGN + классы и фон контента
        return $this->getCommonWrapHtml($inner);
    }

    public function renderEdit(): string
    {
        // HTML-поле CONTENT (описание под компонентом) - визуальный редактор над остальными полями
        $element = parent::load($this->getId());
        $detailText = '';
        if ($element && (int)$element->getId() === $this->getId()) {
            $detailText = (string)($element->getRaw()['DETAIL_TEXT'] ?? '');
        }

        $id = 'awz_editor_html_'.$this->getId();

        // описание под заголовком (SUBTITLE) - HTML-редактор
        $subtitle = (string)$this->getParam('SUBTITLE', '');
        $result = '<div class="awz-editor-field">';
        $result .= '<label>Описание под заголовком</label>';
        ob_start();
        if (\Bitrix\Main\Loader::includeModule('fileman')) {
            $editor = new \CHTMLEditor;
            $editor->Show([
                'name' => 'PARAMS[SUBTITLE]',
                'id' => $id.'_sub',
                'width' => '100%',
                'height' => 150,
                'content' => $subtitle,
                'bAllowPhp' => false,
                'limitPhpAccess' => false,
                'showTaskbars' => false,
                'showNodeNavi' => true,
                'setFocusAfterShow' => false,
                'bbCode' => false,
            ]);
        } else {
            echo '<textarea name="PARAMS[SUBTITLE]" style="width:100%;height:150px">'.htmlspecialcharsbx($subtitle).'</textarea>';
        }
        $result .= (string)ob_get_clean();
        $result .= '</div>';

        $result .= '<div class="awz-editor-field">';
        $result .= '<label>Описание под компонентом</label>';
        ob_start();
        if (\Bitrix\Main\Loader::includeModule('fileman')) {
            $editor = new \CHTMLEditor;
            $editor->Show([
                'name' => 'PARAMS[CONTENT]',
                'id' => $id,
                'width' => '100%',
                'height' => 250,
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

        $result .= $this->renderEditFields();

        // стандартные параметры компонента (из .parameters.php) - мапятся поверх JSON
        $result .= $this->getStdParamsHtml();

        // свои параметры: строки «код / значение», мапятся поверх JSON
        $cpRows = '';
        foreach ($this->getCustomParamsList() as $row) {
            $cpName = (string)($row['NAME'] ?? '');
            if (trim($cpName) === '') continue;
            $cpRows .= '<div class="awz-cp-row awz-edt-d-flex awz-edt-gap-2 awz-edt-align-items-center awz-edt-mb-2">'
                .'<input type="text" class="awz-cp-name awz-editor-input" placeholder="Код параметра" style="flex:0 0 40%" value="'.htmlspecialcharsbx($cpName).'">'
                .'<input type="text" class="awz-cp-val awz-editor-input" placeholder="Значение" style="flex:1" value="'.htmlspecialcharsbx((string)($row['VALUE'] ?? '')).'">'
                .'<button type="button" class="awz-edt-btn awz-edt-btn-sm awz-edt-btn-outline-danger awz-cp-del" title="Удалить">&times;</button>'
                .'</div>';
        }
        $result .= '<div class="awz-editor-field">'
            .'<label>Свои параметры (добавляются поверх JSON)</label>'
            .'<div class="awz-cp-wrap">'
            .$cpRows
            .'<div class="awz-cp-actions awz-edt-mt-2"><button type="button" class="awz-edt-btn awz-edt-btn-sm awz-edt-btn-outline-primary awz-cp-add">+ добавить параметр</button></div>'
            .'</div>'
            .'</div>';

        $raw = (string)$this->getParam('PARAMS', '');
        $error = '';
        if ($raw !== '') {
            try {
                Json::decode($raw);
            } catch (\Throwable $e) {
                $error = 'Некорректный JSON: '.$e->getMessage();
            }
        }
        if ($error) {
            $result .= '<div class="awz-editor-field-error" style="color:#c00">'.htmlspecialcharsbx($error).'</div>';
        }
        return $result;
    }

    /**
     * Поля настроек во всплывашке: простые поля + общие настройки блока
     * (SB-коды пропускаются - они редактируются панелью «Брейкпоинты блока» в слайдере).
     */
    protected function renderEditFields(): string
    {
        $result = '';
        $fields = array_merge(static::getSettingsConfig(), self::getCommonSettingsConfig());
        foreach ($fields as $code => $field) {
            $type = (string)($field['TYPE'] ?? '');
            if ($type === 'HTML' || $type === 'SB' || in_array($code, self::SB_CODES, true)) continue;
            $value = (string)($this->params[$code] ?? '');
            $name = (string)($field['NAME'] ?? $code);
            // панель стилей поля - как в слайдере (ссылка «стили» у заголовка поля)
            $hasStyles = $this->canFieldStyles($code);
            $result .= '<div class="awz-editor-field">';
            $result .= '<div class="awz-field-head"><label>'.htmlspecialcharsbx($name).'</label>'
                .($hasStyles ? '<a href="#" class="awz-field-styles-link">стили</a>' : '').'</div>'
                .($hasStyles ? $this->sbStylesPanel($code, $name) : '');
            if ($type === 'TEXTAREA') {
                $result .= '<textarea name="PARAMS['.$code.']" class="awz-editor-input" data-field="'.$code.'">'.htmlspecialcharsbx($value).'</textarea>';
            } else {
                $result .= '<input type="text" name="PARAMS['.$code.']" class="awz-editor-input" data-field="'.$code.'" value="'.htmlspecialcharsbx($value).'">';
            }
            $result .= '</div>';
        }
        return $result;
    }
}
