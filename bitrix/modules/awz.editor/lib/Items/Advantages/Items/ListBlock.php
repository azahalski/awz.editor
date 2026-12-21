<?php
namespace Awz\Editor\Items\Advantages\Items;

use Awz\Editor\ItemBase;
use Bitrix\Main\Web\Json;

/**
 * Блок «Список преимуществ (варианты)»:
 * - заголовок - TITLE (тег TITLE_TAG);
 * - пункты списка - ITEMS_JSON (JSON-массив {ICON / TITLE / TEXT / LINK}, либо строки);
 * - сетка - COLS (колонок в ряд), иконки - ICON_STYLE (круглая/квадрат/без), ICON_SIZE (px/%);
 * - иконка пункта - Font Awesome класс (fas fa-store) либо HTML/SVG.
 */
class ListBlock extends ItemBase
{
    /** Коды настроек, рендеримые суперблок-виджетами */
    protected const SB_CODES = ['BP', 'MAR', 'PAD', 'RADIUS', 'BORDER', 'GAP', 'LAY', 'ORDER', 'BG', 'ALIGN', 'BORDER_STYLE', 'BORDER_COLOR', 'BLOCK_CLASS', 'WRAP_CLASS', 'WRAP_BG'];

    /** Простые поля без панели «стилей» */
    protected const NO_STYLES = ['ITEMS_JSON', 'COLS', 'COLS_MOBILE', 'COLS_SM', 'ICON_STYLE', 'ICON_SIZE', 'ICON_COLOR', 'ICON_BG', 'SHOW_TEXT'];

    /** Брейкпоинты виджетов */
    protected const SB_BPS = ['def', 'sm', 'md', 'lg', 'xl'];

    public static function getTitle(): string
    {
        return 'Список преимуществ';
    }

    public static function getDescription(): string
    {
        return 'Заголовок и список пунктов с иконками (варианты доставки, способы оплаты, шаги «Как заказать»)';
    }

    public static function getSvg(): string
    {
        return '<svg viewBox="0 0 120 70" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="118" height="68" rx="6" fill="#fff" stroke="#ccd3dc"/><rect x="8" y="8" width="52" height="7" rx="3" fill="#1f2d3d" opacity=".8"/><rect x="8" y="24" width="100" height="16" rx="3" fill="#f1f3f5"/><circle cx="18" cy="32" r="6" fill="#2f6db5"/><rect x="30" y="29" width="52" height="6" rx="2" fill="#495057" opacity=".55"/><rect x="8" y="44" width="100" height="16" rx="3" fill="#f1f3f5"/><circle cx="18" cy="52" r="6" fill="#2f6db5"/><rect x="30" y="49" width="60" height="6" rx="2" fill="#495057" opacity=".55"/></svg>';
    }

    public static function getMarkupDoc(): string
    {
        return <<<'HTML'
<!-- обертка блока (awz-editor-block): MAR/PAD/RADIUS/BORDER/LAY/ALIGN/FONT блока, BLOCK_CLASS -->
<div class="awz-editor-list {BLOCK_CLASS} {токены блока}">
  <div class="awz-editor-list-wrap {WRAP_CLASS} {токены обёртки}" style="background:{WRAP_BG}">
    <!-- TITLE: тег TITLE_TAG, панель стилей поля TITLE (TITLE_* -> awz-edt-*), TITLE_COLOR/TITLE_BG, TITLE_CLASS -->
    <h2 class="awz-editor-list-title {TITLE_*}" data-prop="TITLE">{TITLE}</h2>
    <!-- сетка пунктов ITEMS: awz-edt-row row-cols-{COLS} g-3 g-lg-4; панель стилей ITEMS_* -->
    <div class="awz-edt-row row-cols-1 row-cols-sm-2 row-cols-xl-3 awz-edt-g-3 awz-edt-g-lg-4 {ITEMS_*}" data-prop="ITEMS">
      <!-- пункт (col) + карточка-строка: иконка (круг/квадрат ICON_STYLE) + заголовок/текст -->
      <div class="awz-edt-col">
        <div class="awz-editor-list-card awz-edt-border-0 awz-edt-h-100 awz-edt-d-flex awz-edt-align-items-center awz-edt-gap-3 awz-edt-p-3 awz-edt-p-lg-4" style="background:var(--theme-bg-grey,#f0fdf4)">
          <span class="awz-editor-list-ico awz-edt-d-inline-flex awz-edt-align-items-center awz-edt-justify-content-center awz-edt-flex-shrink-0">{ICON}</span>
          <div class="awz-editor-list-body">
            <div class="awz-editor-list-name awz-edt-fw-semibold">{TITLE пункта}</div>
            <div class="awz-editor-list-text">{TEXT пункта}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
HTML;
    }

