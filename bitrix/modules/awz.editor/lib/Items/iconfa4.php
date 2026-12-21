<?php
namespace Awz\Editor\Items;

/**
 * Нормализация иконок Font Awesome под FA 4.7 (Bitrix main/font-awesome.css):
 * префиксы fas/far/fab/fal/fad -> fa, глифы FA5/FA6 -> ближайшие имена FA4.
 * Используется блоками, которые выводят сохранённый HTML иконки как есть.
 */
trait IconFa4
{
    /** Глифы FA5/FA6, отсутствующие в FA 4.7 (main/font-awesome.css), -> ближайшие имена FA4 */
    protected const FA4_MAP = [
        'fa-store' => 'fa-home',
        'fa-boxes-packing' => 'fa-cubes',
        'fa-circle-info' => 'fa-info-circle',
        'fa-cart-shopping' => 'fa-shopping-cart',
        'fa-envelope-open-text' => 'fa-envelope-open',
        'fa-credit-card' => 'fa-credit-card',
        'fa-truck-fast' => 'fa-truck',
        'fa-clock' => 'fa-clock-o',
        'fa-square-check' => 'fa-check-square',
        'fa-circle-check' => 'fa-check-circle',
        'fa-star-sharp' => 'fa-star',
    ];

    protected function fa4Normalize(string $s): string
    {
        $s = preg_replace('/\b(fas|far|fab|fal|fad)\b/i', 'fa', $s);
        foreach (self::FA4_MAP as $from => $to) {
            $s = preg_replace('/\b'.preg_quote($from, '/').'\b/i', $to, $s);
        }
        return $s;
    }

    /**
     * Иконка в HTML: строка классов Font Awesome -> <i>, HTML/SVG -> как есть
     * (с нормализацией class="..."), класс из разметки <i class="fas fa-x"></i> -> <i>.
     */
    protected function renderIconHtml(string $ico, string $style = ''): string
    {
        $ico = trim($ico);
        if ($ico === '') return '';
        $styleAttr = trim($style) !== '' ? ' style="'.htmlspecialcharsbx(trim($style)).'"' : '';
        if (preg_match('/^(fa|fas|far|fab|fal|fad)\s+((fa-[\w-]+)(\s+fa-[\w-]+)*)$/i', $ico, $m)) {
            return '<i class="'.htmlspecialcharsbx($this->fa4Normalize('fa '.$m[2])).'"'.$styleAttr.' aria-hidden="true"></i>';
        }
        if (preg_match('/^<[a-zA-Z]/', $ico)) {
            // HTML/SVG: нормализуем префиксы и имена глифов в class="..."
            return preg_replace_callback('/class\s*=\s*"([^"]*)"/i', function ($mm) {
                return 'class="'.htmlspecialcharsbx($this->fa4Normalize(html_entity_decode($mm[1]))).'"';
            }, $ico);
        }
        if (preg_match('/class\s*=\s*"([^"]+)"/i', $ico, $m) && preg_match('/\bfa\b|\bfa-[\w-]+/i', $m[1])) {
            return '<i class="'.htmlspecialcharsbx(trim($this->fa4Normalize($m[1]))).'"'.$styleAttr.' aria-hidden="true"></i>';
        }
        return htmlspecialcharsbx($ico);
    }
}
