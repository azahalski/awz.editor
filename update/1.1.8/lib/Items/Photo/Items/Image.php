<?php
namespace Awz\Editor\Items\Photo\Items;

use Awz\Editor\ItemBase;

class Image extends ItemBase
{
    public static function getTitle(): string
    {
        return 'Картинка';
    }

    public static function getDescription(): string
    {
        return 'Блок с изображением';
    }

    /**
     * SVG-схема блока для палитры выбора
     */
    public static function getSvg(): string
    {
        return '<svg viewBox="0 0 120 70" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="118" height="68" rx="6" fill="#fff" stroke="#ccd3dc"/><rect x="10" y="10" width="100" height="50" rx="4" fill="#eef2f6" stroke="#dde3ea"/><circle cx="30" cy="25" r="6" fill="#9aa7b5"/><path d="M12 52 L38 34 L54 44 L72 28 L108 52" fill="none" stroke="#9aa7b5" stroke-width="3"/></svg>';
    }

    public static function getSettingsConfig(): array
    {
        return [
            'SRC' => ['NAME' => 'Путь к картинке', 'TYPE' => 'STRING'],
            'ALT' => ['NAME' => 'Подпись (alt)', 'TYPE' => 'STRING'],
        ];
    }

    /** Пресет: картинка-заготовка из ассетов типа (копируется в папку блока при добавлении) */
    public static function getPreset(): array
    {
        return ['params' => ['SRC' => 'preset://image.svg', 'ALT' => 'Изображение']];
    }

    public function handlesWrapClass(): bool
    {
        return true;
    }

    /** Панель «Стили» - только у изображения (SRC), alt - не визуальное поле */
    protected function canFieldStyles(string $code): bool
    {
        return $code === 'SRC';
    }

    public function getViewHtml(): string
    {
        $src = trim((string)$this->getParam('SRC', ''));
        if ($src === '') {
            return '';
        }
        $alt = (string)$this->getParam('ALT', '');
        // стили поля SRC из панели «Стили» (MAR/PAD/RADIUS/BORDER/GAP/ALIGN/FONT/BG/COLOR)
        $fieldCls = $this->sbFieldWrapCls($this->sbFieldWrapTokens('SRC', true), true);
        $fieldStyle = $this->sbFieldWrapStyle('SRC', $this->sbFieldBgCss('SRC'), true);
        $inner = '<div class="awz-editor-image'.($fieldCls !== '' ? ' '.htmlspecialcharsbx($fieldCls) : '').'"'.$this->awzPropAttr('SRC').$fieldStyle.'>'
            .'<img src="'.htmlspecialcharsbx($src).'" alt="'.htmlspecialcharsbx($alt).'" class="awz-editor-image-img awz-edt-img-fluid" loading="lazy">'
            .'</div>';
        return $this->getCommonWrapHtml($inner);
    }
}