    /** Пресет: «Варианты доставки» */
    public static function getPreset(): array
    {
        return [
            'params' => [
                'TITLE' => 'Варианты доставки',
                'TITLE_TAG' => 'h2',
                'COLS' => '3',
                'ICON_STYLE' => 'rounded',
                'ICON_SIZE' => '48',
                'ICON_BG' => '',
                'ICON_COLOR' => '#ffffff',
                'ITEMS_JSON' => Json::encode([
                    ['ICON' => 'fa fa-home', 'TITLE' => 'Самовывоз', 'TEXT' => ''],
                    ['ICON' => 'fa fa-motorcycle', 'TITLE' => 'Курьерская доставка', 'TEXT' => ''],
                    ['ICON' => 'fa fa-envelope', 'TITLE' => 'Почта', 'TEXT' => ''],
                ], JSON_UNESCAPED_UNICODE),
            ],
        ];
    }

    public static function getSettingsConfig(): array
    {
        return [
            'TITLE' => ['NAME' => 'Заголовок', 'TYPE' => 'STRING'],
            'ITEMS_JSON' => ['NAME' => 'Пункты списка (JSON или строки — по одной в строке)', 'TYPE' => 'TEXTAREA'],
            'COLS' => [
                'NAME' => 'Колонок в ряд (десктоп)',
                'TYPE' => 'SELECT',
                'DEFAULT' => '3',
                'OPTIONS' => ['1' => '1', '2' => '2', '3' => '3', '4' => '4'],
            ],
            'COLS_MOBILE' => [
                'NAME' => 'Колонок в ряд (мобильные, <576px)',
                'TYPE' => 'SELECT',
                'DEFAULT' => '1',
                'OPTIONS' => ['1' => '1', '2' => '2'],
            ],
            'COLS_SM' => [
                'NAME' => 'Колонок в ряд (от 576px)',
                'TYPE' => 'SELECT',
                'DEFAULT' => '2',
                'OPTIONS' => ['1' => '1', '2' => '2', '3' => '3'],
            ],
            'ICON_STYLE' => [
                'NAME' => 'Форма иконки',
                'TYPE' => 'SELECT',
                'DEFAULT' => 'rounded',
                'OPTIONS' => [
                    'rounded' => 'Круглая плашка (как в шаблоне)',
                    'rounded-square' => 'Скруглённый квадрат',
                    'plain' => 'Без плашки (только иконка)',
                ],
            ],
            'ICON_SIZE' => ['NAME' => 'Размер иконки (px / %)', 'TYPE' => 'STRING', 'DEFAULT' => '48'],
            'ICON_COLOR' => ['NAME' => 'Цвет иконки', 'TYPE' => 'STRING', 'DEFAULT' => '#ffffff'],
            'ICON_BG' => ['NAME' => 'Фон/цвет плашки иконки', 'TYPE' => 'STRING', 'DEFAULT' => ''],
            'SHOW_TEXT' => [
                'NAME' => 'Показывать описание пункта',
                'TYPE' => 'SELECT',
                'DEFAULT' => 'N',
                'OPTIONS' => ['N' => 'Нет (только заголовок)', 'Y' => 'Да'],
            ],
            // Общие настройки блока (стили)
            'BP' => ['NAME' => 'Брейкпоинты блока', 'TYPE' => 'SB'],
            'MAR' => ['NAME' => 'Отступы (m)', 'TYPE' => 'SB'],
            'PAD' => ['NAME' => 'Внутренние отступы (p)', 'TYPE' => 'SB'],
            'RADIUS' => ['NAME' => 'Скругления (rounded)', 'TYPE' => 'SB'],
            'BORDER' => ['NAME' => 'Границы', 'TYPE' => 'SB'],
            'GAP' => ['NAME' => 'Gap (в единицах)', 'TYPE' => 'SB'],
            'LAY' => ['NAME' => 'Расположение', 'TYPE' => 'SB'],
            'ALIGN' => ['NAME' => 'Выравнивание', 'TYPE' => 'SB'],
            'BORDER_STYLE' => ['NAME' => 'Стиль границы', 'TYPE' => 'SB'],
            'BORDER_COLOR' => ['NAME' => 'Цвет границы', 'TYPE' => 'SB'],

            'BLOCK_CLASS' => ['NAME' => 'Классы блока (awz-editor-block)', 'TYPE' => 'STRING'],
            'BG' => ['NAME' => 'Цвет фона блока (awz-editor-block)', 'TYPE' => 'SB'],
            'WRAP_CLASS' => ['NAME' => 'Классы контента (awz-editor-text)', 'TYPE' => 'STRING'],
            'WRAP_BG' => ['NAME' => 'Фон контента (awz-editor-text)', 'TYPE' => 'STRING'],
        ];
    }

