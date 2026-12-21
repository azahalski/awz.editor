<?php
namespace Awz\Editor\Items\Advantages\Items;

use Awz\Editor\ItemBase;
use Awz\Editor\Logger;
use Bitrix\Main\Web\Json;

/**
 * Блок «Преимущества бренда»:
 * - фон блока - DETAIL_PICTURE элемента;
 * - заголовок - параметр TITLE;
 * - пункты - изображения из свойства MORE_PHOTOS,
 *   заголовок/описание каждого пункта - PARAMS[ITEMS][<fileId>][TITLE|TEXT].
 */
class Advantages extends ItemBase
{
    public static function getTitle(): string
    {
        return 'Преимущества';
    }

    public static function getDescription(): string
    {
        return 'Секция с фоновым изображением (DETAIL_PICTURE), заголовком и пунктами: картинка (MORE_PHOTOS) + заголовок + описание';
    }

    /**
     * HTML-разметка блока: куда применяется каждый параметр
     */
    public static function getMarkupDoc(): string
    {
        return <<<'HTML'
<!-- обертка блока: PAD/MAR/RADIUS/BORDER/LAY/ALIGN/FONT блока, BG (по умолч. #0d1826), BLOCK_CLASS -->
<div class="awz-editor-adv awz-edt-position-relative awz-edt-overflow-hidden {BLOCK_CLASS} {токены блока}" style="background:{BG}">
  <img src="{BGPICTURE}" class="awz-edt-position-absolute awz-edt-top-0 awz-edt-start-0 awz-edt-w-100 awz-edt-h-100"> <div class="awz-edt-position-absolute awz-edt-top-0 awz-edt-start-0 awz-edt-w-100 awz-edt-h-100" style="background:rgba(5,12,24,{OVERLAY})"></div>
  <div class="{WRAP_CLASS} awz-edt-py-5 awz-edt-position-relative">
    <!-- TITLE: TITLE_* из панели стилей поля (MAR/PAD/LAY/RADIUS/BORDER/ALIGN/FONT_*, TITLE_BG, TITLE_COLOR) -->
    <h2 class="awz-font-title awz-edt-font-28 awz-edt-font-lg-36 awz-edt-fw-bold awz-edt-text-white {TITLE_* -> awz-edt-*}" style="...">{TITLE}</h2>
    <!-- контейнер пунктов ITEMS_* (MAR/PAD/RADIUS/BORDER/GAP/LAY, ITEMS_BG, ITEMS_ALIGN) -->
    <div class="awz-edt-row awz-edt-gx-4 awz-edt-gy-5 {ITEMS_* -> awz-edt-*}" style="background:{ITEMS_BG}">
      <!-- каждый пункт ITEM_*: колонка awz-edt-col awz-edt-col-12 awz-edt-col-md-6 awz-edt-col-lg-{n из COLS}, MAR/PAD/RADIUS/BORDER/ALIGN/LAY, ITEM_BG; картинка ICON_* (ICON_H, ICON_BG, MAR/PAD/RADIUS/BORDER/LAY) -->
      <div class="awz-edt-col awz-edt-col-12 awz-edt-col-md-6 awz-edt-col-lg-4 awz-edt-text-center {ITEM_* -> awz-edt-*}" style="background:{ITEM_BG}">
        <img class="awz-adv-ico {ICON_* -> awz-edt-*}" style="height:{ICON_H}">
        <div class="awz-edt-font-20 awz-edt-font-lg-24 awz-edt-fw-bold" style="color:{ACCENT}">{TITLE пункта}</div>
        <div class="awz-edt-font-16">{TEXT пункта}</div>
      </div>
    </div>
  </div>
</div>
HTML;
    }
    public static function getSvg(): string
    {
        return '<svg viewBox="0 0 120 70" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="118" height="68" rx="6" fill="#1b2735"/><rect x="8" y="8" width="60" height="7" rx="3" fill="#fff" opacity=".85"/><circle cx="25" cy="35" r="8" fill="#ffd500"/><rect x="10" y="50" width="30" height="4" rx="2" fill="#fff" opacity=".7"/><circle cx="60" cy="35" r="8" fill="#ffd500"/><rect x="45" y="50" width="30" height="4" rx="2" fill="#fff" opacity=".7"/><circle cx="95" cy="35" r="8" fill="#ffd500"/><rect x="80" y="50" width="30" height="4" rx="2" fill="#fff" opacity=".7"/></svg>';
    }

    /** Пресет: заголовок/акцент и картинки-заготовки (фон + иконки пунктов) */
    public static function getPreset(): array
    {
        return [
            'params' => ['TITLE' => 'Преимущества', 'ACCENT' => '#ffd500', 'COLS' => '3'],
            'detail_picture' => 'bg.svg',
            'props' => ['MORE_PHOTOS' => ['icon-1.svg', 'icon-2.svg', 'icon-3.svg']],
        ];
    }

    public static function getSettingsConfig(): array
    {
        return [
            'TITLE' => ['NAME' => 'Заголовок блока', 'TYPE' => 'STRING'],
            'ITEMS' => ['NAME' => 'Пункты (изображения MORE_PHOTOS + заголовок/описание)', 'TYPE' => 'CUSTOM'],
            'BGPICTURE' => ['NAME' => 'Фоновое изображение (DETAIL_PICTURE)', 'TYPE' => 'FILE'],
            'ACCENT' => ['NAME' => 'Цвет заголовков пунктов', 'TYPE' => 'STRING', 'DEFAULT' => '#ffd500'],
            'OVERLAY' => ['NAME' => 'Затемнение фона (0-1)', 'TYPE' => 'STRING', 'DEFAULT' => '0.7'],
            'COLS' => [
                'NAME' => 'Пунктов в ряд',
                'TYPE' => 'SELECT',
                'DEFAULT' => '3',
                'OPTIONS' => [
                    '1' => '1',
                    '2' => '2',
                    '3' => '3',
                    '4' => '4',
                ],
            ],
            'ICON_H' => ['NAME' => 'Высота иконок (px/%/vh, пусто - авто)', 'TYPE' => 'STRING'],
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

    /** Коды настроек, рендеримые суперблок-виджетами (панель «Оформление блока») */
    protected const SB_CODES = ['BP', 'MAR', 'PAD', 'RADIUS', 'BORDER', 'GAP', 'BG', 'ALIGN', 'BORDER_STYLE', 'BORDER_COLOR', 'BLOCK_CLASS', 'WRAP_CLASS', 'WRAP_BG'];

    /** Простые поля без панели «стили» */
    protected const NO_STYLES = ['ACCENT', 'OVERLAY', 'COLS'];

    /** Брейкпоинты виджетов (def = все устройства) */
    protected const SB_BPS = ['def', 'sm', 'md', 'lg', 'xl'];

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
        if ($code === 'ITEMS') {
            return $this->getItemsFieldHtml($field);
        }
        if ($code === 'COLS') {
            return $this->getColsFieldHtml($field);
        }
        if ($code === 'ICON_H') {
            return $this->getIconFieldHtml($field);
        }
        if ($code === 'BGPICTURE') {
            return $this->getBgFieldHtml($field);
        }
        return parent::getEditFieldHtml($code, $field);
    }

    /** URL фонового изображения (DETAIL_PICTURE элемента) */
    protected function getBgUrl(): string
    {
        $fileId = (int)($this->getRaw()['DETAIL_PICTURE'] ?? 0);
        if ($fileId <= 0) return '';
        $path = \CFile::GetPath($fileId);
        return is_string($path) ? $path : '';
    }

    /** id изображений пунктов (свойство MORE_PHOTOS, порядок как в свойстве) */
    protected function getPhotoIds(): array
    {
        $value = $this->getRaw()['PROPERTIES']['MORE_PHOTOS']['VALUE'] ?? null;
        if (!is_array($value)) $value = [$value];
        return array_map('intval', array_filter(array_map('strval', $value)));
    }

    /**
     * Порядок пунктов: PARAMS[ITEMS_ORDER] (строка id через запятую, задается стрелками
     * в форме) поверх порядка свойства; новые/недостающие id добавляются в конец.
     */
    protected function getOrderedPhotoIds(): array
    {
        $ids = $this->getPhotoIds();
        $order = $this->getParam('ITEMS_ORDER', '');
        $ordered = [];
        if (is_string($order) && $order !== '') {
            foreach (explode(',', $order) as $fid) {
                $fid = (int)trim($fid);
                if ($fid > 0 && in_array($fid, $ids, true) && !in_array($fid, $ordered, true)) {
                    $ordered[] = $fid;
                }
            }
        }
        foreach ($ids as $fid) {
            if (!in_array($fid, $ordered, true)) $ordered[] = $fid;
        }
        return $ordered;
    }

    /** Заголовки/описания пунктов из PARAMS[ITEMS] (строка-JSON или массив) */
    protected function getItemsData(): array
    {
        $items = $this->getParam('ITEMS', []);
        if (is_string($items) && $items !== '') {
            try {
                $items = Json::decode($items);
            } catch (\Throwable $e) {
                $items = [];
            }
        }
        return is_array($items) ? $items : [];
    }

    /**
     * Поле пунктов: мультизагрузка изображений (MORE_PHOTOS) + заголовок/описание
     * для каждого уже загруженного файла (PARAMS[ITEMS][<fileId>]).
     */
    protected function getItemsFieldHtml(array $field): string
    {
        self::ensureSvgUpload();
        // свежая перечитка: сырой raw может быть закеширован в инстансе,
        // а строки должны отражать актуальное состояние MORE_PHOTOS
        $row = static::loadRow($this->id);
        $value = $row['PROPERTIES']['MORE_PHOTOS']['VALUE'] ?? null;
        if (!is_array($value)) $value = [$value];
        $ids = array_map('intval', array_filter(array_map('strval', $value)));
        // порядок из PARAMS[ITEMS_ORDER] поверх порядка свойства
        $ordered = [];
        $order = $this->getParam('ITEMS_ORDER', '');
        if (is_string($order) && $order !== '') {
            foreach (explode(',', $order) as $fid) {
                $fid = (int)trim($fid);
                if ($fid > 0 && in_array($fid, $ids, true) && !in_array($fid, $ordered, true)) $ordered[] = $fid;
            }
        }
        foreach ($ids as $fid) {
            if (!in_array($fid, $ordered, true)) $ordered[] = $fid;
        }
        $ids = $ordered;
        $items = $this->getItemsData();
        $rows = '';
        foreach ($ids as $fileId) {
            $info = \CFile::GetFileArray($fileId);
            if (!$info) continue;
            $t = (string)($items[$fileId]['TITLE'] ?? '');
            $x = (string)($items[$fileId]['TEXT'] ?? '');
            $rows .= '<div class="awz-adv-row" data-id="'.$fileId.'" style="display:flex;gap:10px;align-items:flex-start;margin-bottom:10px;padding:10px;border:1px solid #d5dbe3;border-radius:8px;background:#fff">'
                .'<img src="'.htmlspecialcharsbx((string)$info['SRC']).'" alt="" style="height:48px;width:auto;max-width:80px;object-fit:contain;flex:0 0 auto">'
                .'<div style="flex:1;min-width:0">'
                .'<input type="text" class="awz-editor-input" data-field="ITEMS['.$fileId.'][TITLE]" value="'.htmlspecialcharsbx($t).'" placeholder="Заголовок пункта">'
                .'<textarea class="awz-editor-input" data-field="ITEMS['.$fileId.'][TEXT]" placeholder="Описание пункта" style="min-height:70px;resize:vertical;margin-top:6px">'.htmlspecialcharsbx($x).'</textarea>'
                .'</div>'
                .'<div style="flex:0 0 auto;display:flex;gap:2px;align-items:center">'
                .'<button type="button" onclick="awzAdvMove(this,-1)" title="Переместить выше" style="cursor:pointer;border:1px solid #d5dbe3;border-radius:4px;background:#fff;padding:2px 6px">&#8593;</button>'
                .'<button type="button" onclick="awzAdvMove(this,1)" title="Переместить ниже" style="cursor:pointer;border:1px solid #d5dbe3;border-radius:4px;background:#fff;padding:2px 6px">&#8595;</button>'
                .'<label style="display:flex;gap:4px;align-items:center;color:#c00;cursor:pointer;margin-left:6px" title="Удалить изображение из блока">'
                .'<input type="checkbox" name="file[ITEMS]['.$fileId.'][del]" value="Y">'
                .'<input type="hidden" name="file[ITEMS]['.$fileId.'][old_id]" value="'.$fileId.'">'
                .'&#10005;</label>'
                .'</div>'
                .'</div>';
        }
        $input = \Bitrix\Main\UI\FileInput::createInstance([
            'name' => 'file[ITEMS]',
            'description' => false,
            'upload' => true,
            'allowUpload' => 'F',
            'allowUploadExt' => 'jpg,jpeg,png,webp,svg,gif',
            'medialib' => false,
            'fileDialog' => false,
            'cloud' => false,
            'delete' => true,
            'maxCount' => 0,
            'maxSize' => 536870912,
        ]);
        $hint = '<div style="margin-bottom:8px;font-size:12px;color:#697480">Заголовок и описание редактируются у уже сохраненных изображений. '
            .'Новые изображения после сохранения получат поля заголовка/описания при повторном открытии настроек блока.</div>';
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Изображения пунктов')).'</label>'
            .'<a href="#" class="awz-field-styles-link">стили</a></div>'
            .$this->sbStylesPanel('ITEMS', 'Пункты')
            .$hint
            .'<input type="hidden" class="awz-editor-input" data-field="ITEMS_ORDER" id="awzAdvOrder" value="'.htmlspecialcharsbx(implode(',', $ids)).'">'
            .$rows
            .'<div style="margin-top:10px">'.$input->show([]).'</div>'
            .'<script>
function awzAdvMove(btn, dir){
    var row = btn.closest(".awz-adv-row");
    if (!row) return;
    // сосед только среди строк пунктов (рядом в DOM есть скрытые инпуты и загрузчик)
    var sib = dir < 0 ? row.previousElementSibling : row.nextElementSibling;
    while (sib && !(sib.classList && sib.classList.contains("awz-adv-row"))) {
        sib = dir < 0 ? sib.previousElementSibling : sib.nextElementSibling;
    }
    if (!sib) return;
    sib.parentNode.insertBefore(row, dir < 0 ? sib : sib.nextSibling);
    awzAdvSync(row);
}
function awzAdvSync(row){
    var field = row && row.closest ? row.closest(".awz-field") : null;
    var root = field || document;
    var ids = [];
    root.querySelectorAll(".awz-adv-row").forEach(function(r){ ids.push(r.getAttribute("data-id")); });
    var inp = root.querySelector("#awzAdvOrder") || document.getElementById("awzAdvOrder");
    if (inp) inp.value = ids.join(",");
}
</script>'
            .'</div></div>';
    }

    /** Поле «Пунктов в ряд» - иконки-пресеты сетки вместо списка */
    protected function getColsFieldHtml(array $field): string
    {
        $current = (int)$this->getParam('COLS', 3);
        if (!in_array($current, [1, 2, 3, 4], true)) $current = 3;
        $btns = '';
        foreach ([1, 2, 3, 4] as $n) {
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
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Пунктов в ряд')).'</label>'
            .'<a href="#" class="awz-field-styles-link">стили</a></div>'
            .$this->sbStylesPanel('ITEM', 'Пункт')
            .'<div id="awzAdvCols" style="display:flex;gap:6px;flex-wrap:wrap">'.$btns.'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="COLS" id="awzAdvColsVal" value="'.$current.'">'
            .'<script>
document.getElementById("awzAdvCols").addEventListener("click", function(e){
    var btn = e.target.closest ? e.target.closest("button[data-cols]") : null;
    if (!btn) return;
    document.getElementById("awzAdvColsVal").value = btn.getAttribute("data-cols");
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

    /** Поле «Высота иконок» + панель стилей иконки (ICON_*) */
    protected function getIconFieldHtml(array $field): string
    {
        $value = (string)$this->getParam('ICON_H', '');
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Высота иконок')).'</label>'
            .'<a href="#" class="awz-field-styles-link">стили</a></div>'
            .'<input type="text" class="awz-editor-input" data-field="ICON_H" value="'.htmlspecialcharsbx($value).'" placeholder="120 / 150px / 8.9vw / 50%">'
            .$this->sbStylesPanel('ICON', 'Иконка')
            .'</div></div>';
    }

    /** Поле фонового изображения (DETAIL_PICTURE) - штатный загрузчик FileInput */
    protected function getBgFieldHtml(array $field): string
    {
        self::ensureSvgUpload();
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
            'delete' => false,
            'maxCount' => 1,
            'maxSize' => 536870912,
        ]);
        $deleteHtml = '';
        if ($fileId > 0) {
            // своя кнопка удаления: штатная кнопка FileInput не передает флаг удаления в ajax-сохранение
        $deleteHtml = '<div class="awz-file-actions awz-edt-mt-1">'
            .'<button type="button" class="awz-edt-btn awz-edt-btn-sm awz-edt-btn-outline-danger awz-file-del-btn" data-code="BGPICTURE">Удалить файл</button>'
                .'<input type="hidden" class="awz-file-del-flag" name="file_del[BGPICTURE]" value="">'
                .'</div>';
        }
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? 'Фон блока (DETAIL_PICTURE)')).'</label></div>'
            .$input->show($fileId > 0 ? [$inputName => $fileId] : [])
            .$deleteHtml
            .'</div></div>';
    }

    /** Признак удаления в значении FileInput (в т.ч. вложенный file[CODE][slot][del]=Y) */
    protected static function isFileDeleteValue($value): bool
    {
        $value = self::normalizeFileInputValue($value);
        if (!is_array($value)) return false;
        if ((string)($value['del'] ?? '') === 'Y') return true;
        foreach ($value as $sub) {
            if (is_array($sub) && self::isFileDeleteValue($sub)) return true;
        }
        return false;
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

    /** Свойство MORE_PHOTOS в инфоблоке конструктора - создать при отсутствии (idempotent) */
    protected static function ensureMorePhotoProperty(): void
    {
        $iblockId = \Awz\Editor\Iblock::getIblockId();
        $rs = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId, 'CODE' => 'MORE_PHOTOS']);
        if ($rs->Fetch()) return;
        $prop = new \CIBlockProperty;
        $id = $prop->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => 'Изображения пунктов',
            'ACTIVE' => 'Y',
            'SORT' => '600',
            'CODE' => 'MORE_PHOTOS',
            'PROPERTY_TYPE' => 'F',
            'MULTIPLE' => 'Y',
            'FILE_TYPE' => 'jpg, jpeg, png, webp, svg, gif',
        ]);
        if (!$id) {
            Logger::error('Не удалось создать свойство MORE_PHOTOS', ['error' => (string)$prop->LAST_ERROR]);
        }
    }

    /** Разрешение загрузки svg в главном модуле (иначе HTTP-загрузчик режет svg до CFile::SaveFile) */
    protected static function ensureSvgUpload(): void
    {
        if (\Bitrix\Main\Config\Option::get('main', 'upload_svg') !== 'Y') {
            \Bitrix\Main\Config\Option::set('main', 'upload_svg', 'Y');
        }
    }

    /**
     * Сохранение файлов блока:
     * - BGPICTURE -> DETAIL_PICTURE элемента (фон секции);
     * - ITEMS -> свойство MORE_PHOTOS (мультизагрузка, удаление, порядок).
     */
    public function saveFiles(array $files, array $post, array $params): void
    {
        if (!$this->id) return;

        $propRs = \CIBlockProperty::GetList([], ['IBLOCK_ID' => \Awz\Editor\Iblock::getIblockId(), 'CODE' => 'MORE_PHOTOS']);
        $propRow = $propRs->Fetch();
        Logger::debug('Разбор файловых полей ITEMS', [
            'item_id' => $this->id,
            'property_exists' => (bool)$propRow,
            'post_keys' => array_keys($post),
            'items_count' => is_array($post['ITEMS'] ?? null) ? count($post['ITEMS']) : 0,
        ]);

        // фон блока
        $oldBgId = (int)($this->getRaw()['DETAIL_PICTURE'] ?? 0);
        $bgValue = self::normalizeFileInputValue($post['BGPICTURE'] ?? null);
        $bgFile = static::fileInputFileArray($bgValue);
        $bgDel = (string)($_POST['file_del']['BGPICTURE'] ?? '') === 'Y'
            || self::isFileDeleteValue($bgValue);
        if ($bgDel && is_numeric($bgValue) && (int)$bgValue === $oldBgId) {
            // старый id в скрытом инпуте не должен перезаписать удаление
            $bgFile = null;
        }
        if ($bgFile !== null) {
            $bgFile['old_file'] = $oldBgId;
            $el = new \CIBlockElement();
            if (!$el->Update($this->id, ['DETAIL_PICTURE' => $bgFile], false, false, true)) {
                throw new \RuntimeException((string)$el->LAST_ERROR);
            }
        } elseif ($bgDel) {
            $el = new \CIBlockElement();
            $el->Update($this->id, ['DETAIL_PICTURE' => ['del' => 'Y', 'old_file' => $oldBgId]], false, false, true);
            if ($this->raw) $this->raw['DETAIL_PICTURE'] = 0;
        }

        // изображения пунктов
        self::ensureMorePhotoProperty();
        $keep = $this->getPhotoIds();
        $newFiles = [];
        $deleted = [];

        // значения загрузчика (токены/удаления)
        $values = $post['ITEMS'] ?? [];
        if (!is_array($values)) $values = [$values];
        // загрузчик шлет дескриптор файла плоско (file[ITEMS][name|tmp_name|...]) -
        // такой массив оборачиваем в список из одного дескриптора
        if (isset($values['tmp_name']) || isset($values['name'])) {
            $values = [$values];
        }
        foreach ($values as $value) {
            $value = self::normalizeFileInputValue($value);
            // скаляры (name/type/tmp_name/size дескриптора, числовые размеры) - не файлы
            if (!is_array($value)) continue;
            if ((string)($value['del'] ?? '') === 'Y') {
                $oldId = (int)($value['old_id'] ?? 0);
                if ($oldId > 0) {
                    $keep = array_values(array_diff($keep, [$oldId]));
                    $deleted[] = $oldId;
                }
                continue;
            }
            $file = static::fileInputFileArray($value);
            if ($file !== null) $newFiles[] = $file;
        }

        // нативные аплоады (мимо ajax-загрузчика)
        if (isset($files['name']['ITEMS']) && is_array($files['name']['ITEMS'])) {
            foreach ($files['name']['ITEMS'] as $key => $name) {
                if ((string)$name === '') continue;
                $err = (int)($files['error']['ITEMS'][$key] ?? UPLOAD_ERR_NO_FILE);
                if ($err !== UPLOAD_ERR_OK) continue;
                $tmp = (string)($files['tmp_name']['ITEMS'][$key] ?? '');
                if ($tmp === '' || !file_exists($tmp)) continue;
                $file = \CFile::MakeFileArray($tmp);
                if (!$file) continue;
                $file['name'] = (string)$name;
                $file['MODULE_ID'] = 'awz.editor';
                $newFiles[] = $file;
            }
        }

        // запись множественного файлового свойства:
        // SetPropertyValuesEx с плоским массивом id для MULTIPLE F не работает (см. awz.allxls,
        // README_API_TYPEFILE) - нужен формат: существующие - ['VALUE'=>['VALUE'=>fileId]]
        // по PROPERTY_VALUE_ID, новые - ['VALUE'=>MakeFileArray-массив] под ключами n0/n1,
        // удаления - ['del'=>'Y'] по PROPERTY_VALUE_ID.
        // ВАЖНО: свойство трогаем только при реальных изменениях (пустая запись затирает фото
        // при сохранении блока без файлов - например, правки текста стирали все изображения)
        $hasItemsInput = array_key_exists('ITEMS', $post);
        $final = [];
        if ($hasItemsInput) {
            $iblockId = \Awz\Editor\Iblock::getIblockId();
            $rs = \CIBlockElement::GetProperty($iblockId, $this->id, 'sort', 'asc', ['CODE' => 'MORE_PHOTOS']);
            $valueIdByFile = [];
            while ($row = $rs->Fetch()) {
                $valueIdByFile[(int)$row['VALUE']] = $row['PROPERTY_VALUE_ID'];
            }
            $props = [];
            foreach ($keep as $fid) {
                if (isset($valueIdByFile[$fid])) {
                    $props[$valueIdByFile[$fid]] = ['VALUE' => ['VALUE' => $fid]];
                }
            }
            foreach ($deleted as $fid) {
                if (isset($valueIdByFile[$fid])) {
                    $props[$valueIdByFile[$fid]] = ['VALUE' => ['del' => 'Y']];
                }
            }
            foreach ($newFiles as $i => $file) {
                $props['n'.$i] = ['VALUE' => $file];
            }
            if ($props !== []) {
                \CIBlockElement::SetPropertyValuesEx($this->id, $iblockId, ['MORE_PHOTOS' => $props]);
            }
            Logger::debug('Запись свойства MORE_PHOTOS', [
                'item_id' => $this->id,
                'keep' => $keep,
                'new_files' => count($newFiles),
                'deleted' => $deleted,
                'props_keys' => array_keys($props),
            ]);
            // контрольная перечитка свойства после записи
            $rs = \CIBlockElement::GetProperty($iblockId, $this->id, 'sort', 'asc', ['CODE' => 'MORE_PHOTOS']);
            $final = [];
            while ($row = $rs->Fetch()) {
                $final[] = (int)($row['VALUE'] ?? 0);
            }
            Logger::debug('Свойство MORE_PHOTOS после сохранения', [
                'item_id' => $this->id,
                'final' => $final,
            ]);
        }

        // чистка заголовков/описаний удаленных изображений (PARAMS уже сохранен - правим свойство напрямую)
        if ($deleted !== []) {
            $items = $this->getItemsData();
            $changed = false;
            foreach ($deleted as $oldId) {
                if (array_key_exists($oldId, $items)) {
                    unset($items[$oldId]);
                    $changed = true;
                }
            }
            if ($changed) {
                // чистим удаленные id и из порядка пунктов
                $orderIds = [];
                $orderRaw = (string)($params['ITEMS_ORDER'] ?? $this->getParam('ITEMS_ORDER', ''));
                if ($orderRaw !== '') {
                    foreach (explode(',', $orderRaw) as $fid) {
                        $fid = (int)trim($fid);
                        if ($fid > 0 && !in_array($fid, $deleted, true)) $orderIds[] = $fid;
                    }
                }
                $newParams = array_merge($params, ['ITEMS' => $items]);
                if ($orderRaw !== '') $newParams['ITEMS_ORDER'] = implode(',', $orderIds);
                \CIBlockElement::SetPropertyValuesEx($this->id, \Awz\Editor\Iblock::getIblockId(), ['PARAMS' => Json::encode($newParams)]);
            }
        }

        if ($hasItemsInput && $this->raw) {
            $this->raw['PROPERTIES']['MORE_PHOTOS']['VALUE'] = $final;
        }
        self::clearCache($this->id);
    }

    public function getViewHtml(): string
    {
        $bgUrl = $this->getBgUrl();
        $title = trim((string)$this->getParam('TITLE', ''));
        $ids = $this->getOrderedPhotoIds();
        $items = $this->getItemsData();
        if ($title === '' && $ids === [] && $bgUrl === '') {
            return '';
        }
        $accent = trim((string)$this->getParam('ACCENT', ''));
        if ($accent === '') $accent = '#ffd500';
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
        [$alignTokens, $alignStyle] = $this->sbFieldAlignParts('', true);
        foreach ($alignTokens as $token) $tokens[] = $token;
        foreach ($this->sbLayoutTokens('LAY') as $token) $tokens[] = $token;

        $wrap = ['awz-editor-adv', 'awz-edt-position-relative', 'awz-edt-overflow-hidden'];
        foreach ($tokens as $token) {
            $class = $this->sbTokenClass($token, true);
            if ($class !== '') $wrap[] = $class;
        }
        $blockBg = trim((string)$this->getParam('BG', ''));
        if ($blockBg === '') $blockBg = '#0d1826';
        $wrapStyle = 'background:'.htmlspecialcharsbx($blockBg).';'.$borderStyle.$alignStyle;
        $wrapClass = trim(implode(' ', $wrap));
        // WRAP_CLASS применяется только к обёртке контента (ниже), не к корню блока

        $bgImg = $bgUrl !== ''
            ? '<img src="'.htmlspecialcharsbx($bgUrl).'" alt="" class="awz-edt-position-absolute awz-edt-top-0 awz-edt-start-0 awz-edt-w-100 awz-edt-h-100" style="object-fit:cover" loading="lazy">'
            : '';
        $overlayDiv = '<div class="awz-edt-position-absolute awz-edt-top-0 awz-edt-start-0 awz-edt-w-100 awz-edt-h-100" style="background:rgba(5,12,24,'.htmlspecialcharsbx($overlay).')"></div>';

        $iconH = trim((string)$this->getParam('ICON_H', ''));
        $icoAttr = '';
        if ($iconH !== '' && preg_match('/^\d+(\.\d+)?(px|%|vh|vw|em|rem)?$/', $iconH)) {
            $icoH = preg_match('/[\d.]$/', $iconH) ? $iconH.'px' : $iconH;
            $icoAttr = 'height:'.htmlspecialcharsbx($icoH).';';
        }
        // стили иконки (ICON_*): единая обёртка поля (отступы, decor, рамка, шрифт и т.д.)
        $iconTokens = $this->sbFieldWrapTokens('ICON', true);
        $iconCls = ['awz-adv-ico'];
        foreach ($iconTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $iconCls[] = $c;
        }
        if (trim((string)$this->getParam('ICON_BG', '')) !== '') $iconCls[] = 'awz-edt-w-auto'; // фон виден только по контенту изображения
        $iconStyleAttr = $this->sbFieldWrapStyle('ICON', $icoAttr.$this->sbFieldBgCss('ICON'), true);
        // mb-3 по умолчанию, если пользователь не задал свои отступы
        $hasIconSpacing = false;        foreach (['ICON_MAR', 'ICON_PAD'] as $spacingCode) {
            foreach ($this->sbStateArr($spacingCode) as $bpState) {
                $flat = is_array($bpState) ? implode('', $bpState) : (string)$bpState;
                if ($flat !== '') { $hasIconSpacing = true; break 2; }
            }
        }
        $iconCls[] = $hasIconSpacing ? '' : 'awz-edt-mb-3';
        $cols = (int)$this->getParam('COLS', 3);
        $colMap = [1 => 12, 2 => 6, 3 => 4, 4 => 3];
        if (!isset($colMap[$cols])) $cols = 3;
        $colCls = $cols === 1 ? 'awz-edt-col awz-edt-col-12' : 'awz-edt-col awz-edt-col-12 awz-edt-col-md-6 awz-edt-col-lg-'.$colMap[$cols];

        // стили отдельного пункта (ITEM_*): единая обёртка поля
        $itemTokens = $this->sbFieldWrapTokens('ITEM', true);
        $itemCls = [$colCls];
        foreach ($itemTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $itemCls[] = $c;
        }
        // text-center по умолчанию, если выравнивание текста не задано явно на def
        $itemAlignState = $this->sbCleanAlignState('ITEM_ALIGN');
        $itemCls[] = (string)($itemAlignState['def'] ?? '') === '' ? 'awz-edt-text-center' : '';
        $itemStyleAttr = $this->sbFieldWrapStyle('ITEM', $this->sbFieldBgCss('ITEM'), true);

        // стили контейнера пунктов (ITEMS_*): единая обёртка поля + flex-выравнивание
        $itemsTokens = $this->sbFieldWrapTokens('ITEMS', true);
        $itemsAlign = $this->sbCleanAlignState('ITEMS_ALIGN');
        foreach (self::SB_BPS as $bp) {
            $v = (string)($itemsAlign[$bp] ?? '');
            if ($v === '') continue;
            $jc = ['left' => 'start', 'right' => 'end', 'justify' => 'between'][$v] ?? $v;
            $itemsTokens[] = 'flex:'.$bp.':jc:'.$jc;
        }
        $itemsCls = ['awz-edt-row', 'awz-edt-gx-4', 'awz-edt-gy-5', 'awz-edt-justify-content-center', 'awz-edt-align-items-start'];
        foreach ($itemsTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $itemsCls[] = $c;
        }
        // если задано выравнивание на def - убираем дефолтный центр (иначе конфликт классов)
        if ((string)($itemsAlign['def'] ?? '') !== '') {
            $itemsCls = array_diff($itemsCls, ['awz-edt-justify-content-center']);
        }
        $itemsStyleAttr = $this->sbFieldWrapStyle('ITEMS', $this->sbFieldBgCss('ITEMS'), true);

        // шрифт пункта: дефолты снимаются, если в стилях ITEM/блока задан шрифт
        $itemTitleCls = array_merge(
            $this->sbFontClasses('ITEM', [
                'size' => ['awz-edt-font-20', 'awz-edt-font-lg-24'],
                'weight' => ['awz-edt-fw-bold'],
            ]),
            ['awz-edt-mb-2']
        );
        $itemTextCls = array_merge(
            $this->sbFontClasses('ITEM', ['size' => ['awz-edt-font-16']]),
            ['awz-edt-text-white']
        );

        $colsHtml = '';
        foreach ($ids as $fileId) {
            $info = \CFile::GetFileArray($fileId);
            if (!$info) continue;
            $t = trim((string)($items[$fileId]['TITLE'] ?? ''));
            $x = trim((string)($items[$fileId]['TEXT'] ?? ''));
            $colsHtml .= '<div class="'.htmlspecialcharsbx(trim(implode(' ', array_filter($itemCls)))).'"'.$this->awzPropAttr('ITEM').$itemStyleAttr.'>'
                .'<img src="'.htmlspecialcharsbx((string)$info['SRC']).'" alt="'.htmlspecialcharsbx($t).'" class="'.htmlspecialcharsbx(trim(implode(' ', array_filter($iconCls)))).'"'.$this->awzPropAttr('ICON').$iconStyleAttr.' loading="lazy">'
                .($t !== '' ? '<div class="'.htmlspecialcharsbx(implode(' ', $itemTitleCls)).'" style="color:'.htmlspecialcharsbx($accent).'">'.htmlspecialcharsbx($t).'</div>' : '')
                .($x !== '' ? '<div class="'.htmlspecialcharsbx(implode(' ', $itemTextCls)).'">'.nl2br(htmlspecialcharsbx($x)).'</div>' : '')
                .'</div>';
        }

        // стили заголовка (TITLE_*): единая обёртка поля (шрифт теперь тоже применяется)
        $titleTokens = $this->sbFieldWrapTokens('TITLE', true);
        $titleCls = $this->sbFontClasses('TITLE', [
            'size' => ['awz-edt-font-28', 'awz-edt-font-lg-36'],
            'weight' => ['awz-edt-fw-bold'],
        ]);
        $titleCls[] = 'awz-edt-text-white';
        $titleCls[] = 'awz-font-title';
        foreach ($titleTokens as $token) {
            $c = $this->sbTokenClass($token, true);
            if ($c !== '') $titleCls[] = $c;
        }
        // mb-4 mb-lg-5 по умолчанию, если пользователь не задал свои отступы
        $hasTitleSpacing = false;
        foreach (['TITLE_MAR', 'TITLE_PAD'] as $spacingCode) {
            foreach ($this->sbStateArr($spacingCode) as $bpState) {
                $flat = is_array($bpState) ? implode('', $bpState) : (string)$bpState;
                if ($flat !== '') { $hasTitleSpacing = true; break 2; }
            }
        }
        $titleCls[] = $hasTitleSpacing ? '' : 'awz-edt-mb-4 awz-edt-mb-lg-5';
        $titleStyleAttr = $this->sbFieldWrapStyle('TITLE', $this->sbFieldBgCss('TITLE'), true);

        $wrapCls = trim((string)$this->getParam('WRAP_CLASS', ''));
        $wrapBg = trim((string)$this->getParam('WRAP_BG', ''));
        $wrapBgAttr = $wrapBg !== '' ? ' style="background:'.htmlspecialcharsbx($wrapBg).';"' : '';
        $inner = '<div class="'.htmlspecialcharsbx($wrapCls).' awz-edt-py-5 awz-edt-position-relative"'.$this->awzPropAttr('default').$wrapBgAttr.'>'
            .($title !== '' ? '<h2 class="'.htmlspecialcharsbx(trim(implode(' ', array_filter($titleCls)))).'"'.$this->awzPropAttr('TITLE').$titleStyleAttr.'>'.htmlspecialcharsbx($title).'</h2>' : '')
            .($colsHtml !== '' ? '<div class="'.htmlspecialcharsbx(implode(' ', $itemsCls)).'"'.$this->awzPropAttr('ITEMS').$itemsStyleAttr.'>'.$colsHtml.'</div>' : '')
            .'</div>';

        return '<div class="'.$wrapClass.'"'.$this->awzIdAttr().$this->awzPropAttr('default').($wrapStyle !== '' ? ' style="'.$wrapStyle.'"' : '').'>'
            .$bgImg
            .$overlayDiv
            .$inner
            .'</div>'
            .'<style>.awz-adv-ico{height:clamp(104px,8.9vw,150px);width:auto;max-width:100%;object-fit:contain}</style>';
    }
}
