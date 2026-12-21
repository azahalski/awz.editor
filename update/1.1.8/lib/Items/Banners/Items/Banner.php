<?php
namespace Awz\Editor\Items\Banners\Items;

use Awz\Editor\ItemBase;

/**
 * Блок «Баннер»:
 * - фон блока - DETAIL_PICTURE элемента + затемнение OVERLAY;
 * - заголовок - параметр TITLE;
 * - описание (HTML) - детальный текст элемента (параметр CONTENT);
 * - кнопка - текст BUTTON_TEXT, ссылка BUTTON_LINK,
 *   иконка ICON (произвольный HTML: <i class="fa...">, <svg>...</svg>).
 */
class Banner extends ItemBase
{
    /** Коды настроек, рендеримые суперблок-виджетами (панель «Оформление блока») */
    protected const SB_CODES = ['BP', 'MAR', 'PAD', 'RADIUS', 'BORDER', 'GAP', 'BG', 'ALIGN', 'BORDER_STYLE', 'BORDER_COLOR', 'BLOCK_CLASS', 'WRAP_CLASS', 'WRAP_BG'];

    /** Простые поля без панели «стили» */
    protected const NO_STYLES = ['OVERLAY'];

    /**
     * HTML-разметка блока: куда применяется каждый параметр
     */
    public static function getMarkupDoc(): string
    {
        return <<<'HTML'
<!-- обертка блока: PAD/MAR/RADIUS/BORDER/LAY/ALIGN/FONT блока, фон BG, классы BLOCK_CLASS -->
<div class="awz-editor-banner {BLOCK_CLASS} {токены блока}" style="background:{BG};border:...">
  <img src="{BGPICTURE}" class="awz-edt-position-absolute awz-edt-top-0 awz-edt-start-0 awz-edt-w-100 awz-edt-h-100" style="object-fit:cover">
  <div class="awz-edt-position-absolute awz-edt-top-0 awz-edt-start-0 awz-edt-w-100 awz-edt-h-100" style="background:rgba(5,12,24,{OVERLAY})"></div>
  <div class="{WRAP_CLASS} awz-edt-py-5 awz-edt-position-relative" style="color:{COLOR блока}">
    <!-- заголовок/описание/кнопка -->
    <h2 class="awz-edt-font-28 awz-edt-font-lg-44 awz-edt-fw-bold awz-edt-text-white {TITLE_* -> awz-edt-*}" style="color:{TITLE_COLOR}">{TITLE}</h2>
    <!-- CONTENT: аналогично CONTENT_* -->
    <div class="awz-editor-banner-text ... {CONTENT_*}" style="color:{CONTENT_COLOR}">{CONTENT}</div>
    <!-- кнопка BUTTON_TEXT/BUTTON_LINK: панель стилей BUTTON_* (MAR/PAD/LAY/RADIUS/BORDER/ALIGN/FONT), BUTTON_BG, BUTTON_COLOR, BUTTON_CLASS, иконка ICON (позиция ICON_POS) -->
    <div class="awz-editor-banner-btnw {BUTTON_ALIGN -> awz-edt-*}">
      <a class="awz-edt-btn awz-edt-btn-primary {BUTTON_* -> awz-edt-*}" style="color:{BUTTON_COLOR};background:{BUTTON_BG}"><span>{ICON}</span><span>{BUTTON_TEXT}</span></a>
    </div>
  </div>
</div>
HTML;
    }
    /** Брейкпоинты виджетов (def = все устройства) */
    protected const SB_BPS = ['def', 'sm', 'md', 'lg', 'xl'];

    public static function getTitle(): string
    {
        return 'Баннер';
    }

    public static function getDescription(): string
    {
        return 'Баннер: фон-изображение с затемнением, заголовок, описание (HTML), кнопка с иконкой/ссылкой';
    }

    /** У заголовка есть выбор тега (TITLE_TAG) */
    protected function useTitleTag(): bool
    {
        return true;
    }

    public static function getSvg(): string
    {
        return '<svg viewBox="0 0 120 70" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="118" height="68" rx="6" fill="#1b2735"/><rect x="25" y="14" width="70" height="8" rx="3" fill="#fff" opacity=".9"/><rect x="30" y="30" width="60" height="5" rx="2" fill="#fff" opacity=".6"/><rect x="42" y="44" width="36" height="10" rx="3" fill="#2f6db5"/><rect x="48" y="47" width="24" height="4" rx="2" fill="#fff" opacity=".85"/></svg>';
    }