    /** Заголовок блока: тег TITLE_TAG (в панели быстрых стилей) */
    protected function useTitleTag(): bool
    {
        return true;
    }

    /** Каскад стилей блока рендерится самим блоком */
    public function handlesWrapClass(): bool
    {
        return true;
    }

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
        if ($code === 'ITEMS_JSON') {
            return $this->getItemsFieldHtml($field);
        }
        if ($code === 'COLS' || $code === 'COLS_MOBILE' || $code === 'COLS_SM') {
            return $this->getColsFieldHtml($field, $code);
        }
        if ($code === 'ICON_STYLE') {
            return $this->getIconStyleFieldHtml($field);
        }
        return parent::getEditFieldHtml($code, $field);
    }

    /**
     * Иконка пункта в HTML: класс Font Awesome -> <i>, HTML/SVG -> как есть,
     * класс из разметки <i class="fas fa-store"></i> -> <i>.
     * Префиксы fas/far/fab нормализуются к fa: на сайте может быть подключен
     * Bitrix Font Awesome 4.7 (main/font-awesome.css), в котором классов fas/far/fab нет.
     */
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

    /**
     * Пункты списка: сохранённые пункты (иконка/заголовок/описание/ссылка с порядком)
     * + массовый ввод (JSON-массив или строки). Хранится в PARAMS[ITEMS_JSON] строкой JSON.
     */
    protected function getItemsFieldHtml(array $field): string
    {
        $items = $this->getItems();
        $rows = '';
        foreach ($items as $i => $it) {
            $ico = trim((string)($it['ICON'] ?? ''));
            $ttl = trim((string)($it['TITLE'] ?? ''));
            $txt = trim((string)($it['TEXT'] ?? ''));
            $lnk = trim((string)($it['LINK'] ?? ''));
            $rows .= '<div class="awz-list-row" data-idx="'.$i.'" style="display:flex;gap:8px;align-items:flex-start;margin-bottom:8px;padding:8px;border:1px solid #d5dbe3;border-radius:8px;background:#fff">'
                .'<span style="flex:0 0 38px;height:38px;display:inline-flex;align-items:center;justify-content:center;border-radius:50%;background:#2f6db5;color:#fff;font-size:15px">'
                .(trim($ico) !== '' ? $this->renderIconHtml($ico, 'font-size:15px') : '&bull;')
                .'</span>'
                .'<div style="flex:1;min-width:0">'
                .'<input type="text" class="awz-editor-input" data-field="ITEMS_JSON['.$i.'][ICON]" value="'.htmlspecialcharsbx($ico).'" placeholder="Иконка: fas fa-store или &lt;i class=&quot;fas fa-store&quot;&gt;&lt;/i&gt;">'
                .'<input type="text" class="awz-editor-input" data-field="ITEMS_JSON['.$i.'][TITLE]" value="'.htmlspecialcharsbx($ttl).'" placeholder="Заголовок пункта" style="margin-top:6px">'
                .'<input type="text" class="awz-editor-input" data-field="ITEMS_JSON['.$i.'][TEXT]" value="'.htmlspecialcharsbx($txt).'" placeholder="Описание (необязательно)" style="margin-top:6px">'
                .'<input type="text" class="awz-editor-input" data-field="ITEMS_JSON['.$i.'][LINK]" value="'.htmlspecialcharsbx($lnk).'" placeholder="Ссылка (необязательно)" style="margin-top:6px">'
                .'</div>'
                .'<div style="flex:0 0 auto;display:flex;gap:2px;align-items:center">'
                .'<button type="button" onclick="awzListMove(this,-1)" title="Переместить выше" style="cursor:pointer;border:1px solid #d5dbe3;border-radius:4px;background:#fff;padding:2px 6px">&#8593;</button>'
                .'<button type="button" onclick="awzListMove(this,1)" title="Переместить ниже" style="cursor:pointer;border:1px solid #d5dbe3;border-radius:4px;background:#fff;padding:2px 6px">&#8595;</button>'
                .'<label title="Удалить пункт" style="display:flex;gap:4px;align-items:center;color:#c00;cursor:pointer;margin-left:6px"><input type="checkbox" data-del="1">&#10005;</label>'
                .'</div>'
                .'</div>';
        }
        $raw = (string)$this->getParam('ITEMS_JSON', '');
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Пункты списка')).'</label>'
            .'<a href="#" class="awz-field-styles-link">стили</a></div>'
            .$this->sbStylesPanel('ITEMS', 'Пункты')
            .'<div class="awz-list-rows">'.$rows.'</div>'
            .'<button type="button" id="awzListAddRow" style="margin-top:8px;cursor:pointer;border:1px solid #2f6db5;border-radius:6px;background:#eef4fb;color:#1d4f8a;padding:6px 12px;font-size:12px">+ Добавить пункт</button>'
            .'<div style="font-size:12px;color:#697480;margin:6px 0">Каждый пункт — заголовок (обязательно), иконка (класс Font Awesome, например '
            .'<code>fas fa-store</code>, либо HTML <code>&lt;i class="fas fa-store"&gt;&lt;/i&gt;</code>), описание и ссылка. Порядок меняется стрелками.</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="ITEMS_JSON" id="awzListJson" value="'.htmlspecialcharsbx($this->encodeItemsFromForm($items)).'">'
            .'<script>
function awzListCollect(){
    var root = document.querySelector(".awz-list-rows");
    var list = [];
    if (root) {
        root.querySelectorAll(".awz-list-row").forEach(function(row){
            var del = row.querySelector("[data-del]");
            if (del && del.checked) return;
            var g = function(k){ var inp = row.querySelector("[data-field$=\'["+k+"]\']"); return inp ? String(inp.value || "").trim() : ""; };
            var it = {ICON: g("ICON"), TITLE: g("TITLE"), TEXT: g("TEXT"), LINK: g("LINK")};
            if (it.ICON || it.TITLE || it.TEXT || it.LINK) list.push(it);
        });
    }
    var out = document.getElementById("awzListJson");
    if (out) out.value = JSON.stringify(list);
}
function awzListMove(btn, dir){
    var row = btn.closest(".awz-list-row");
    if (!row) return;
    var sib = dir < 0 ? row.previousElementSibling : row.nextElementSibling;
    if (!sib) return;
    sib.parentNode.insertBefore(row, dir < 0 ? sib : sib.nextSibling);
    awzListCollect();
}
(function(){
    var root = document.querySelector(".awz-list-rows");
    if (!root) return;
    root.addEventListener("input", awzListCollect);
    root.addEventListener("change", awzListCollect);
    var add = document.getElementById("awzListAddRow");
    if (add) add.addEventListener("click", function(){
        var div = document.createElement("div");
        div.className = "awz-list-row";
        div.style.cssText = "display:flex;gap:8px;align-items:flex-start;margin-bottom:8px;padding:8px;border:1px solid #d5dbe3;border-radius:8px;background:#fff";
        div.innerHTML = "<span style=\'flex:0 0 38px;height:38px;display:inline-flex;align-items:center;justify-content:center;border-radius:50%;background:#2f6db5;color:#fff\'>&bull;</span>"
            + "<div style=\'flex:1;min-width:0\'>"
            + "<input type=\'text\' class=\'awz-editor-input\' data-field=\'ITEMS_JSON[][ICON]\' placeholder=\'Иконка: fas fa-store или &lt;i class=&quot;fas fa-store&quot;&gt;&lt;/i&gt;\'>"
            + "<input type=\'text\' class=\'awz-editor-input\' data-field=\'ITEMS_JSON[][TITLE]\' placeholder=\'Заголовок пункта\' style=\'margin-top:6px\'>"
            + "<input type=\'text\' class=\'awz-editor-input\' data-field=\'ITEMS_JSON[][TEXT]\' placeholder=\'Описание (необязательно)\' style=\'margin-top:6px\'>"
            + "<input type=\'text\' class=\'awz-editor-input\' data-field=\'ITEMS_JSON[][LINK]\' placeholder=\'Ссылка (необязательно)\' style=\'margin-top:6px\'>"
            + "</div>"
            + "<div style=\'flex:0 0 auto;display:flex;gap:2px;align-items:center\'>"
            + "<button type=\'button\' onclick=\'awzListMove(this,-1)\' title=\'Переместить выше\' style=\'cursor:pointer;border:1px solid #d5dbe3;border-radius:4px;background:#fff;padding:2px 6px\'>&#8593;</button>"
            + "<button type=\'button\' onclick=\'awzListMove(this,1)\' title=\'Переместить ниже\' style=\'cursor:pointer;border:1px solid #d5dbe3;border-radius:4px;background:#fff;padding:2px 6px\'>&#8595;</button>"
            + "<label title=\'Удалить пункт\' style=\'display:flex;gap:4px;align-items:center;color:#c00;cursor:pointer;margin-left:6px\'><input type=\'checkbox\' data-del=\'1\'>&#10005;</label></div>";
        root.appendChild(div);
    });
})();
</script>'
            .'</div></div>';
    }

    /**
     * Пункты из PARAMS[ITEMS_JSON]: JSON-массив {ICON, TITLE, TEXT, LINK} или строки.
     * @return array<int, array{ICON:string,TITLE:string,TEXT:string,LINK:string}>
     */
    public function getItems(): array
    {
        $raw = (string)$this->getParam('ITEMS_JSON', '');
        $decoded = null;
        if ($raw !== '') {
            try {
                $decoded = Json::decode($raw);
            } catch (\Throwable $e) {
                $decoded = null;
            }
        }
        if (!is_array($decoded)) {
            $decoded = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw) ?: []), fn($s) => $s !== '');
        }
        $items = [];
        foreach ($decoded as $it) {
            if (is_array($it)) {
                $items[] = [
                    'ICON' => trim((string)($it['ICON'] ?? $it['icon'] ?? '')),
                    'TITLE' => trim((string)($it['TITLE'] ?? $it['title'] ?? $it['NAME'] ?? '')),
                    'TEXT' => trim((string)($it['TEXT'] ?? $it['text'] ?? $it['DESC'] ?? '')),
                    'LINK' => trim((string)($it['LINK'] ?? $it['link'] ?? $it['URL'] ?? '')),
                ];
            } else {
                $s = trim((string)$it);
                if ($s !== '') $items[] = ['ICON' => '', 'TITLE' => $s, 'TEXT' => '', 'LINK' => ''];
            }
        }
        return $items;
    }

    protected function itemsRawIsJson(string $raw): bool
    {
        $raw = trim($raw);
        if ($raw === '' || $raw[0] !== '[') return false;
        try {
            return is_array(Json::decode($raw));
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function encodeItemsFromForm(array $items): string
    {
        $out = [];
        foreach ($items as $it) {
            $row = array_filter($it, fn($v) => (string)$v !== '');
            if ($row) $out[] = $row;
        }
        return $out ? Json::encode($out) : '';
    }

    /** Поле «Колонок в ряд» - иконки-пресеты сетки (COLS / COLS_MOBILE / COLS_SM) */
    protected function getColsFieldHtml(array $field, string $code = 'COLS'): string
    {
        $optsMap = ['COLS' => [1, 2, 3, 4], 'COLS_MOBILE' => [1, 2], 'COLS_SM' => [1, 2, 3]];
        $defMap = ['COLS' => 3, 'COLS_MOBILE' => 1, 'COLS_SM' => 2];
        if (!isset($optsMap[$code])) $code = 'COLS';
        $opts = $optsMap[$code];
        $idSuffix = strtolower($code);
        $current = (int)$this->getParam($code, $defMap[$code]);
        if (!in_array($current, $opts, true)) $current = $defMap[$code];
        $btns = '';
        foreach ($opts as $n) {
            $cells = '';
            $cellW = round(24 / $n, 1) - 1;
            $x = 2;
            for ($i = 0; $i < $n; $i++) {
                $cells .= '<rect x="'.$x.'" y="4" width="'.$cellW.'" height="12" rx="1"/>';
                $x += $cellW + 1;
            }
            $btns .= '<button type="button" data-cols="'.$n.'" title="'.$n.' в ряд"'
                .' style="cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:2px;padding:6px 10px;'
                .'border:1px solid '.($n === $current ? '#2f6db5' : '#d5dbe3').';border-radius:6px;background:'
                .($n === $current ? '#eef4fb' : '#fff').';color:#3a4653;font-size:11px">'
                .'<svg width="28" height="20" xmlns="http://www.w3.org/2000/svg">'
                .'<g fill="'.($n === $current ? '#2f6db5' : '#9aa7b5').'">'.$cells.'</g></svg>'
                .'<span>'.$n.'</span>'
                .'</button>';
        }
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Колонок в ряд')).'</label></div>'
            .'<div id="awzListCols_'.$idSuffix.'" style="display:flex;gap:6px;flex-wrap:wrap">'.$btns.'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="'.$code.'" id="awzListColsVal_'.$idSuffix.'" value="'.$current.'">'
            .'<script>
document.getElementById("awzListCols_'.$idSuffix.'").addEventListener("click", function(e){
    var btn = e.target.closest ? e.target.closest("button[data-cols]") : null;
    if (!btn) return;
    document.getElementById("awzListColsVal_'.$idSuffix.'").value = btn.getAttribute("data-cols");
    this.querySelectorAll("button[data-cols]").forEach(function(b){
        var active = b === btn;
        b.style.borderColor = active ? "#2f6db5" : "#d5dbe3";
        b.style.background = active ? "#eef4fb" : "#fff";
        var g = b.querySelector("svg g");
        if (g) g.setAttribute("fill", active ? "#2f6db5" : "#9aa7b5");
    });
});
</script>'
            .'</div></div>';
    }

    /** Поле «Форма иконки» - пресеты (круглая плашка / квадрат / без плашки) */
    protected function getIconStyleFieldHtml(array $field): string
    {
        $cur = (string)$this->getParam('ICON_STYLE', 'rounded');
        $opts = ['rounded' => 'Круг', 'rounded-square' => 'Квадрат', 'plain' => 'Без плашки'];
        $btns = '';
        foreach ($opts as $k => $label) {
            $active = $k === $cur;
            $radius = $k === 'rounded' ? '50%' : ($k === 'rounded-square' ? '8px' : '0');
            $bg = $k === 'plain' ? 'transparent' : '#2f6db5';
            $btns .= '<button type="button" data-is="'.$k.'" title="'.htmlspecialcharsbx($label).'" style="cursor:pointer;display:flex;align-items:center;gap:8px;padding:6px 10px;border:1px solid '.($active ? '#2f6db5' : '#d5dbe3').';border-radius:6px;background:'.($active ? '#eef4fb' : '#fff').';color:#3a4653;font-size:12px">'
                .'<span style="display:inline-block;width:22px;height:22px;border-radius:'.$radius.';background:'.$bg.';border:'.($k === 'plain' ? '1px dashed #9aa7b5' : 'none').'"></span>'
                .'<span>'.htmlspecialcharsbx($label).'</span></button>';
        }
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Форма иконки')).'</label></div>'
            .'<div id="awzListIcoStyle" style="display:flex;gap:6px;flex-wrap:wrap">'.$btns.'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="ICON_STYLE" id="awzListIcoStyleVal" value="'.htmlspecialcharsbx($cur).'">'
            .'<script>
document.getElementById("awzListIcoStyle").addEventListener("click", function(e){
    var btn = e.target.closest ? e.target.closest("button[data-is]") : null;
    if (!btn) return;
    document.getElementById("awzListIcoStyleVal").value = btn.getAttribute("data-is");
    this.querySelectorAll("button[data-is]").forEach(function(b){
        b.style.borderColor = b === btn ? "#2f6db5" : "#d5dbe3";
        b.style.background = b === btn ? "#eef4fb" : "#fff";
    });
});
</script>'
            .'</div></div>';
    }

    public function getViewHtml(): string
    {
        $title = trim((string)$this->getParam('TITLE', ''));
        $items = $this->getItems();
        if ($title === '' && $items === []) return '';

        $tag = (string)$this->getParam('TITLE_TAG', 'h2');
        if (!in_array($tag, ['h1', 'h2', 'h3', 'h4', 'p', 'b'], true)) $tag = 'h2';

        // стили блока (корневая обёртка)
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

        $blockCls = ['awz-editor-list'];
        $blockClassExtra = trim((string)$this->getParam('BLOCK_CLASS', ''));
        if ($blockClassExtra !== '') $blockCls[] = $blockClassExtra;
        foreach ($blockTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $blockCls[] = $c;
        }
        $blockBg = trim((string)$this->getParam('BG', ''));
        $blockStyle = ($blockBg !== '' ? 'background:'.htmlspecialcharsbx($blockBg).';' : '').$blockBorderStyle.$blockAlignStyle;
        $blockStyleAttr = $blockStyle !== '' ? ' style="'.$blockStyle.'"' : '';

        $wrapCls = trim((string)$this->getParam('WRAP_CLASS', ''));
        $wrapBg = trim((string)$this->getParam('WRAP_BG', ''));
        $wrapStyleAttr = $wrapBg !== '' ? ' style="background:'.htmlspecialcharsbx($wrapBg).';"' : '';

        // заголовок (TITLE_*): шрифт/цвет/отступы
        $titleCls = $this->sbFontClasses('TITLE', [
            'size' => ['awz-edt-font-24', 'awz-edt-font-lg-30'],
            'weight' => ['awz-edt-fw-semibold'],
        ]);
        $titleCls[] = 'awz-editor-list-title';
        $titleCustomCls = trim((string)$this->getParam('TITLE_CLASS', ''));
        if ($titleCustomCls !== '') $titleCls[] = $titleCustomCls;
        foreach ($this->sbFieldWrapTokens('TITLE', true) as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $titleCls[] = $c;
        }
        if (!$this->sbHasSpacing(['TITLE_MAR', 'TITLE_PAD'])) {
            $titleCls[] = 'awz-edt-mb-3';
            $titleCls[] = 'awz-edt-mb-lg-4';
        }
        $titleStyleAttr = $this->sbFieldWrapStyle('TITLE', $this->sbFieldBgCss('TITLE'), true);
        $titleHtml = $title !== ''
            ? '<'.$tag.' class="'.htmlspecialcharsbx(trim(implode(' ', array_unique($titleCls)))).'"'.$this->awzPropAttr('TITLE').$titleStyleAttr.'>'.htmlspecialcharsbx($title).'</'.$tag.'>'
            : '';

        // сетка: колонки по устройствам (как в шаблоне: row-cols-1 sm-2 xl-3 + g-3 g-lg-4) + панель стилей ITEMS_*
        $cols = (int)$this->getParam('COLS', 3);
        if (!in_array($cols, [1, 2, 3, 4], true)) $cols = 3;
        $colsMobile = (int)$this->getParam('COLS_MOBILE', 1);
        if (!in_array($colsMobile, [1, 2], true)) $colsMobile = 1;
        $colsSm = (int)$this->getParam('COLS_SM', 2);
        if (!in_array($colsSm, [1, 2, 3], true)) $colsSm = 2;
        $colsMd = $cols >= 3 ? 3 : $cols;
        $itemsTokens = $this->sbFieldWrapTokens('ITEMS', true);
        $itemsCls = [
            'awz-edt-row', 'awz-edt-g-3', 'awz-edt-g-lg-4',
            'awz-edt-row-cols-'.$colsMobile,
            'awz-edt-row-cols-sm-'.$colsSm,
            'awz-edt-row-cols-md-'.$colsMd,
            'awz-edt-row-cols-xl-'.$cols,
        ];
        $itemsCustomCls = trim((string)($this->getParam('ITEMS_CLASS', '')));
        if ($itemsCustomCls !== '') $itemsCls[] = $itemsCustomCls;
        foreach ($itemsTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $itemsCls[] = $c;
        }
        $itemsStyleAttr = $this->sbFieldWrapStyle('ITEMS', $this->sbFieldBgCss('ITEMS'), true);

        // иконка: круглая плашка / квадрат / без плашки
        $iconStyle = (string)$this->getParam('ICON_STYLE', 'rounded');
        if (!in_array($iconStyle, ['rounded', 'rounded-square', 'plain'], true)) $iconStyle = 'rounded';
        $iconSize = trim((string)$this->getParam('ICON_SIZE', '48'));
        if ($iconSize !== '' && preg_match('/^\d+(\.\d+)?$/', $iconSize)) $iconSize .= 'px';
        if ($iconSize === '' || !preg_match('/^\d+(\.\d+)?(px|%|rem|em)$/', $iconSize)) $iconSize = '48px';
        $iconColor = trim((string)$this->getParam('ICON_COLOR', ''));
        $iconBg = trim((string)$this->getParam('ICON_BG', ''));
        $showText = (string)$this->getParam('SHOW_TEXT', 'N') === 'Y';
        $iconStyleCss = '';
        if ($iconStyle !== 'plain') {
            $iconStyleCss = 'width:'.htmlspecialcharsbx($iconSize).';height:'.htmlspecialcharsbx($iconSize).';'
                .'border-radius:'.($iconStyle === 'rounded' ? '50%' : '8px').';'
                .'background:'.htmlspecialcharsbx($iconBg !== '' ? $iconBg : 'var(--theme-color-primary, #2f6db5)').';'
                .'color:'.htmlspecialcharsbx($iconColor !== '' ? $iconColor : '#ffffff').';';
        }

        $cardsHtml = '';
        foreach ($items as $it) {
            $ico = trim((string)$it['ICON']);
            $icoHtml = '';
            if ($ico !== '') {
                $icoHtml = $this->renderIconHtml($ico, 'font-size:calc('.htmlspecialcharsbx($iconSize).' / 2)');
            }
            $t = trim((string)$it['TITLE']);
            $x = trim((string)$it['TEXT']);
            $lnk = trim((string)$it['LINK']);

            $body = '<div class="awz-editor-list-body">'
                .($t !== '' ? '<div class="awz-editor-list-name awz-edt-fw-semibold awz-edt-font-16 awz-edt-font-lg-18">'.htmlspecialcharsbx($t).'</div>' : '')
                .(($showText && $x !== '') ? '<div class="awz-editor-list-text awz-edt-font-14 awz-edt-font-lg-16">'.htmlspecialcharsbx($x).'</div>' : '')
                .'</div>';
            $card = '<div class="awz-editor-list-card awz-edt-border-0 awz-edt-h-100 awz-edt-d-flex awz-edt-align-items-center awz-edt-gap-3 awz-edt-p-3 awz-edt-p-lg-4" style="background:var(--theme-bg-grey,#f0fdf4)">'
                .($ico !== '' ? '<span class="awz-editor-list-ico awz-edt-d-inline-flex awz-edt-align-items-center awz-edt-justify-content-center awz-edt-flex-shrink-0" style="'.$iconStyleCss.'">'.$icoHtml.'</span>' : '')
                .$body
                .'</div>';
            if ($lnk !== '') {
                $card = '<a href="'.htmlspecialcharsbx($lnk).'" class="awz-editor-list-link awz-edt-text-decoration-none awz-edt-d-block awz-edt-h-100">'.$card.'</a>';
            }
            $cardsHtml .= '<div class="awz-edt-col">'.$card.'</div>';
        }

        return '<div class="'.htmlspecialcharsbx(trim(implode(' ', $blockCls))).'"'.$this->awzIdAttr().$this->awzPropAttr('default').$blockStyleAttr.'>'
            .'<div class="awz-editor-list-wrap'.($wrapCls !== '' ? ' '.htmlspecialcharsbx($wrapCls) : '').'"'.$wrapStyleAttr.'>'
            .$titleHtml
            .($cardsHtml !== '' ? '<div class="'.htmlspecialcharsbx(trim(implode(' ', $itemsCls))).'"'.$this->awzPropAttr('ITEMS').$itemsStyleAttr.'>'.$cardsHtml.'</div>' : '')
            .'</div>'
            .'</div>'
            .'<style>'
            .'.awz-editor-list-card{transition:box-shadow .15s ease}'
            .'.awz-editor-list-name{color:var(--theme-color-black-primary,#0a150a);line-height:1.25}'
            .'.awz-editor-list-text{color:var(--theme-color-black-text,#4a6a4a);margin-top:.25rem;line-height:1.45}'
            .'.awz-editor-list-link:hover .awz-editor-list-card{box-shadow:0 6px 18px rgba(15,23,42,.12)}'
            .'</style>';
    }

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