    /** Пресет: заголовок/описание/кнопка и фон-заготовка из ассетов типа */
    public static function getPreset(): array
    {
        return [
            'params' => [
                'TITLE' => 'Заголовок баннера',
                'CONTENT' => 'Описание баннера. Замените на свой текст.',
                'BUTTON_TEXT' => 'Подробнее',
                'BUTTON_LINK' => '#',
                'ICON' => '<i class="fa-solid fa-arrow-right"></i>',
            ],
            'detail_picture' => 'bg.svg',
        ];
    }

    public static function getSettingsConfig(): array
    {
        return [
            'TITLE' => ['NAME' => 'Заголовок', 'TYPE' => 'STRING'],
            'CONTENT' => ['NAME' => 'Описание', 'TYPE' => 'TEXTAREA'],
            'BUTTON_TEXT' => ['NAME' => 'Текст кнопки', 'TYPE' => 'STRING'],
            'BUTTON_LINK' => ['NAME' => 'Ссылка кнопки', 'TYPE' => 'STRING'],
            'BUTTON_CLASS' => ['NAME' => 'Классы кнопки (awz-edt-btn awz-edt-btn-primary)', 'TYPE' => 'STRING'],
            'ICON' => ['NAME' => 'Иконка кнопки (HTML: <i class="fa..."> или <svg>...</svg>)', 'TYPE' => 'TEXTAREA'],
            'BGPICTURE' => ['NAME' => 'Фоновое изображение (DETAIL_PICTURE)', 'TYPE' => 'FILE'],
            'OVERLAY' => ['NAME' => 'Затемнение фона (0-1)', 'TYPE' => 'STRING', 'DEFAULT' => '0.7'],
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
     * Описание: save() базового класса уносит код CONTENT в DETAIL_TEXT элемента -
     * в форме редактирования читаем детальный текст (PARAMS - фолбэк).
     */
    public function getSettingValue(string $code): string
    {
        if ($code === 'CONTENT') {
            $detail = (string)($this->getRaw()['DETAIL_TEXT'] ?? '');
            if (trim($detail) !== '') return $detail;
        }
        return parent::getSettingValue($code);
    }

    /** Каскад стилей блока рендерится самим блоком (без внешней обертки шаблона) */
    public function handlesWrapClass(): bool
    {
        return true;
    }

    /** Дефолт баннера - по центру: 'left' в ALIGN - осмысленное значение, не схлопывать */
    protected function alignLeftIsDefault(): bool
    {
        return false;
    }

    /** Не в основных полях формы - рендерится через SB-виджеты */
    protected function canFieldStyles(string $code): bool
    {
        return !in_array($code, self::SB_CODES, true) && !in_array($code, self::NO_STYLES, true);
    }

    /** Под полем заголовка - тег (h1/h2/...) и свой класс, как в текстовом блоке */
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

    public function getEditFieldHtml(string $code, array $field): string
    {
        if (in_array($code, self::SB_CODES, true)) {
            switch ($code) {
                case 'BP':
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
                    return '';
            }
        }
        if ($code === 'BGPICTURE') {
            return $this->getBgFieldHtml($field);
        }
        // составное поле «Кнопка»: текст/ссылка/цвет/классы/иконка + панель стилей кнопки
        if ($code === 'BUTTON_TEXT') {
            return $this->getButtonFieldHtml($field);
        }
        if (in_array($code, ['BUTTON_LINK', 'BUTTON_CLASS', 'ICON'], true)) {
            return '';
        }
        return parent::getEditFieldHtml($code, $field);
    }

    /** Поле фонового изображения (DETAIL_PICTURE) - штатный загрузчик FileInput */
    protected function getBgFieldHtml(array $field): string
    {
        $fileId = (int)($this->getRaw()['DETAIL_PICTURE'] ?? 0);
        $inputName = 'file[BGPICTURE]';
        $input = \Bitrix\Main\UI\FileInput::createInstance([
            'name' => $inputName,
            'description' => false,
            'upload' => true,
            'allowUpload' => 'F',
            'allowUploadExt' => 'jpg,jpeg,png,webp,svg,gif',
            'medialib' => false,
            'fileDialog' => false,
            'cloud' => false,
            'delete' => true,
            'maxCount' => 1,
            'maxSize' => 536870912,
        ]);
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Фон блока (DETAIL_PICTURE)')).'</label></div>'
            .$input->show($fileId > 0 ? [$inputName => $fileId] : [])
            .'</div></div>';
    }

    /**
     * Составное поле «Кнопка»: заголовок + «стили» справа, внутри - текст, ссылка,
     * цвет, классы, иконка и панель стилей кнопки (BUTTON_*: отступы, фон и т.д.)
     */
    protected function getButtonFieldHtml(array $field): string
    {
        $btnText = (string)$this->getParam('BUTTON_TEXT', '');
        $btnLink = (string)$this->getParam('BUTTON_LINK', '');
        $btnClass = (string)$this->getParam('BUTTON_CLASS', '');
        $icon = (string)$this->getParam('ICON', '');
        $inp = static function (string $code, string $label, string $value, string $placeholder = '') {
            return '<div class="awz-sb">'
                .'<div class="awz-sb-label">'.htmlspecialcharsbx($label).'</div>'
                .'<input type="text" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($value).'"'
                .($placeholder !== '' ? ' placeholder="'.htmlspecialcharsbx($placeholder).'"' : '')
                .' style="width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #d5dbe3;border-radius:4px;font:inherit">'
                .'</div>';
        };
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Кнопка')).'</label>'
            .'<a href="#" class="awz-field-styles-link">стили</a></div>'
            .$this->sbStylesPanel('BUTTON', 'Кнопки')
            .'<div class="awz-sb-row">'.$this->renderSbControl('ICON_POS').'</div>'
            .$inp('BUTTON_TEXT', 'Текст кнопки', $btnText)
            .$inp('BUTTON_LINK', 'Ссылка кнопки', $btnLink)
            .$inp('BUTTON_CLASS', 'Классы кнопки', $btnClass, 'awz-edt-btn awz-edt-btn-primary')
            .'<div class="awz-sb">'
            .'<div class="awz-sb-label">Иконка кнопки (HTML)</div>'
            .'<textarea class="awz-editor-input" data-field="ICON" placeholder="&lt;i class=&quot;fa-solid fa-arrow-right&quot;&gt;&lt;/i&gt; либо &lt;svg&gt;...&lt;/svg&gt;" style="width:100%;min-height:70px;resize:vertical;box-sizing:border-box;padding:8px 10px;border:1px solid #d5dbe3;border-radius:4px;font-family:monospace;font:13px/1.4 monospace">'.htmlspecialcharsbx($icon).'</textarea>'
            .'</div>'
            .'</div></div>';
    }

    /** URL фонового изображения (DETAIL_PICTURE элемента) */
    protected function getBgUrl(): string
    {
        $fileId = (int)($this->getRaw()['DETAIL_PICTURE'] ?? 0);
        if ($fileId <= 0) return '';
        $path = \CFile::GetPath($fileId);
        return is_string($path) ? $path : '';
    }

    /** Нормализация значения FileInput: строка (JSON токен/id) или массив */
    protected static function normalizeFileInputValue($value)
    {
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : (ctype_digit($value) ? (int)$value : $value);
        }
        return $value;
    }

    /** Файл из значения FileInput: tmp_name/токен -> MakeFileArray, число -> переиспользование */
    protected static function fileInputFileArray($value): ?array
    {
        $value = self::normalizeFileInputValue($value);
        if (is_numeric($value) && (int)$value > 0) {
            $file = \CFile::MakeFileArray((int)$value);
            if ($file) {
                $file['MODULE_ID'] = 'awz.editor';
                return $file;
            }
            return null;
        }
        if (!is_array($value)) return null;
        // дескриптор может прийти как с прямыми ключами (name/type/tmp_name/size),
        // так и в слотах file[CODE][0..n][...] - собираем все массивы-кандидаты
        $candidates = [$value, $value['file'] ?? null, $value['files']['default'] ?? null];
        foreach ($value as $sub) {
            if (is_array($sub)) $candidates[] = $sub;
        }
        foreach ($candidates as $candidate) {
            if (!is_array($candidate)) continue;
            $tmp = (string)($candidate['tmp_name'] ?? $candidate['path'] ?? '');
            if ($tmp === '') continue;
            if (preg_match('~BXTEMP~i', $tmp)) {
                $rel = '/'.ltrim($tmp, '/');
                foreach (['/upload/tmp'.$rel, $rel, '/upload'.$rel] as $abs) {
                    if (file_exists($_SERVER['DOCUMENT_ROOT'].$abs)) {
                        $tmp = $abs;
                        break;
                    }
                }
            }
            $file = \CFile::MakeFileArray($tmp);
            if (!$file) continue;
            $file['name'] = (string)($candidate['name'] ?? $file['name']);
            $file['MODULE_ID'] = 'awz.editor';
            return $file;
        }
        return null;
    }

    /** Сохранение файлов блока: BGPICTURE -> DETAIL_PICTURE элемента (фон секции) */
    public function saveFiles(array $files, array $post, array $params): void
    {
        if (!$this->id) return;

        $bgValue = self::normalizeFileInputValue($post['BGPICTURE'] ?? null);
        $bgFile = static::fileInputFileArray($bgValue);
        $bgDel = (string)($_POST['file_del']['BGPICTURE'] ?? '') === 'Y'
            || (is_array($bgValue) && (string)($bgValue['del'] ?? '') === 'Y');
        if ($bgDel) {
            $el = new \CIBlockElement();
            $el->Update($this->id, ['DETAIL_PICTURE' => ['del' => 'Y', 'old_file' => (int)($this->getRaw()['DETAIL_PICTURE'] ?? 0)]], false, false, true);
            if ($this->raw) $this->raw['DETAIL_PICTURE'] = 0;
        } elseif ($bgFile !== null) {
            $bgFile['old_file'] = (int)($this->getRaw()['DETAIL_PICTURE'] ?? 0);
            $el = new \CIBlockElement();
            if (!$el->Update($this->id, ['DETAIL_PICTURE' => $bgFile], false, false, true)) {
                throw new \RuntimeException((string)$el->LAST_ERROR);
            }
            if ($this->raw) $this->raw['DETAIL_PICTURE'] = 1;
        }
        self::clearCache($this->id);
    }

    public function getViewHtml(): string
    {
        $bgUrl = $this->getBgUrl();
        $title = trim((string)$this->getParam('TITLE', ''));
        $raw = $this->getRaw();
        $content = (string)($raw['DETAIL_TEXT'] ?? '');
        if ($content === '') {
            // обычное поле (PARAMS[CONTENT]) или легаси (детальный текст)
            $content = (string)$this->getParam('CONTENT', '');
        }
        $content = trim($content);
        // обычное поле: текст экранируем с переносами строк; HTML (легаси/теги) - как есть
        $isHtml = $content !== '' && (bool)preg_match('~<\w+[^>]*>~', $content);
        $contentHtml = $isHtml ? $content : nl2br(htmlspecialcharsbx($content));
        $btnText = trim((string)$this->getParam('BUTTON_TEXT', ''));
        $btnLink = trim((string)$this->getParam('BUTTON_LINK', ''));
        $icon = trim((string)$this->getParam('ICON', ''));
        if ($title === '' && $content === '' && $btnText === '' && $bgUrl === '') {
            return '';
        }

        // фон и затемнение (как в блоке «Преимущества»)
        $overlay = (string)$this->getParam('OVERLAY', '');
        if (!preg_match('/^0(\.\d+)?$|^1$/', $overlay)) $overlay = '0.7';

        // стили (awz-edt-*): отступы, радиус, рамка, выравнивание, расположение
        $tokens = [];
        foreach ($this->sbSpacingTokens('PAD', 'pad', 'PADDING') as $token) $tokens[] = $token;
        foreach ($this->sbSpacingTokens('MAR', 'mar', 'MARGIN') as $token) $tokens[] = $token;
        foreach ($this->sbFieldDecorTokens('', true) as $token) $tokens[] = $token;
        foreach ($this->sbFontTokens() as $token) $tokens[] = $token;
        [$borderTokens, $borderStyle] = $this->sbFieldBorderStyleParts('', true);
        foreach ($borderTokens as $token) $tokens[] = $token;
        // выравнивание: по умолчанию - по центру (дизайн баннера), переопределяется виджетом «Выравнивание»
        $alignState = $this->sbCleanAlignState('ALIGN');        $hasAlign = false;
        foreach (self::SB_BPS as $bp) {
            if ((string)($alignState[$bp] ?? '') !== '') { $hasAlign = true; break; }
        }
        if (!$hasAlign) $tokens[] = 'align:def:center';
        [$alignTokens, $alignStyle] = $this->sbFieldAlignParts('', true);
        foreach ($alignTokens as $token) $tokens[] = $token;
        foreach ($this->sbLayoutTokens('LAY') as $token) $tokens[] = $token;

        $wrap = ['awz-editor-banner', 'awz-edt-position-relative', 'awz-edt-overflow-hidden'];
        foreach ($tokens as $token) {
            $class = $this->sbTokenClass($token, true);
            if ($class !== '') $wrap[] = $class;
        }
        $wrapClsExtra = trim((string)parent::getParam('WRAP_CLASS', ''));
        $blockBg = trim((string)$this->getParam('BG', ''));
        if ($blockBg === '') $blockBg = '#0d1826';
        $blockColor = trim((string)$this->sbFieldColor(''));
        if ($blockColor === '') $blockColor = '#fff';
        $wrapStyle = 'background:'.$blockBg.';'.$borderStyle.$alignStyle;
        $wrapClass = trim(implode(' ', $wrap).($wrapClsExtra !== '' ? ' '.$wrapClsExtra : ''));

        $bgImg = $bgUrl !== ''
            ? '<img src="'.htmlspecialcharsbx($bgUrl).'" alt="" class="awz-edt-position-absolute awz-edt-top-0 awz-edt-start-0 awz-edt-w-100 awz-edt-h-100" style="object-fit:cover" loading="lazy">'
            : '';
        $overlayDiv = '<div class="awz-edt-position-absolute awz-edt-top-0 awz-edt-start-0 awz-edt-w-100 awz-edt-h-100" style="background:rgba(5,12,24,'.htmlspecialcharsbx($overlay).')"></div>';

        // кнопка: токены BUTTON_* (отступы, внутренние отступы, радиус, рамка, gap, расположение)
        // + выравнивание (обертка), цвет текста/фон/классы
        $btnHtml = '';
        if ($btnText !== '' || $icon !== '') {
            $href = $btnLink;
            // единая обёртка поля (BUTTON_*): отступы, decor, рамка, шрифт и т.д.
            $btnTokens = $this->sbFieldWrapTokens('BUTTON', true);
            [$btnAlignTokens, $btnAlignStyle] = $this->sbFieldAlignParts('BUTTON', true);

            // классы кнопки: базовые awz-edt + токены + свой класс
            $btnCls = ['awz-edt-btn', 'awz-edt-btn-primary'];
            foreach ($btnTokens as $token) {
                $class = $this->sbTokenClass($token, true);
                if ($class !== '') $btnCls[] = $class;
            }
            $btnClsExtra = trim((string)$this->getParam('BUTTON_CLASS', ''));
            if ($btnClsExtra !== '') {
                $btnCls = array_merge($btnCls, array_filter(explode(' ', $btnClsExtra)));
            }
            // фон/рамка кнопки из панели стилей (BUTTON_BG, BUTTON_BORDER_STYLE/COLOR) + цвет текста
            [, $btnBorderStyle] = $this->sbFieldBorderStyleParts('BUTTON', true);
            $btnBg = trim((string)$this->getParam('BUTTON_BG', ''));
            $btnColor = trim((string)$this->sbFieldColor('BUTTON'));
            $btnStyle = ($btnColor !== '' ? 'color:'.$btnColor.';' : '')
                .($btnBg !== '' ? 'background:'.$btnBg.';' : '')
                .$btnBorderStyle;

            // выравнивание: обертка (text-align) с токенами align
            $btnWrapCls = ['awz-editor-banner-btnw'];
            foreach ($btnAlignTokens as $token) {
                $class = $this->sbTokenClass($token, true);
                if ($class !== '') $btnWrapCls[] = $class;
            }

            // расположение иконки: слева (по умолчанию) или справа
            $iconPos = (string)$this->getParam('ICON_POS', 'left');
            $icoHtml = ($icon !== '' ? '<span class="awz-editor-banner-ico awz-edt-d-inline-flex awz-edt-align-items-center">'.$icon.'</span>' : '');
            $txtHtml = ($btnText !== '' ? '<span>'.htmlspecialcharsbx($btnText).'</span>' : '');

            $btnHtml = '<div class="'.htmlspecialcharsbx(implode(' ', $btnWrapCls)).'"'.$this->awzPropAttr('BUTTON')
                .($btnAlignStyle !== '' ? ' style="'.$btnAlignStyle.'"' : '').'>'
                .'<a class="'.htmlspecialcharsbx(implode(' ', array_unique($btnCls))).' awz-edt-d-inline-flex awz-edt-align-items-center awz-edt-gap-2"'
                .$this->awzPropAttr('BUTTON')
                .($href !== '' ? ' href="'.htmlspecialcharsbx($href).'"' : ' href="#"')
                .($btnStyle !== '' ? ' style="'.htmlspecialcharsbx($btnStyle).'"' : '')
                .'>'
                .($iconPos === 'right' ? $txtHtml.$icoHtml : $icoHtml.$txtHtml)
                .'</a>'
                .'</div>';
        }

        // единая обёртка полей (TITLE_*/CONTENT_*): классы и inline-стили панели «Стили»
        // (цвет текста уже входит в sbFieldWrapStyle - перекрывает базовый цвет блока)
        $titleFieldCls = $this->sbFieldWrapCls($this->sbFieldWrapTokens('TITLE', true), true);
        $contentFieldCls = $this->sbFieldWrapCls($this->sbFieldWrapTokens('CONTENT', true), true);
        $titleFieldStyle = $this->sbFieldWrapStyle('TITLE', $this->sbFieldBgCss('TITLE'), true);
        $contentFieldStyle = $this->sbFieldWrapStyle('CONTENT', $this->sbFieldBgCss('CONTENT'), true);
        // тег и свой класс заголовка (как в текстовом блоке); свой класс полностью
        // заменяет базовые классы - без дублирования шрифтов/отступов
        $titleTag = (string)$this->getParam('TITLE_TAG', 'h2');
        if (!in_array($titleTag, ['h1', 'h2', 'h3', 'h4', 'p', 'b'], true)) $titleTag = 'h2';
        $titleCustomCls = trim((string)$this->getParam('TITLE_CLASS', ''));
        $contentCustomCls = trim((string)$this->getParam('CONTENT_CLASS', ''));
        if ($titleCustomCls !== '') {
            $titleBaseCls = $titleCustomCls;
        } else {
            $titleBaseParts = $this->sbFontClasses('TITLE', [
                'size' => ['awz-edt-font-28', 'awz-edt-font-lg-44'],
                'weight' => ['awz-edt-fw-bold'],
            ]);
            $titleBaseParts[] = 'awz-edt-text-white';
            $titleBaseParts[] = 'awz-edt-mb-4';
            $titleBaseParts[] = 'awz-edt-mb-lg-5';
            $titleBaseCls = implode(' ', $titleBaseParts);
        }
        if ($contentCustomCls !== '') {
            $contentBaseCls = $contentCustomCls;
        } else {
            $contentBaseParts = ['awz-editor-banner-text'];
            $contentBaseParts = array_merge($contentBaseParts, $this->sbFontClasses('CONTENT', [
                'size' => ['awz-edt-font-16', 'awz-edt-font-lg-20'],
            ]));
            $contentBaseParts[] = 'awz-edt-text-white';
            $contentBaseCls = implode(' ', $contentBaseParts);
        }
        $wrapCls = trim((string)$this->getParam('WRAP_CLASS', ''));
        $wrapBg = trim((string)$this->getParam('WRAP_BG', ''));
        $innerStyle = 'color:'.htmlspecialcharsbx($blockColor).';'.($wrapBg !== '' ? 'background:'.htmlspecialcharsbx($wrapBg).';' : '');
        $inner = '<div class="'.htmlspecialcharsbx($wrapCls).' awz-edt-py-5 awz-edt-position-relative"'.$this->awzPropAttr('default')
            .' style="'.$innerStyle.'">'
            .($title !== '' ? '<'.$titleTag.' class="'.htmlspecialcharsbx(trim($titleBaseCls.($titleFieldCls !== '' ? ' '.$titleFieldCls : ''))).'"'.$this->awzPropAttr('TITLE').$titleFieldStyle.'>'.htmlspecialcharsbx($title).'</'.$titleTag.'>' : '')
            .($content !== '' ? '<div class="'.htmlspecialcharsbx(trim($contentBaseCls.($contentFieldCls !== '' ? ' '.$contentFieldCls : ''))).'"'.$this->awzPropAttr('CONTENT').$contentFieldStyle.'>'.$contentHtml.'</div>' : '')
            .$btnHtml
            .'</div>';

        return '<div class="'.$wrapClass.'"'.$this->awzIdAttr().$this->awzPropAttr('default').($wrapStyle !== '' ? ' style="'.$wrapStyle.'"' : '').'>'
            .$bgImg
            .$overlayDiv
            .$inner
            .'</div>';
    }
}
