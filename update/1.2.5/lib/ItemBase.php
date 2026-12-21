<?php
namespace Awz\Editor;

use Awz\Editor\Access\AccessController;
use Awz\Editor\Access\Custom\ActionDictionary;
use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;

Loader::includeModule('iblock');

/**
 * Базовый класс блока конструктора.
 * Каждый конкретный тип блока - отдельный класс в lib/items/<группа>/items/.
 * Пример: Awz\Editor\Items\Titles\Items\Title
 */
abstract class ItemBase
{
    /** Брейкпоинты суперблок-виджетов (def = все устройства, каскад от меньшего) */
    protected const SB_BPS = ['def', 'sm', 'md', 'lg', 'xl'];

    /**
     * Типы виджетов панели «Стили» (data-kind) - реестр JS-обработчиков в panels.js
     * (sbInitWidget / initQuickRawWidget; при добавлении вида виджета - дополнить).
     *  tabs       - табы устройств (свой переключатель брейкпоинта для панели);
     *  seg        - сегмент-кнопки (единое значение, без брейкпоинтов);
     *  seg-r      - сегмент-кнопки по брейкпоинтам (global-табы);
     *  cards-r    - карточки-пресеты по брейкпоинтам;
     *  control-r  - единый контрол «− [значение ▾] +»: список значений data-items, клик по
     *               значению - выпадающий список; везде вместо степперов ± (шрифт, радиус,
     *               рамка, gap, отступы t/r/b/l/all, панель быстрых стилей);
     *  box-r      - бокс отступов (контейнер для control-r сторон t/r/b/l/all);
     *  layout-r   - расположение (display/flex-direction/wrap/justify-content/align-items);
     *  size-r     - тогглы 100% (h-100/w-100) по брейкпоинтам;
     *  gridw      - индивидуальная ширина колонок сетки по устройствам;
     *  style-set  - наборы стилей (awz_editor_style_set);
     *  stepper    - устаревший степпер (совместимость); stepper-r - устаревший степпер по
     *               брейкпоинтам (совместимость, заменён control-r).
     */
    protected const SB_WIDGET_KINDS = [
        'tabs', 'seg', 'seg-r', 'cards-r', 'control-r', 'box-r', 'layout-r', 'size-r', 'gridw', 'style-set', 'stepper', 'stepper-r',
    ];

    /** Шкала отступов (как в Bootstrap 5) */
    protected const SB_SPACE_VAL = ['0' => '0rem', '1' => '.25rem', '2' => '.5rem', '3' => '1rem', '4' => '1.5rem', '5' => '3rem'];

    /** Радиусы (как в Bootstrap 5) */
    protected const SB_RADIUS_VAL = [
        'rounded-0' => '0', 'rounded-1' => '.125rem', 'rounded-2' => '.25rem', 'rounded-3' => '.5rem',
        'rounded-4' => '.75rem', 'rounded-5' => '1rem', 'rounded-circle' => '50%', 'rounded-pill' => '50rem',
    ];

    /** Половина отступа (padding колонок при gap) */
    protected const SB_SPACE_HALF = ['0' => '0', '1' => '.125rem', '2' => '.25rem', '3' => '.5rem', '4' => '.75rem', '5' => '1.5rem'];

    /** Минимальная ширина брейкпоинтов */
    protected const SB_BP_MIN = ['sm' => '576px', 'md' => '768px', 'lg' => '992px', 'xl' => '1200px'];

    /** Размеры шрифта (rem), те же значения, что awz-font-* в шаблоне */
    protected const SB_FONT_VAL = [
        '8' => '0.5rem', '10' => '0.625rem', '11' => '0.6875rem', '12' => '0.750rem', '13' => '0.8125rem',
        '14' => '0.875rem', '15' => '0.935rem', '16' => '1rem', '18' => '1.125rem', '20' => '1.250rem',
        '22' => '1.375rem', '24' => '1.5rem', '26' => '1.625rem', '28' => '1.750rem', '30' => '1.875rem',
        '32' => '2rem', '36' => '2.25rem', '38' => '2.375rem', '40' => '2.5rem', '44' => '2.75rem',
    ];

    protected int $id;
    protected string $name;
    protected array $params = [];
    protected array $access = [];
    protected int $parentId = 0;
    /** все поля и значения свойств из последней загрузки */
    protected array $raw = [];

    public function __construct(int $id = 0, string $name = '', array $params = [], array $access = [])
    {
        $this->id = $id;
        $this->name = $name;
        $this->params = $params;
        $this->access = $access;
    }

    /**
     * Код типа блока (совпадает с именем класса в items/<группа>/items/)
     */
    public static function getTypeCode(): string
    {
        $parts = explode('\\', static::class);
        return mb_strtolower(end($parts));
    }

    /**
     * Код группы блока (папка в lib/items/)
     */
    public static function getGroupCode(): string
    {
        $parts = explode('\\', static::class);
        return mb_strtolower($parts[count($parts) - 3] ?? '');
    }

    /**
     * Название типа блока для конструктора
     */
    public static function getTitle(): string
    {
        return static::getTypeCode();
    }

    /**
     * Описание блока в палитре конструктора
     */
    public static function getDescription(): string
    {
        return '';
    }

    /**
     * SVG-схема блока для палитры выбора (превью по умолчанию)
     */
    public static function getSvg(): string
    {
        return '<svg viewBox="0 0 120 70" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="118" height="68" rx="6" fill="#fff" stroke="#ccd3dc"/><rect x="10" y="12" width="100" height="6" rx="3" fill="#dde3ea"/><rect x="10" y="28" width="70" height="6" rx="3" fill="#dde3ea"/></svg>';
    }

    /** Свойство ИБ: превью блока для списков выбора (в самом блоке не используется) */
    public const PROP_PREVIEW = 'PREVIEW_PIC';

    /** Создает свойство PREVIEW_PIC в системном ИБ (идемпотентно) */
    protected static bool $previewPropReady = false;

    public static function ensurePreviewProperty(): void
    {
        if (self::$previewPropReady) return;
        Iblock::ensureProperties([
            [
                'NAME' => 'Preview picture (превью для списка блоков)',
                'CODE' => self::PROP_PREVIEW,
                'PROPERTY_TYPE' => 'F',
                'FILE_TYPE' => 'jpg, jpeg, png, webp, gif, svg',
                'SORT' => 350,
            ],
        ]);
        self::$previewPropReady = true;
    }

    /** id файла превью блока из свойства PREVIEW_PIC (0 - не задано) */
    public function getPreviewPictureId(): int
    {
        $prop = $this->raw['PROPERTIES'][self::PROP_PREVIEW] ?? null;
        if (!is_array($prop)) return 0;
        $val = $prop['~VALUE'] ?? ($prop['VALUE'] ?? 0);
        if (is_array($val)) $val = reset($val);
        return (int)$val;
    }

    public static function getPreviewPictureSrcById(int $fileId): string
    {
        if ($fileId <= 0) return '';
        $path = \CFile::GetPath($fileId);
        return is_string($path) ? $path : '';
    }

    /** URL превью блока ('' - превью не задано) */
    public function getPreviewPictureSrc(): string
    {
        return self::getPreviewPictureSrcById($this->getPreviewPictureId());
    }

    /** HTML картинки превью для списков */
    public static function previewImgHtml(string $src, string $alt = ''): string
    {
        return '<img class="awz-editor-preview-img" src="'.htmlspecialcharsbx($src).'" alt="'.htmlspecialcharsbx($alt).'" loading="lazy">';
    }

    /**
     * Превью блока для списка выбора: загруженная картинка (PREVIEW_PIC),
     * а если ее нет - SVG-схема типа блока по умолчанию.
     */
    public function getListPreviewHtml(): string
    {
        $src = $this->getPreviewPictureSrc();
        if ($src !== '') {
            return self::previewImgHtml($src, $this->name);
        }
        return static::getSvg();
    }

    /** То же для строки списка (SectionBase::getItems/getUngroupedItems) */
    public static function getRowListPreviewHtml(array $row, string $typeClass = ''): string
    {
        $fileId = (int)($row['PROPERTY_'.self::PROP_PREVIEW.'_VALUE'] ?? ($row['PROPERTY_'.self::PROP_PREVIEW] ?? 0));
        $src = self::getPreviewPictureSrcById($fileId);
        if ($src !== '') {
            return self::previewImgHtml($src, (string)($row['NAME'] ?? ''));
        }
        if ($typeClass !== '' && class_exists($typeClass)) {
            return $typeClass::getSvg();
        }
        return '';
    }

    /**
     * Поле «Название» формы редактирования блока: под названием - сворачиваемая
     * загрузка превью для списков (иконка справа от названия раскрывает блок).
     */
    public function renderNameFieldHtml(): string
    {
        self::ensurePreviewProperty();
        $fileId = $this->getPreviewPictureId();
        $src = self::getPreviewPictureSrcById($fileId);
        $has = $src !== '';
        $toggleId = 'awzPreviewToggle';
        $inputName = 'file['.self::PROP_PREVIEW.']';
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
            $deleteHtml = '<div class="awz-file-actions awz-edt-mt-1">'
                .'<button type="button" class="awz-edt-btn awz-edt-btn-sm awz-edt-btn-outline-danger awz-file-del-btn" data-code="'.self::PROP_PREVIEW.'">Удалить файл</button>'
                .'<input type="hidden" class="awz-file-del-flag" name="file_del['.self::PROP_PREVIEW.']" value="">'
                .'</div>';
        }
        $html = '<div class="awz-field awz-name-field">'
            .'<input type="checkbox" id="'.$toggleId.'" class="awz-preview-toggle-cb" hidden>'
            .'<div class="awz-name-head">'
            .'<label for="awzName">Название</label>'
            .'<label for="'.$toggleId.'" class="awz-preview-toggle'.($has ? ' has-preview' : '').'" title="Превью для списка блоков (Preview picture)" aria-label="Превью для списка блоков">'
            .self::getPreviewToggleIcon()
            .'</label>'
            .'</div>'
            .'<input type="text" class="awz-editor-input" id="awzName" value="'.htmlspecialcharsbx($this->name).'">'
            .'<div class="awz-name-visibility" style="margin-top:8px">'
            .'<label style="display:flex;align-items:center;gap:6px;cursor:pointer;user-select:none;font-weight:400">'
            .'<input type="checkbox" style="width:16px;height:16px;margin:0;flex:0 0 auto" data-field="HIDDEN"'.((string)$this->getParam('HIDDEN', '') === 'Y' ? ' checked' : '').'>'
            .'<span>Скрывать блок на странице (блок останется в редакторе, посетители его не увидят)</span>'
            .'</label></div>'
            .'<div class="awz-preview-panel">'
            .'<div class="awz-preview-head"><span class="awz-preview-title">Preview picture</span>'
            .'<span class="awz-preview-hint">используется только для списка блоков, в самом блоке не выводится</span></div>'
            .'<div class="awz-preview-row">'
            .'<div class="awz-preview-thumb awz-file-preview'.($has ? '' : ' is-empty').'">'
            .($has ? '<img src="'.htmlspecialcharsbx($src).'" alt="'.htmlspecialcharsbx($this->name).'">' : 'Нет превью')
            .'</div>'
            .'<div class="awz-preview-controls">'
            .$input->show($fileId > 0 ? [$inputName => $fileId] : [])
            .$deleteHtml
            .'</div></div></div></div>';
        return $html;
    }

    /** Иконка раскрытия загрузки превью (справа от названия блока) */
    protected static function getPreviewToggleIcon(): string
    {
        return '<svg viewBox="0 0 16 16" width="14" height="14" fill="currentColor" aria-hidden="true">'
            .'<path d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z"/>'
            .'<path d="M1.5 2A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h13a1.5 1.5 0 0 0 1.5-1.5v-9A1.5 1.5 0 0 0 14.5 2h-13zm13 1a.5.5 0 0 1 .5.5v6l-3.775-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1 10.5v-7a.5.5 0 0 1 .5-.5h13z"/>'
            .'</svg>';
    }

    /** CSS поля превью (подключается в <style> страниц редактирования блока) */
    public static function getPreviewFieldCss(): string
    {
        return '.awz-name-head{display:flex;align-items:center;gap:8px;margin-bottom:6px}'
            .'.awz-name-head label{margin:0}'
            .'.awz-name-head .awz-preview-toggle{display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto;width:24px;height:24px;margin:0;padding:0;border:1px solid #d5dbe3;border-radius:4px;background:#fff;color:#5a6676;cursor:pointer;font-weight:400}'
            .'.awz-name-head .awz-preview-toggle:hover{color:#2f6db5;border-color:#2f6db5}'
            .'.awz-name-head .awz-preview-toggle.has-preview{color:#2f6db5;border-color:#9db7d8;background:#f2f6fb}'
            .'.awz-preview-toggle svg{display:block;width:14px;height:14px}'
            .'.awz-preview-panel{display:none;margin-top:10px;padding:10px 12px;border:1px solid #dbe2ea;border-radius:6px;background:#f7f9fc}'
            .'.awz-preview-toggle-cb:checked ~ .awz-preview-panel{display:block}'
            .'.awz-preview-head{display:flex;align-items:baseline;gap:8px;flex-wrap:wrap;margin-bottom:8px}'
            .'.awz-preview-title{font-weight:700;color:#222}'
            .'.awz-preview-hint{font-size:11px;color:#8a93a0}'
            .'.awz-preview-row{display:flex;gap:12px;align-items:flex-start;flex-wrap:wrap}'
            .'.awz-preview-thumb{width:120px;height:70px;flex:0 0 auto;display:flex;align-items:center;justify-content:center;overflow:hidden;border:1px solid #d5dbe3;border-radius:4px;background:#fff;color:#98a1ad;font-size:11px}'
            .'.awz-preview-thumb img{display:block;width:100%;height:100%;object-fit:cover}'
            .'.awz-preview-controls{flex:1;min-width:180px;display:flex;flex-direction:column;gap:6px}'
            .'.awz-preview-controls .awz-preview-del{display:inline-flex;align-items:center;gap:6px;margin:0;color:#a33;font-size:12px;font-weight:400;cursor:pointer}'
            // компактный штатный загрузчик FileInput (поля фона/превью/пунктов) на страницах редактирования блока
            .'.adm-fileinput-wrapper{margin:0;max-width:100%}'
            .'.adm-fileinput-wrapper-single .adm-fileinput-area{min-height:140px;padding:8px;box-sizing:border-box}'
            .'.adm-fileinput-wrapper-single .adm-fileinput-item-wrapper{min-height:0}'
            .'.adm-fileinput-wrapper-single .adm-fileinput-item{padding:6px 8px;margin:0}'
            .'.adm-fileinput-wrapper-single .adm-fileinput-item-image{max-height:44px;width:auto}';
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

    /** Признак удаления в значении FileInput (в т.ч. вложенный file[CODE][slot][del]=Y) */
    protected static function isFileInputDeleteValue($value): bool
    {
        $value = self::normalizeFileInputValue($value);
        if (!is_array($value)) return false;
        if ((string)($value['del'] ?? '') === 'Y') return true;
        foreach ($value as $sub) {
            if (is_array($sub) && self::isFileInputDeleteValue($sub)) return true;
        }
        return false;
    }

    /** Файл из значения FileInput: tmp_name/токен -> MakeFileArray, число -> готовый файл */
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
        foreach ($candidates as $idx => $candidate) {
            if (!is_array($candidate)) continue;
            $tmp = (string)($candidate['tmp_name'] ?? $candidate['path'] ?? '');
            if ($tmp === '') continue;
            $tmpOriginal = $tmp;
            $resolved = '';
            if (preg_match('~BXTEMP~i', $tmp)) {
                $rel = '/'.ltrim($tmp, '/');
                foreach (['/upload/tmp'.$rel, $rel, '/upload'.$rel] as $abs) {
                    if (file_exists($_SERVER['DOCUMENT_ROOT'].$abs)) {
                        $tmp = $abs;
                        $resolved = $abs;
                        break;
                    }
                }
            }
            $file = \CFile::MakeFileArray($tmp);
            Logger::debug('itemSave: fileInputFileArray кандидат', [
                'candidate' => $idx,
                'name' => $candidate['name'] ?? null,
                'tmp_original' => $tmpOriginal,
                'tmp_resolved' => $resolved,
                'exists' => $resolved !== '' ? 'Y' : (file_exists($_SERVER['DOCUMENT_ROOT'].$tmp) ? 'Y' : 'N'),
                'make_file_array' => $file ? 'Y' : 'N',
                'file_tmp_name' => $file['tmp_name'] ?? null,
                'file_size' => $file['size'] ?? null,
            ]);
            if (!$file) continue;
            $file['name'] = (string)($candidate['name'] ?? $file['name']);
            $file['MODULE_ID'] = 'awz.editor';
            return $file;
        }
        Logger::debug('itemSave: fileInputFileArray подходящий кандидат не найден', [
            'candidates_count' => count($candidates),
        ]);
        return null;
    }

    /**
     * Сохранение/удаление превью для списка (свойство PREVIEW_PIC).
     * Значение приходит из штатного загрузчика FileInput (file[PREVIEW_PIC])
     * или флаг удаления file_del[PREVIEW_PIC]=Y.
     */
    public function savePreviewPicture($value = null, bool $delete = false): bool
    {
        self::$lastError = '';
        if (!$this->id) {
            self::$lastError = 'empty id';
            return false;
        }
        $value = self::normalizeFileInputValue($value);
        if (self::isFileInputDeleteValue($value)) {
            $delete = true;
        }
        $oldId = $this->getPreviewPictureId();
        Logger::debug('itemSave: savePreviewPicture старт', [
            'item_id' => $this->id,
            'delete' => $delete ? 'Y' : 'N',
            'old_id' => $oldId,
            'value_type' => gettype($value),
            'value' => is_array($value) ? array_map('strval', array_keys($value)) : (is_scalar($value) ? (string)$value : null),
        ]);
        if (!$delete) {
            $file = self::fileInputFileArray($value);
            Logger::debug('itemSave: savePreviewPicture file', [
                'item_id' => $this->id,
                'resolved' => $file ? 'Y' : 'N',
                'file' => $file ? [
                    'name' => $file['name'] ?? null,
                    'tmp_name' => $file['tmp_name'] ?? null,
                    'size' => $file['size'] ?? null,
                    'type' => $file['type'] ?? null,
                ] : null,
            ]);
            if ($file !== null) {
                // уже сохраненный файл (id из скрытого инпута) - не перезаписываем
                if (is_numeric($value) && (int)$value === $oldId && $oldId > 0) {
                    return true;
                }
                if (\Bitrix\Main\Config\Option::get('main', 'upload_svg') !== 'Y') {
                    \Bitrix\Main\Config\Option::set('main', 'upload_svg', 'Y');
                }
                $err = \CFile::CheckFile($file, 20 * 1024 * 1024, '', 'jpg,jpeg,png,webp,gif,svg');
                if ($err !== '') {
                    Logger::debug('itemSave: savePreviewPicture CheckFile ошибка', ['item_id' => $this->id, 'error' => $err]);
                    self::$lastError = $err;
                    return false;
                }
                $newId = 0;
                $iblockId = Iblock::getIblockId();
                // для свойства типа F SetPropertyValuesEx принимает массив файла в VALUE
                // (голый id файла не записывается - проверено логом: stored = "")
                \CIBlockElement::SetPropertyValuesEx($this->id, $iblockId, [self::PROP_PREVIEW => ['VALUE' => $file]]);
                $checkRes = \CIBlockElement::GetProperty($iblockId, $this->id, [], ['CODE' => self::PROP_PREVIEW]);
                $checkVal = $checkRes ? $checkRes->Fetch() : false;
                $newId = (int)($checkVal['VALUE'] ?? 0);
                Logger::debug('itemSave: savePreviewPicture SetPropertyValuesEx', [
                    'item_id' => $this->id,
                    'new_id' => $newId,
                    'stored' => $checkVal ? (string)($checkVal['VALUE'] ?? '') : 'N',
                ]);
                if ($newId <= 0) {
                    self::$lastError = 'Preview save error';
                    return false;
                }
                if ($oldId > 0 && $oldId !== $newId) {
                    \CFile::Delete($oldId);
                }
                if ($this->raw) {
                    $this->raw['PROPERTIES'][self::PROP_PREVIEW]['VALUE'] = $newId;
                    $this->raw['PROPERTIES'][self::PROP_PREVIEW]['~VALUE'] = $newId;
                }
                self::clearCache($this->id);
                return true;
            }
        }
        if ($delete) {
            self::ensurePreviewProperty();
            $iblockId = Iblock::getIblockId();
            \CIBlockElement::SetPropertyValuesEx($this->id, $iblockId, [self::PROP_PREVIEW => ['del' => 'Y']]);
            if ($oldId > 0) {
                \CFile::Delete($oldId);
            }
            if ($this->raw) {
                $this->raw['PROPERTIES'][self::PROP_PREVIEW]['VALUE'] = '';
                $this->raw['PROPERTIES'][self::PROP_PREVIEW]['~VALUE'] = '';
            }
            self::clearCache($this->id);
            return true;
        }
        return true;
    }

    /**
     * HTML-разметка блока: куда вставляется контент и куда применяется каждый
     * параметр панели «Стили» (для документации docsGet / MCP).
     * Переопределяется в типах блоков с их фактической вёрсткой.
     */
    public static function getMarkupDoc(): string
    {
        return <<<'HTML'
<!-- общая обертка блока (awz-editor-block) -->
<div class="awz-editor-block {BLOCK_CLASS} {токены MAR/PAD/RADIUS/BORDER/LAY/ALIGN/FONT блока}" style="background:{BG};...">
  <!-- контент блока (awz-editor-text) -->
  <div class="awz-editor-text {WRAP_CLASS}" style="background:{WRAP_BG};...">
    ...контент конкретного типа блока...
  </div>
</div>
HTML;
    }

    /**
     * Конфигурация настроек блока (поля формы редактирования во всплывашке)
     * @return array
     */
    public static function getSettingsConfig(): array
    {
        return [
            'TITLE' => ['NAME' => 'Заголовок', 'TYPE' => 'STRING'],
        ];
    }

    /**
     * Общие настройки каждого блока: классы обертки awz-editor-block,
     * фон обертки и классы контента awz-editor-text.
     */
    public static function getCommonSettingsConfig(): array
    {
        return [
            'BLOCK_CLASS' => ['NAME' => 'Классы блока (awz-editor-block)', 'TYPE' => 'STRING'],
            'BG' => ['NAME' => 'Фон блока (awz-editor-block)', 'TYPE' => 'STRING'],
            'WRAP_CLASS' => ['NAME' => 'Классы контента (awz-editor-text)', 'TYPE' => 'STRING'],
            'WRAP_BG' => ['NAME' => 'Фон блока (awz-editor-text)', 'TYPE' => 'STRING'],
        ];
    }

    /**
     * Конфиг формы редактирования: настройки типа + общие поля блока
     * (коды, уже объявленные типом, не дублируются).
     */
    public static function getFormConfig(): array
    {
        $config = static::getSettingsConfig();
        foreach (self::getCommonSettingsConfig() as $code => $field) {
            if (!array_key_exists($code, $config)) {
                $config[$code] = $field;
            }
        }
        return $config;
    }

    /**
     * Блок сам применяет WRAP_CLASS к своему контенту
     * (иначе обертка awz-editor-text добавляется централизованно в шаблоне).
     */
    public function handlesWrapClass(): bool
    {
        return false;
    }

    /**
     * Единая обертка контента (awz-editor-text) с опциями блока «Оформление блока»:
     * MAR/PAD/RADIUS/BORDER/GAP/LAY + классы и фон контента. Для блоков,
     * которые сами не собирают обертку (handlesWrapClass = false).
     */
    public function getCommonWrapHtml(string $innerHtml): string
    {
        $edt = true;
        $tokens = [];
        foreach ($this->sbSpacingTokens('MAR', 'mar', 'MARGIN') as $token) $tokens[] = $token;
        foreach ($this->sbSpacingTokens('PAD', 'pad', 'PADDING') as $token) $tokens[] = $token;
        foreach ($this->sbFieldDecorTokens('', $edt) as $token) $tokens[] = $token;
        foreach ($this->sbLayoutTokens('LAY') as $token) $tokens[] = $token;
        foreach ($this->sbFontTokens() as $token) $tokens[] = $token;
        $cls = '';
        foreach ($tokens as $token) {
            $c = $this->sbTokenClass($token, $edt);
            if ($c !== '') $cls .= ' '.$c;
        }
        // выравнивание (каскад по брейкпоинтам, первое заданное значение)
        $alignCls = '';
        $alignStyle = '';
        $alignMap = ['left' => 'start', 'center' => 'center', 'right' => 'end'];
        foreach (['def', 'sm', 'md', 'lg', 'xl'] as $bp) {
            $v = '';
            if ($bp === 'def') {
                $state = $this->sbCleanAlignState('ALIGN');
                $v = (string)($state['def'] ?? '');
            } else {
                $state = $this->sbStateArr('ALIGN');
                $v = (string)($state[$bp] ?? '');
            }
            if ($v === '' || $v === 'left') continue;
            if ($v === 'justify') {
                $alignStyle = 'text-align:justify;';
            } else {
                $alignCls = $bp === 'def' ? ' awz-edt-text-'.$alignMap[$v] : ' awz-edt-text-'.$bp.'-'.$alignMap[$v];
            }
            break;
        }
        // стиль/цвет рамки (inline, BS-режим)
        [, $borderStyle] = $this->sbFieldBorderStyleParts('', $edt);
        // классы и фон контента
        $wrapCls = trim((string)$this->getParam('WRAP_CLASS', ''));
        if ($wrapCls !== '') $cls .= ' '.htmlspecialcharsbx($wrapCls);
        $wrapBg = trim((string)$this->getParam('WRAP_BG', ''));
        $wrapColor = $this->sbFieldColor('');
        $style = $alignStyle.$borderStyle
            .($wrapBg !== '' ? 'background:'.htmlspecialcharsbx($wrapBg).';' : '')
            .($wrapColor !== '' ? 'color:'.htmlspecialcharsbx($wrapColor).';' : '');
        $styleAttr = $style !== '' ? ' style="'.$style.'"' : '';

        return '<div class="awz-editor-text'.$cls.$alignCls.'"'.$this->awzIdAttr().$this->awzPropAttr('default').$styleAttr.'>'.$innerHtml.'</div>';
    }

    /**
     * Уникальные data-атрибуты блока в верстке: id элемента и тип блока.
     * По ним удобно проверять, что стили применены к нужному блоку.
     */
    protected function awzIdAttr(): string
    {
        return ' data-awz-id="'.(int)$this->id.'" data-awz-type="'.htmlspecialcharsbx(static::getTypeCode()).'"';
    }

    /**
     * data-prop для проверки применения панели «Стили»: код поля (TITLE/CONTENT/...)
     * или 'default' для стилей всего блока
     */
    protected function awzPropAttr(string $field = 'default'): string
    {
        $field = trim($field);
        if ($field === '') $field = 'default';
        return ' data-prop="'.htmlspecialcharsbx($field).'"';
    }

    /** Типы блока, у которых data-prop является частью отдельных полей (вт.ч. без панели стилей) */
    protected const PROP_FIELD_TYPE_CODES = ['image', 'video'];

    /**
     * Есть ли у поля панель стилей (для data-prop): блок с панелью стилей поля
     * (TITLE/CONTENT/...) или data-prop отдельного поля (IMAGE SRC, VIDEO PLAY_COLOR/...).
     */
    public function propHasFieldStyles(string $prop): bool
    {
        $prop = trim($prop);
        if ($prop === '' || $prop === 'default') return false;
        if (in_array(static::getTypeCode(), self::PROP_FIELD_TYPE_CODES, true)) return true;
        if ($prop === static::getTypeCode()) return false;
        return $this->canFieldStyles($prop);
    }

    /**
     * Панель «Стили» выбранного data-prop (тот же слайдер, что у поля, со скрытыми
     * остальными настройками): single - только стили поля/блока, full - все настройки.
     * Стили блока - тот же виджет sbStylesPanel('', ...), что в форме блока (настройки BP).
     */
    public function getPropPanelHtml(string $prop, bool $full = false): string
    {
        $prop = trim($prop);
        if ($prop === '') $prop = 'default';
        $base = ($prop === 'default' || $prop === static::getTypeCode()) ? '' : $prop;
        $config = $this->getFormConfig();
        if (!array_key_exists('BP', $config)) {
            $config['BP'] = ['NAME' => 'Брейкпоинты блока', 'TYPE' => 'SB'];
        }
        ob_start();
        if ($full) {
            echo $this->getEditPageHeaderHtml();
            foreach ($config as $code => $field) {
                echo $this->getEditFieldHtml((string)$code, (array)$field);
            }
            return $this->awzOpenFieldStyles((string)ob_get_clean());
        }
        if ($base === '') {
            $label = 'Оформление блока';
            $rendered = '';
            foreach ($config as $code => $field) {
                if (!in_array((string)$code, ['BP', 'BLOCK_CLASS', 'BG', 'WRAP_CLASS', 'WRAP_BG'], true)) continue;
                $rendered .= $this->getEditFieldHtml((string)$code, (array)$field);
            }
            if ($rendered === '') {
                $rendered = '<div class="awz-field-wrap"><div class="awz-field">'
                    .'<div class="awz-field-head"><label>'.htmlspecialcharsbx($label).'</label>'
                    .'<a href="#" class="awz-field-styles-link">стили</a></div>'
                    .$this->sbStylesPanel('', $label)
                    .'</div></div>';
            }
            return $this->awzOpenFieldStyles((string)ob_get_clean());
        }
        if (isset($config[$base])) {
            echo $this->getEditFieldHtml($base, (array)$config[$base]);
            return $this->awzOpenFieldStyles((string)ob_get_clean());
        }
        // поля нет в конфиге (напр. отдельное поле блока) - только панель стилей
        $label = $base;
        echo '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx($label).'</label>'
            .'<a href="#" class="awz-field-styles-link">стили</a></div>'
            .$this->sbStylesPanel($base, $label)
            .'</div></div>';
        return $this->awzOpenFieldStyles((string)ob_get_clean());
    }

    /**
     * Единый контрол «− [Значение ▾] +» со списком значений (виджет panels.js `control-r`,
     * регистрируется через window.awzSbRegisterControl). Заменяет все степперы ±.
     *
     * Эталонный HTML (генерируется этим методом):
     *   <span class="awz-sb awz-ctl [cls]" data-kind="control-r" data-items='[{"v":"","n":"—"},...]'
     *         data-empty="—" [data-model="cascade|side|key|plain"] [data-bp="def"] [data-raw="..."]
     *         [data-key="t"] [data-icon-title="..."] [title="..."]>
     *     <span class="awz-sb-label">Подпись</span>                       (если передан label)
     *     <span class="awz-ctl-icon">SVG</span>                          (если передан icon)
     *     <span class="awz-ctl-st awz-st">
     *       <button type="button" class="awz-ctl-minus" data-minus>−</button>
     *       <span class="awz-ctl-cur awz-sb-cur awz-st-val" data-ctl-label>&mdash;</span>
     *       <button type="button" class="awz-ctl-plus" data-plus>+</button>
     *     </span>
     *     <input type="hidden" class="awz-editor-input" data-field="CODE" value="...">
     *   </span>
     *
     * Виджет `control-r` (panels.js): клик по «−»/«+» перебирает элементы списка data-items
     * (циклически: за последним — пустое значение/первый элемент, ниже первого — пустое);
     * клик по значению открывает выпадающий список всех значений (выбранное — отмечено).
     * Подпись текущего значения — в [data-ctl-label] (data-empty - для пустого).
     *
     * Режимы записи значения в input[data-field]:
     *   cascade (по умолчанию) - JSON-стейт по брейкпоинтам {def: v, sm: v, ...} для активного
     *                            брейкпоинта (таб-виджетов в панели); значение из input читается
     *                            как скаляр s[bp] (или из data-raw, если input ещё не JSON);
     *   side                   - JSON-стейт вида {def:{t,r,b,l,all},sm:{...},...} (отступы),
     *                            ключ стороны из data-key;
     *   key                    - JSON-стейт вида {def:{h,w},...}, ключ из data-key (размер 100%);
     *   plain                  - значение строкой (без JSON).
     * Атрибуты data-raw/data-field (opt raw - текущее значение) делают виджет самодостаточным
     * (панель быстрых стилей, без input): живое переключение классов до сохранения делает
     * site-editor.js (applyInlineQuickField). Возвращает пустую строку,
     * если в $items нет элементов.
     *
     * @param string $code  код параметра (data-field input)
     * @param array  $items элементы списка: ['v' => значение (строка), 'n' => подпись (строка)]
     * @param array  $opts  label - подпись контрола; icon - HTML иконки; iconTitle/title - подсказки;
     *                      cls - доп. классы корня; empty - подпись пустого значения (по умолч. '—');
     *                      model - режим записи (cascade|side|key|plain); bp - брейкпоинт (def по умолч.);
     *                      key - ключ для model=side|key; raw - текущее значение (данное для data-raw);
     *                      input - разрешить ввод произвольного значения в выпадающем списке (data-ctl-input);
     *                      assets - подключать ассеты sbAssets() (по умолч. true)
     * @return string HTML контрола
     */
    protected function sbControlHtml(string $code, array $items, array $opts = []): string
    {
        $norm = [];
        foreach (array_values($items) as $it) {
            if (is_array($it)) {
                $norm[] = ['v' => isset($it['v']) ? (string)$it['v'] : '', 'n' => isset($it['n']) ? (string)$it['n'] : ''];
            } else {
                $norm[] = ['v' => (string)$it, 'n' => (string)$it];
            }
        }
        if (!$norm) return '';
        $model = (string)($opts['model'] ?? 'cascade');
        if (!in_array($model, ['cascade', 'side', 'key', 'plain'], true)) $model = 'cascade';
        $cls = trim('awz-ctl '.(string)($opts['cls'] ?? ''));
        $empty = (string)($opts['empty'] ?? '—');
        $bp = (string)($opts['bp'] ?? 'def');
        $key = (string)($opts['key'] ?? '');
        $title = (string)($opts['title'] ?? '');
        $iconTitle = (string)($opts['iconTitle'] ?? '');
        $icon = (string)($opts['icon'] ?? '');
        $label = (string)($opts['label'] ?? '');
        $raw = (string)($opts['raw'] ?? '');
        $rawProvided = array_key_exists('raw', $opts);
        $ctlFor = (string)($opts['ctl_for'] ?? '');
        $freeInput = !empty($opts['input']);
        $attrs = ' data-kind="control-r"'
            .' data-items="'.htmlspecialcharsbx(Json::encode($norm)).'"'
            .' data-empty="'.htmlspecialcharsbx($empty).'"'
            .($freeInput ? ' data-ctl-input="1"' : '')
            .($model !== 'cascade' ? ' data-model="'.htmlspecialcharsbx($model).'"' : '')
            .($bp !== 'def' ? ' data-bp="'.htmlspecialcharsbx($bp).'"' : '')
            .($key !== '' ? ' data-key="'.htmlspecialcharsbx($key).'"' : '')
            .($rawProvided ? ' data-raw="'.htmlspecialcharsbx($raw).'" data-field="'.htmlspecialcharsbx($code).'"' : '')
            .($ctlFor !== '' ? ' data-ctl-for="'.htmlspecialcharsbx($ctlFor).'"' : '')
            .($iconTitle !== '' ? ' data-icon-title="'.htmlspecialcharsbx($iconTitle).'"' : '')
            .($title !== '' ? ' title="'.htmlspecialcharsbx($title).'"' : '');
        $html = '<span class="awz-sb '.$cls.'"'.$attrs.'>'
            .($label !== '' ? '<span class="awz-sb-label">'.htmlspecialcharsbx($label).'</span>' : '')
            .($icon !== '' ? '<span class="awz-ctl-icon"'.($iconTitle !== '' ? ' title="'.htmlspecialcharsbx($iconTitle).'"' : '').'>'.$icon.'</span>' : '')
            .'<span class="awz-ctl-st awz-st">'
            .'<button type="button" class="awz-ctl-minus" data-minus aria-label="Уменьшить">&minus;</button>'
            .'<span class="awz-ctl-cur awz-sb-cur awz-st-val" data-ctl-label>&mdash;</span>'
            .'<button type="button" class="awz-ctl-plus" data-plus aria-label="Увеличить">+</button>'
            .'</span>'
            // raw-виджет (панель быстрых стилей) самодостаточен: input не нужен,
            // иначе JS инициализирует контрол в «панельном» режиме и клики не применяются
            .($ctlFor === '' && !$rawProvided ? '<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($this->sbStateValue($code)).'">' : '')
            .'</span>';
        return !empty($opts['assets']) ? self::sbAssets().$html : $html;
    }

    /**
     * HTML быстрых действий для inline-редактирования текста (без слайдера):
     * в одну строку - размер шрифта, цвет, межстрочный интервал (степперы −/+).
     * Те же виджеты панели «Стили» (.awz-sb), но компактные. JS переводит текст
     * поля в input и ставит эту панель над ним.
     */
    public function getPropHtmlPanel(string $prop): string
    {
        $prop = trim($prop);
        if ($prop === '' || $prop === 'default' || $prop === static::getTypeCode()) {
            return '';
        }
        $config = $this->getFormConfig();
        if (!isset($config[$prop])) return '';
        $pfx = strtoupper($prop);
        $f = $pfx.'_FONT';
        $sizes = [];
        foreach ([8, 10, 11, 12, 13, 14, 15, 16, 18, 20, 22, 24, 26, 28, 30, 32, 36, 38, 40, 44] as $n) {
            $sizes[] = ['v' => (string)$n, 'n' => (string)$n];
        }
        $lhs = [];
        foreach (range(100, 200, 5) as $n) {
            $lhs[] = ['v' => (string)$n, 'n' => $n.'%'];
        }
        // компактные контролы «− [значение] +»: значение - список (control-r),
        // размер и интервал подписаны иконками (title - подсказка)
        $fontIcon = '<svg viewBox="0 0 16 16" width="13" height="13" fill="currentColor" aria-hidden="true"><path d="M2 3h12v2.2h-1.5V4.4H8.9v7.7h1.4V13.5H5.7v-1.4h1.5V4.4H3.5v.8H2V3z"/></svg>';
        $lhIcon = '<svg viewBox="0 0 16 16" width="13" height="13" fill="currentColor" aria-hidden="true"><path d="M6 3h9v1.4H6V3zm0 4.3h9v1.4H6V7.3zM6 11.6h9v1.4H6v-1.4zM2.2 2.2l1.6 1.6L5.4 2.2v1.5L3.8 5.3 2.2 3.7V2.2zm0 11.6 1.6-1.6 1.6 1.6v-1.5L3.8 10.7l-1.6 1.6v1.5zM3.8 5.3v5.4h-.9V5.3h.9z"/></svg>';
        $ct = function (string $suffix, string $icon, array $items, string $title) use ($f, $pfx): string {
            $field = $f.'_'.$suffix;
            return $this->sbControlHtml($field, $items, [
                'cls' => 'awz-quick-ctl',
                'empty' => '—',
                'icon' => $icon,
                'iconTitle' => $title,
                'title' => $title,
                'raw' => $this->sbFieldFontValue($pfx, $suffix),
                'assets' => false,
            ]);
        };
        $colorVal = $this->sbFieldColor($pfx);
        $color = '<div class="awz-sb awz-quick-color">'
            .'<span class="awz-sb-label">Цвет</span>'
            .'<input type="text" class="awz-editor-input awz-sb-color" data-field="'.htmlspecialcharsbx($pfx.'_COLOR').'" data-cascade="1" data-cascade-state="'.htmlspecialcharsbx($this->sbStateValue($pfx.'_COLOR')).'" data-raw="'.htmlspecialcharsbx($colorVal).'" value="'.htmlspecialcharsbx($colorVal).'" placeholder="#fff">'
            .'<button type="button" class="awz-color-btn" title="Выбрать цвет" style="background:'.htmlspecialcharsbx($colorVal).'"></button>'
            .'</div>';
        // сегмент: выравнивание (иконки-кнопки)
        $alignBtns = '';
        foreach (['left' => 'По левому краю', 'center' => 'По центру', 'right' => 'По правому краю', 'justify' => 'По ширине'] as $val => $name) {
            $alignBtns .= '<button type="button" data-val="'.$val.'" title="'.$name.' (повторный клик — отмена)">'.$this->sbAlignIcon($val).'</button>';
        }
        $align = '<div class="awz-sb awz-quick-seg" data-kind="seg-r" data-field="'.htmlspecialcharsbx($pfx.'_ALIGN').'" data-raw="'.htmlspecialcharsbx($this->sbFieldFontValue($pfx, 'ALIGN')).'" title="Выравнивание">'
            .'<div class="awz-sb-seg">'.$alignBtns.'</div></div>';
        // списки значений (как в панели «Стили»): жирность, стиль, регистр — контролы control-r
        $weightItems = [['v' => '', 'n' => '—'], ['v' => 'fw-light', 'n' => 'light'], ['v' => 'fw-normal', 'n' => 'normal'], ['v' => 'fw-medium', 'n' => 'medium'], ['v' => 'fw-semibold', 'n' => 'semibold'], ['v' => 'fw-bold', 'n' => 'bold']];
        $styleItems = [['v' => '', 'n' => '—'], ['v' => 'normal', 'n' => 'normal'], ['v' => 'italic', 'n' => 'italic'], ['v' => 'oblique', 'n' => 'oblique']];
        $trItems = [['v' => '', 'n' => '—'], ['v' => 'uppercase', 'n' => 'AA — заглавные'], ['v' => 'lowercase', 'n' => 'aa — строчные'], ['v' => 'capitalize', 'n' => 'Aa — каждое слово'], ['v' => 'none', 'n' => 'none — как в тексте']];
        $weight = $ct('WEIGHT', '<span class="awz-ctl-b">B</span>', $weightItems, 'Жирность');
        $style = $ct('STYLE', '<span class="awz-ctl-i">I</span>', $styleItems, 'Стиль');
        $transform = $ct('TRANSFORM', '<span class="awz-ctl-aa">AA</span>', $trItems, 'Регистр');
        // тег заголовка (TITLE_TAG) - только у полей TITLE блоков с этой опцией,
        // наш контрол-список «− [значение ▾] +» (значение скалярное, model=plain)
        $tagCtl = '';
        if ($pfx === 'TITLE' && $this->useTitleTag()) {
            $tagItems = [
                ['v' => 'h1', 'n' => 'H1'], ['v' => 'h2', 'n' => 'H2'], ['v' => 'h3', 'n' => 'H3'],
                ['v' => 'h4', 'n' => 'H4'], ['v' => 'p', 'n' => 'P'], ['v' => 'b', 'n' => 'B'],
            ];
            $tagCtl = $this->sbControlHtml('TITLE_TAG', $tagItems, [
                'cls' => 'awz-quick-ctl',
                'model' => 'plain',
                'icon' => '<span class="awz-ctl-tag">H</span>',
                'iconTitle' => 'Тег заголовка',
                'title' => 'Тег заголовка',
                'raw' => (string)$this->getParam('TITLE_TAG', 'h2'),
                'assets' => false,
            ]);
        }
        return '<div class="awz-editor-quick-panel awz-editor-prop-panel" data-quick-prop="'.htmlspecialcharsbx($prop).'">'
            // тег заголовка - первым: тег (h2 и т.д.) переопределяет стили редактора
            .$tagCtl
            .$ct('SIZE', $fontIcon, $sizes, 'Размер шрифта')
            .$ct('LH', $lhIcon, $lhs, 'Межстрочный интервал')
            .$color
            .'<span class="awz-quick-sep" aria-hidden="true"></span>'
            .$align
            .$weight
            .$style
            .$transform
            .'<button type="button" class="awz-editor-quick-close" title="Применить"><svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M6.3 12.9 2.2 8.8l1.4-1.4 2.7 2.7 6.1-6.1 1.4 1.4z" fill="#2e9e44"/></svg></button>'
            .'</div>';
    }

    /**
     * Текущее значение шрифтового/цветового параметра поля (каскад по брейкпоинтам,
     * последнее заданное значение - как в sbFontTokens/sbFieldColor): используется для
     * data-raw виджетов панели быстрых стилей (живое обновление классов до сохранения).
     * $suffix - SIZE|LH|WEIGHT|STYLE|TRANSFORM или COLOR.
     */
    protected function sbFieldFontValue(string $fieldCode, string $suffix): string
    {
        $prefix = $fieldCode !== '' ? $fieldCode.'_' : '';
        if ($suffix === 'COLOR') {
            return $this->sbFieldColor($fieldCode);
        }
        $state = $this->sbStateArr($suffix === 'ALIGN' ? $prefix.'ALIGN' : $prefix.'FONT_'.$suffix);
        $value = '';
        foreach (self::SB_BPS as $bp) {
            $cur = (string)($state[$bp] ?? '');
            if ($cur !== '') $value = $cur;
        }
        return $value;
    }

    /** data-prop отдельных полей без одноименного рендер-конфига (стили есть, текста нет) */
    protected const PROP_STRUCT_CODES = ['ITEM', 'ITEMS', 'ICONS', 'PLAY_COLOR'];

    /**
     * Есть ли у блока опция «тег заголовка» (TITLE_TAG) — показывается в панели
     * быстрых стилей поля TITLE. Переопределяется типами блоков с TITLE_TAG.
     */
    protected function useTitleTag(): bool
    {
        return false;
    }

    /**
     * Является ли data-prop составным/служебным (не текстовым в форме и в разметке):
     * ITEM/ITEMS (повторяющиеся пункты), ICONS, PLAY_COLOR - у них есть панель стилей
     * поля, но инлайн-редактировать в них нечего (текст пунктов хранится в ITEMS).
     */
    public function propIsNonText(string $prop): bool
    {
        $prop = strtoupper(trim($prop));
        return in_array($prop, self::PROP_STRUCT_CODES, true);
    }

    /**
     * Конфиг поля data-prop по полной форме блока (getFormConfig):
     * код поля => описание (NAME/TYPE/...); пусто, если поля в форме нет.
     */
    public function getPropFieldConfig(): array
    {
        return (array)$this->getFormConfig();
    }

    /**
     * Тип инлайн-контрола для data-prop: 'editor' - поле TYPE=HTML (текст открывается
     * в textarea; простой TEXTAREA без редактора), 'textarea' - простой TEXTAREA
     * (обычное поле ввода текста, открывается в textarea), 'input' - обычное поле ввода
     * (STRING/SELECT и прочее). Для неизвестных data-prop - 'input'.
     */
    public function getPropFieldControlType(string $prop): string
    {
        $prop = trim($prop);
        if ($prop === '' || $prop === 'default' || $prop === static::getTypeCode()) return 'input';
        $config = $this->getFormConfig();
        $type = isset($config[$prop]) ? (string)($config[$prop]['TYPE'] ?? '') : '';
        if ($type === 'HTML') return 'editor';
        if ($type === 'TEXTAREA') return 'textarea';
        return 'input';
    }

    /**
     * В панели стилей (окно после клика по data-prop) панель «Стили» должна быть
     * раскрыта сразу: убираем display:none у .awz-field-styles и ставим active ссылке.
     */
    protected function awzOpenFieldStyles(string $html): string
    {
        if ($html === '') return $html;
        $html = str_replace('<div class="awz-field-styles" style="display:none">', '<div class="awz-field-styles" style="display:block">', $html);
        $html = str_replace('<a href="#" class="awz-field-styles-link">', '<a href="#" class="awz-field-styles-link active">', $html);
        return $html;
    }

    /** CSS-фон поля из панели «Стили» (<FIELD>_BG) */
    protected function sbFieldBgCss(string $fieldCode): string
    {
        $prefix = $fieldCode !== '' ? $fieldCode.'_' : '';
        $bg = trim((string)$this->getParam($prefix.'BG', ''));
        return $bg !== '' ? 'background:'.htmlspecialcharsbx($bg).';' : '';
    }

    /**
     * Контекст админки: в админке блоки выводятся только в системе классов awz-edt-*
     * (Bootstrap 5 в админке не подключен).
     */
    public static function isAdminContext(): bool
    {
        if (defined('ADMIN_SECTION') && ADMIN_SECTION === true) return true;
        global $APPLICATION;
        if (is_object($APPLICATION) && method_exists($APPLICATION, 'GetCurPage')) {
            $page = (string)$APPLICATION->GetCurPage(false);
            if ($page !== '' && strpos($page, '/bitrix/admin/') === 0) return true;
        }
        return false;
    }

    /**
     * Режим системы классов на сайте, задаваемый компонентом ('awz'|'bs'; '' — по параметру блока).
     */
    public static string $modeOverride = '';

    public static function setModeOverride(string $mode): void
    {
        self::$modeOverride = in_array($mode, ['awz', 'bs'], true) ? $mode : '';
    }

    /**
     * Система классов awz-edt-*: в админке - всегда, на сайте - по режиму компонента
     * (modeOverride, параметр STYLE_MODE); без него - всегда awz-edt-* (edt).
     * (Bootstrap 5 допустим на сайте только при подключенном фреймворке).
     */
    public function useEdtMode(): bool
    {
        if (self::isAdminContext()) return true;
        return self::$modeOverride !== 'bs';
    }

    /**
     * Рендер блока - через компонент awz:editor.landingblock
     */
    public function render(): string
    {
        global $APPLICATION;
        // наборы стилей (<BASE>_STYLE_SET) применяются к параметрам до вывода -
        // единая точка для всех типов блоков
        $this->sbApplyStyleSets();
        ob_start();
        $APPLICATION->IncludeComponent(
            'awz:editor.landingblock',
            '',
            [
                'IBLOCK_ID' => Iblock::getIblockId(),
                'ELEMENT_ID' => $this->id,
                'TYPE' => static::getTypeCode(),
                'PARAMS' => $this->params,
                'ITEM_NAME' => $this->name,
            ],
            false,
            ['HIDE_ICONS' => 'Y']
        );
        return (string)ob_get_clean();
    }

    /**
     * HTML-контент блока на сайте (view) - переопределяется в типах
     */
    public function getViewHtml(): string
    {
        $result = '';
        foreach (static::getSettingsConfig() as $code => $field) {
            // HTML-поля рендерятся в наследниках (значение в DETAIL_TEXT)
            if (($field['TYPE'] ?? '') === 'HTML') continue;
            $value = (string)($this->params[$code] ?? '');
            if ($value === '') continue;
            if ($field['TYPE'] === 'TEXTAREA') {
                $result .= '<div class="awz-editor-view-'.$code.'">'.nl2br(htmlspecialcharsbx($value)).'</div>';
            } else {
                $result .= '<div class="awz-editor-view-'.$code.'">'.htmlspecialcharsbx($value).'</div>';
            }
        }
        return $result;
    }

    /**
     * Значение поля формы редактирования (переопределяется в типах, напр. CONTENT из DETAIL_TEXT)
     */
    public function getSettingValue(string $code): string
    {
        return (string)$this->getParam($code, '');
    }

    /**
     * Ссылка «стили» и панель стилей у поля формы (переопределяется в типах,
     * где стили поля не нужны - у блока есть общая панель «Оформление блока»)
     */
    protected function canFieldStyles(string $code): bool
    {
        return true;
    }

    /**
     * Верхний блок формы редактирования (до «Названия»).
     * Режим системы классов задается только параметром компонента (STYLE_MODE) —
     * виджет в настройках блока не выводится.
     */
    public function getEditPageHeaderHtml(): string
    {
        return '';
    }

    /** Нормализованное JSON-значение состояния по брейкпоинтам (для hidden-инпута виджета) */
    protected function sbStateValue(string $code, string $legacyValue = ''): string
    {
        $raw = (string)$this->getParam($code, '');
        $decoded = null;
        try {
            $d = Json::decode($raw);
            if (is_array($d)) $decoded = $d;
        } catch (\Throwable $e) {}
        if ($decoded === null) {
            $decoded = ['def' => $raw !== '' ? $raw : $legacyValue];
        } elseif (!array_key_exists('def', $decoded)) {
            // легаси: плоская структура (скаляр или {t,r,b,l,all})
            $decoded = ['def' => $decoded];
        }
        if (!array_key_exists('def', $decoded) || $decoded['def'] === null) {
            $decoded['def'] = $legacyValue;
        }
        $defIsArray = is_array($decoded['def']);
        foreach (['sm', 'md', 'lg', 'xl'] as $bp) {
            if (!array_key_exists($bp, $decoded) || $decoded[$bp] === null) {
                // важно: пустой ассоц-стейт должен быть объектом ({}), а не массивом ([]):
                // иначе JS-виджеты пишут значения в массив и JSON.stringify их теряет
                $decoded[$bp] = $defIsArray ? (object)[] : '';
            }
        }
        return Json::encode($decoded);
    }

    /** Сырое состояние по брейкпоинтам (для вывода) */
    protected function sbStateArr(string $code): array
    {
        $raw = (string)$this->getParam($code, '');
        $decoded = null;
        try {
            $d = Json::decode($raw);
            if (is_array($d)) $decoded = $d;
        } catch (\Throwable $e) {}
        if ($decoded === null) $decoded = ['def' => $raw];
        elseif (!array_key_exists('def', $decoded)) $decoded = ['def' => $decoded];
        return $decoded;
    }

    /** Каскадный параметр состояния по брейкпоинтам (нормализуется при сохранении) */
    protected function isCascadeParam(string $code): bool
    {
        $exact = ['MAR', 'PAD', 'LAY', 'GAP', 'RADIUS', 'BORDER', 'BORDER_STYLE', 'BORDER_COLOR', 'GRID', 'GRID_W', 'ORDER', 'OFFSET', 'ALIGN', 'FONT_SIZE', 'FONT_LH', 'FONT_WEIGHT', 'FONT_STYLE', 'FONT_TRANSFORM'];
        if (in_array($code, $exact, true)) return true;
        return (bool)preg_match('/_(MAR|PAD|LAY|GAP|RADIUS|BORDER|BORDER_STYLE|BORDER_COLOR|OFFSET|ALIGN|FONT_SIZE|FONT_LH|FONT_WEIGHT|FONT_STYLE|FONT_TRANSFORM)$/', $code);
    }

    /**
     * Схлопывание дублей по брейкпоинтам: значение bp, равное унаследованному
     * с меньших табов, не сохраняется (медиа min-width и так его покрывают).
     */
    protected function sbNormalizeCascadeParam(string $code): string
    {
        $state = $this->sbStateArr($code);
        $isAssoc = false;
        foreach ($state as $v) {
            if (is_array($v)) $isAssoc = true;
        }
        $result = [];
        $prev = $isAssoc ? [] : '';
        foreach (self::SB_BPS as $bp) {
            if (!array_key_exists($bp, $state)) continue;
            $v = $state[$bp];
            if ($isAssoc) {
                if (!is_array($v)) continue;
                $clean = [];
                foreach ($v as $k => $pv) {
                    $pv = (string)$pv;
                    if ($pv === '') continue;
                    $inherited = is_array($prev) ? (string)($prev[$k] ?? '') : (string)$prev;
                    if ($pv === $inherited) continue;
                    $clean[$k] = $pv;
                }
                if ($clean !== []) {
                    $result[$bp] = $clean;
                    $prev = array_merge(is_array($prev) ? $prev : [], $clean);
                }
            } else {
                $sv = (string)$v;
                if ($sv === '' || $sv === (string)$prev) continue;
                $result[$bp] = $sv;
                $prev = $sv;
            }
        }
        if ($result === []) return '';
        return Json::encode($result);
    }

    /**
     * Дополнительный виджет после контрола поля (под инпутом) - переопределяется в типах
     */
    protected function sbFieldAfterWidget(string $code): string
    {
        return '';
    }

    /**
     * Виджет расположения поля (в панели «стили», базово для всех блоков):
     * d-block/d-flex, flex-row/column, wrap/nowrap, justify-content, align-items.
     * Значения в params[<CODE>_LAY] = {def:{d,dir,wrap,jc,ai}, sm:{...}, ...}
     */
    protected function sbLayoutWidget(string $fieldCode, string $title, ?string $explicitCode = null): string
    {
        $assets = self::sbAssets();
        $code = $explicitCode !== null ? $explicitCode : $fieldCode.'_LAY';
        $value = $this->sbStateValue($code);
        $rows = [
            'd' => ['display', ['none' => '∅', 'block' => '▤', 'flex' => '⇹', 'inline' => '▭', 'inline-block' => '▣', 'inline-flex' => '⇻'], ['none' => 'd-none', 'block' => 'd-block', 'flex' => 'd-flex', 'inline' => 'd-inline', 'inline-block' => 'd-inline-block', 'inline-flex' => 'd-inline-flex']],
            'dir' => ['flex-direction', ['row' => '↔', 'column' => '↕'], ['' => 'авто', 'row' => 'flex-row', 'column' => 'flex-column']],
            'wrap' => ['flex-wrap', ['wrap' => '⤺', 'nowrap' => '⤻'], ['' => 'авто', 'wrap' => 'flex-wrap', 'nowrap' => 'flex-nowrap']],
            'jc' => ['justify-content', ['start' => '⇤', 'center' => '⇔', 'end' => '⇥', 'between' => '⇹', 'around' => '⇠⇢', 'evenly' => '≡'], ['' => 'авто', 'start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'between' => 'space-between', 'around' => 'space-around', 'evenly' => 'space-evenly']],
            'ai' => ['align-items', ['start' => '⇧', 'center' => '⇕', 'end' => '⇩', 'baseline' => '⇲', 'stretch' => '⤢'], ['' => 'авто', 'start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end', 'baseline' => 'baseline', 'stretch' => 'stretch']],
            'ac' => ['align-content', ['start' => '⇱', 'center' => '⇕', 'end' => '⇲', 'between' => '⇹', 'around' => '⠿', 'evenly' => '≡', 'stretch' => '⤢'], ['' => 'авто', 'start' => 'align-content-start', 'center' => 'align-content-center', 'end' => 'align-content-end', 'between' => 'align-content-between', 'around' => 'align-content-around', 'evenly' => 'align-content-evenly', 'stretch' => 'align-content-stretch']],
        ];
        $html = '';
        foreach ($rows as $prop => $row) {
            $btns = '';
            foreach ($row[1] as $val => $icon) {
                $btns .= '<button type="button" data-prop="'.$prop.'" data-val="'.htmlspecialcharsbx($val).'" title="'.htmlspecialcharsbx($row[2][$val]).' (повторный клик — отмена)">'.$icon.'</button>';
            }
            // display виден всегда, flex-свойства - только при display flex/inline-flex
            $rowCls = $prop === 'd' ? 'awz-lay-row' : 'awz-lay-row awz-lay-flexrow';
            $html .= '<div class="awz-sb-seg '.$rowCls.'"><span class="awz-lay-name">'.htmlspecialcharsbx($row[0]).'</span>'.$btns.'</div>';
        }
        return $assets.'<div class="awz-sb" data-kind="layout-r">'
            .'<div class="awz-sb-label">Расположение: '.htmlspecialcharsbx($title).'</div>'
            .$html
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($value).'">'
            .'</div>';
    }

    /**
     * Токены расположения поля: только явно установленные значения.
     * Медиа min-width покрывают старшие брейкпоинты, дублировать классы по табам не нужно;
     * flex-свойства применяются, когда display (явный или унаследованный) - flex/inline-flex.
     */
    protected function sbLayoutTokens(string $code): array
    {
        $state = $this->sbStateArr($code);
        $dCur = '';
        $tokens = [];
        foreach (self::SB_BPS as $bp) {
            $s = is_array($state[$bp] ?? null) ? $state[$bp] : [];
            $d = (string)($s['d'] ?? '');
            if ($d !== '') {
                $dCur = $d;
                $tokens[] = 'flex:'.$bp.':d:'.$d;
            }
            if (!in_array($dCur, ['flex', 'inline-flex'])) continue;
            foreach (['dir', 'wrap', 'jc', 'ai', 'ac'] as $k) {
                $v = (string)($s[$k] ?? '');
                if ($v !== '') $tokens[] = 'flex:'.$bp.':'.$k.':'.$v;
            }
        }
        return $tokens;
    }

    /**
     * Стопка Радиус/Рамка/Gap (в панели стилей, справа от боксов отступов)
     */
    protected function sbStepperCol(string $radiusCode, string $borderCode, string $gapCode): string
    {
        $assets = self::sbAssets();
        $stepper = function (string $code, string $title, array $items): string {
            // единый контрол «− [значение ▾] +» (control-r)
            return $this->sbControlHtml($code, $items, ['label' => $title, 'empty' => '—', 'assets' => false]);
        };
        return $assets.'<div class="awz-sb-col">'
            .$stepper($radiusCode, 'Радиус', [
                ['v' => '', 'n' => '—'],
                ['v' => 'rounded-0', 'n' => '0'],
                ['v' => 'rounded-1', 'n' => '1'],
                ['v' => 'rounded-2', 'n' => '2'],
                ['v' => 'rounded-3', 'n' => '3'],
                ['v' => 'rounded-4', 'n' => '4'],
                ['v' => 'rounded-5', 'n' => '5'],
                ['v' => 'rounded-circle', 'n' => 'круг'],
                ['v' => 'rounded-pill', 'n' => 'капсула'],
            ])
            .$stepper($borderCode, 'Рамка', [
                ['v' => '', 'n' => '—'],
                ['v' => 'border-1', 'n' => '1px'],
                ['v' => 'border-2', 'n' => '2px'],
                ['v' => 'border-3', 'n' => '3px'],
                ['v' => 'border-4', 'n' => '4px'],
            ])
            .$stepper($gapCode, 'Gap', [
                ['v' => '', 'n' => '—'],
                ['v' => '0', 'n' => '0'],
                ['v' => '1', 'n' => '1'],
                ['v' => '2', 'n' => '2'],
                ['v' => '3', 'n' => '3'],
                ['v' => '4', 'n' => '4'],
                ['v' => '5', 'n' => '5'],
            ])
            .'</div>';
    }

    /**
     * Фон (background) - произвольное значение
     */
    protected function sbBgWidget(string $code): string
    {
        $assets = self::sbAssets();
        return $assets.'<div class="awz-sb">'
            .'<div class="awz-sb-label">Фон (background)</div>'
            .'<input type="text" class="awz-editor-input awz-sb-bg" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx((string)$this->getParam($code, '')).'" placeholder="#fff / red / url(...)">'
            .'</div>';
    }

    /**
     * Цвет текста - произвольное значение (в панели стилей после «Фон»)
     */
    protected function sbTextColorWidget(string $code): string
    {
        $assets = self::sbAssets();
        return $assets.'<div class="awz-sb">'
            .'<div class="awz-sb-label">Цвет текста</div>'
            .'<input type="text" class="awz-editor-input awz-sb-color" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx((string)$this->getParam($code, '')).'" placeholder="#fff / red">'
            .'</div>';
    }

    /**
     * Цвет текста поля/блока (COLOR из панели стилей): каскад по брейкпоинтам,
     * читается из JSON-стейта ({def: "..."}). Пустая строка - не задан.
     */
    protected function sbFieldColor(string $fieldCode = ''): string
    {
        $prefix = $fieldCode !== '' ? $fieldCode.'_' : '';
        $state = $this->sbStateArr($prefix.'COLOR');
        $value = '';
        foreach (self::SB_BPS as $bp) {
            $cur = (string)($state[$bp] ?? '');
            if ($cur !== '') $value = $cur;
        }
        return $value;
    }

    /**
     * Набор стилей: привязка панели «Стили» к сохранённому набору (таблица
     * awz_editor_style_set через API styleSetList/styleSetSave). Значение -
     * <BASE>_STYLE_SET (id набора или пусто). Список/логика - в JS (data-kind="style-set").
     */
    protected function sbStyleSetWidget(string $base, bool $compact = false): string
    {
        $code = $base !== '' ? $base.'_STYLE_SET' : 'STYLE_SET';
        $assets = self::sbAssets();
        $val = (string)$this->getParam($code, '');
        if ($compact) {
            // компактный inline-вариант в строке табов устройств
            return '<span class="awz-sb awz-style-set awz-style-set-compact" data-kind="style-set" data-base="'.htmlspecialcharsbx($base).'" title="Набор стилей: сохранённые значения панели. Один набор можно выбрать в нескольких блоках/полях - кнопка «обновить» перезапишет его во всех местах сразу. Ручное изменение параметра отвязывает набор.">'
                .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($val).'">'
                .'<select class="awz-ss-select" title="Набор стилей"><option value="">— не задан —</option></select>'
                .'<button type="button" class="awz-ss-btn awz-ss-save" title="Сохранить текущие значения панели как новый набор">в набор</button>'
                .'<button type="button" class="awz-ss-btn awz-ss-update" title="Перезаписать выбранный набор текущими значениями (изменится во всех блоках)">обновить</button>'
                .'<button type="button" class="awz-ss-btn awz-ss-unlink" title="Отвязать набор (текущие значения остаются)">отвязать</button>'
                .'</span>';
        }
        return $assets.'<div class="awz-sb awz-style-set" data-kind="style-set" data-base="'.htmlspecialcharsbx($base).'">'
            .'<div class="awz-sb-label">Набор стилей</div>'
            .'<div class="awz-ss-row">'
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($val).'">'
            .'<select class="awz-ss-select"><option value="">— не задан —</option></select>'
            .'<button type="button" class="awz-ss-btn awz-ss-save" title="Сохранить текущие значения панели как новый набор">в набор</button>'
            .'<button type="button" class="awz-ss-btn awz-ss-update" title="Перезаписать выбранный набор текущими значениями (изменится во всех блоках)">обновить</button>'
            .'<button type="button" class="awz-ss-btn awz-ss-unlink" title="Отвязать набор (текущие значения остаются)">отвязать</button>'
            .'</div>'
            .'<div class="awz-ss-note">Набор - сохранённые значения этой панели. Один набор можно выбрать в нескольких блоках/полях: кнопка «обновить» перезапишет его во всех местах сразу. Ручное изменение любого параметра панели отвязывает набор.</div>'
            .'</div>';
    }

    /**
     * Данные набора стилей по id (статический кеш на запрос)
     */
    protected function sbStyleSetData(int $id): array    {
        static $cache = [];
        if ($id <= 0) return [];
        if (!isset($cache[$id])) {
            $cache[$id] = [];
            try {
                $connection = \Bitrix\Main\Application::getConnection();
                $rs = $connection->query('SELECT DATA FROM awz_editor_style_set WHERE ID = '.(int)$id);
                if ($row = $rs->fetch()) {
                    try {
                        $d = \Bitrix\Main\Web\Json::decode((string)$row['DATA']);
                        if (is_array($d)) $cache[$id] = $d;
                    } catch (\Throwable $e) {}
                }
            } catch (\Throwable $e) {}
        }
        return $cache[$id];
    }

    /**
     * Применение наборов стилей (параметры <BASE>_STYLE_SET / STYLE_SET) к текущим
     * параметрам объекта: значения набора (ключи - суффиксы кодов: MAR, FONT_SIZE, ...)
     * накладываются на {BASE}_{SUFFIX} и дальше рендер читает их как обычные параметры.
     * Вызывать в начале getViewHtml() каждого типа блока - правка набора меняет все блоки.
     */
    public function sbApplyStyleSets(): void
    {
        $bases = [];
        foreach ($this->params as $code => $v) {
            if (is_string($v) && $v !== '' && substr_compare($code, '_STYLE_SET', -10) === 0) {
                $bases[] = substr($code, 0, -10);
            }
        }
        if ((string)($this->params['STYLE_SET'] ?? '') !== '') $bases[] = '';
        foreach ($bases as $base) {
            $id = (int)($this->params[($base !== '' ? $base.'_' : '').'STYLE_SET'] ?? 0);
            $data = $this->sbStyleSetData($id);
            if (!$data) continue;
            foreach ($data as $suffix => $val) {
                if (!is_string($suffix) || $suffix === '') continue;
                $this->params[($base !== '' ? $base.'_' : '').$suffix] = (string)$val;
            }
        }
    }

    /**
     * Токены шрифта (каскад по брейкпоинтам):
     * fs:{bp}:{size}, lh:{bp}:{n}, fw:{bp}:{class}, fsstyle:{bp}:{val}, fst:{bp}:{val}.
     * $fieldCode - база кодов: '' (блок: FONT_*) или 'TITLE'/'CONTENT' (TITLE_FONT_* ...).
     */
    protected function sbFontTokens(string $fieldCode = ''): array
    {
        $prefix = $fieldCode !== '' ? $fieldCode.'_' : '';
        $tokens = [];
        foreach (['SIZE' => 'fs', 'LH' => 'lh', 'WEIGHT' => 'fw', 'STYLE' => 'fsstyle', 'TRANSFORM' => 'fst'] as $kind => $type) {
            $state = $this->sbStateArr($prefix.'FONT_'.$kind);
            $cur = '';
            foreach (self::SB_BPS as $bp) {
                $v = (string)($state[$bp] ?? '');
                if ($v !== '') $cur = $v;
                if ($cur === '') continue;
                $tokens[] = $type.':'.$bp.':'.$cur;
            }
        }
        return $tokens;
    }

    /**
     * Какие аспекты шрифта заданы в панели «Стили» (для снятия дефолтных font-классов):
     * ['size'=>true,'weight'=>true,...]. $fieldCode - база полей (TITLE_SUBTITLE...), '' - блок (FONT_*).
     */
    protected function sbFontStyledAspects(string $fieldCode = ''): array
    {
        $prefix = $fieldCode !== '' ? $fieldCode.'_' : '';
        $map = [
            'size' => 'FONT_SIZE',
            'lh' => 'FONT_LH',
            'weight' => 'FONT_WEIGHT',
            'style' => 'FONT_STYLE',
            'transform' => 'FONT_TRANSFORM',
        ];
        $result = [];
        foreach ($map as $aspect => $suffix) {
            $state = $this->sbStateArr($prefix.$suffix);
            foreach (self::SB_BPS as $bp) {
                $v = $state[$bp] ?? '';
                if (is_array($v)) $v = implode('', $v);
                if ((string)$v !== '') {
                    $result[$aspect] = true;
                    break;
                }
            }
        }
        return $result;
    }

    /** Аспекты шрифта поля с учётом шрифтовых настроек всего блока */
    protected function sbFontStyledAspectsWithBlock(string $fieldCode = ''): array
    {
        $block = $this->sbFontStyledAspects('');
        if ($fieldCode === '') return $block;
        return array_merge($block, $this->sbFontStyledAspects($fieldCode));
    }

    /**
     * Классы шрифта элемента блока: дефолтные классы снимаются, если соответствующий
     * аспект (size/weight/...) задан в панели «Стили» поля или блока.
     * $defaults: ['size'=>['awz-edt-font-28',...], 'weight'=>['fw-bold'], 'lh'=>[], 'style'=>[], 'transform'=>[]].
     * Токены самого поля уже навешиваются на обёртку поля; при заданном блоковом аспекте
     * классы блока добавляются на элемент (нужно для h2 и др. элементов с дефолтами Bootstrap).
     */
    protected function sbFontClasses(string $fieldCode, array $defaults, bool $edt = true): array
    {
        $aspects = [
            'size' => 'fs',
            'lh' => 'lh',
            'weight' => 'fw',
            'style' => 'fsstyle',
            'transform' => 'fst',
        ];
        $fieldStyled = $this->sbFontStyledAspects($fieldCode);
        $blockStyled = $this->sbFontStyledAspects('');
        $blockTokens = $this->sbFontTokens('');
        $classes = [];
        foreach ($aspects as $aspect => $tokenPrefix) {
            if (!empty($fieldStyled[$aspect])) {
                // шрифт поля задан - дефолт снимаем, токены поля уже на элементе/обёртке поля
                continue;
            }
            if (!empty($blockStyled[$aspect])) {
                // шрифт задан на блоке - навешиваем токены блока на элемент, дефолт снимаем
                foreach ($blockTokens as $token) {
                    if (strpos($token, $tokenPrefix.':') !== 0) continue;
                    $class = $this->sbTokenClass($token, $edt);
                    if ($class !== '') {
                        foreach (explode(' ', $class) as $c) if ($c !== '') $classes[] = $c;
                    }
                }
                continue;
            }
            foreach (($defaults[$aspect] ?? []) as $d) {
                if ($d !== '') $classes[] = $d;
            }
        }
        return $classes;
    }

    /**
     * Единая обёртка поля: полный набор токенов стилей из панели «Стили» -
     * отступы (MAR/PAD), расположение (LAY), decor (радиус/рамка/gap),
     * стиль/цвет рамки, выравнивание, шрифт. Все типы блоков рендерят поля
     * только через этот метод - гарантирует применение всех параметров.
     * $fieldCode - база кодов: 'TITLE', 'CONTENT', 'ICON', 'BUTTON', ... или '' (блок).
     */
    protected function sbFieldWrapTokens(string $fieldCode, bool $edt = true): array
    {
        $prefix = $fieldCode !== '' ? $fieldCode.'_' : '';
        [$borderSTokens, $borderStyle] = $this->sbFieldBorderStyleParts($fieldCode, $edt);
        [$alignTokens, $alignStyle] = $this->sbFieldAlignParts($fieldCode, $edt);
        return array_merge(
            $this->sbSpacingTokens($prefix.'MAR', 'mar'),
            $this->sbSpacingTokens($prefix.'PAD', 'pad'),
            $this->sbLayoutTokens($prefix.'LAY'),
            $this->sbFieldDecorTokens($fieldCode, $edt),
            $borderSTokens,
            $alignTokens,
            $this->sbFontTokens($fieldCode)
        );
    }

    /** Классы обёртки поля из токенов (awz-edt-классы или BS-классы) */
    protected function sbFieldWrapCls(array $tokens, bool $edt = true): string
    {
        return trim(implode(' ', array_filter(array_map(
            fn($t) => $this->sbTokenClass($t, $edt),
            $tokens
        ))));
    }

    /**
     * Inline-стиль поля из панели «Стили» (цвет текста, стиль рамки, justify)
     * + дополнительный css (фон и т.п.). Возвращает готовый атрибут style="..." или ''.
     */
    protected function sbFieldWrapStyle(string $fieldCode, string $extraCss = '', bool $edt = true): string
    {
        [, $borderStyle] = $this->sbFieldBorderStyleParts($fieldCode, $edt);
        [, $alignStyle] = $this->sbFieldAlignParts($fieldCode, $edt);
        $color = $this->sbFieldColor($fieldCode);
        $css = ($color !== '' ? 'color:'.htmlspecialcharsbx($color).';' : '')
            .$borderStyle.$alignStyle.$extraCss;
        return $css !== '' ? ' style="'.$css.'"' : '';
    }


    /**
     * Выравнивание (иконки, по табам)
     */
    protected function sbAlignWidget(string $code): string
    {
        $assets = self::sbAssets();
        $alignNames = ['left' => 'По левому краю', 'center' => 'По центру', 'right' => 'По правому краю', 'justify' => 'По ширине'];
        $alignBtns = '';
        foreach ($alignNames as $val => $name) {
            $alignBtns .= '<button type="button" data-val="'.$val.'" title="'.$name.' (повторный клик — отмена)">'.$this->sbAlignIcon($val).'</button>';
        }
        return $assets.'<div class="awz-sb" data-kind="seg-r">'
            .'<div class="awz-sb-label">Выравнивание</div>'
            .'<div class="awz-sb-seg">'.$alignBtns.'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($this->sbStateValue($code)).'">'
            .'</div>';
    }

    /**
     * Стиль и цвет рамки (видны только когда установлена рамка) - отдельными колонками
     */
    protected function sbBorderStyleWidget(string $styleCode, string $colorCode): string
    {
        $assets = self::sbAssets();
        $icon = static function (string $style): string {
            $dash = ['solid' => '', 'dashed' => ' stroke-dasharray="4,3"', 'dotted' => ' stroke-dasharray="1,3"'][$style];
            return '<svg width="22" height="10" viewBox="0 0 22 10"><line x1="1" y1="5" x2="21" y2="5" stroke="currentColor" stroke-width="2"'.$dash.'/></svg>';
        };
        $btns = '';
        foreach (['solid' => 'solid', 'dashed' => 'dashed', 'dotted' => 'dotted'] as $val => $name) {
            $btns .= '<button type="button" data-val="'.$val.'" title="'.$name.' (повторный клик — отмена)">'.$icon($val).'</button>';
        }
        return $assets
            .'<div class="awz-sb awz-border-dep" data-kind="seg-r" data-borderdep="1" style="display:none">'
            .'<div class="awz-sb-label">Стиль рамки</div>'
            .'<div class="awz-sb-seg">'.$btns.'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($styleCode).'" value="'.htmlspecialcharsbx($this->sbStateValue($styleCode)).'">'
            .'</div>'
            .'<div class="awz-sb awz-border-dep" data-borderdep="1" style="display:none">'
            .'<div class="awz-sb-label">Цвет рамки</div>'
            .'<input type="text" class="awz-editor-input awz-sb-color" data-field="'.htmlspecialcharsbx($colorCode).'" value="'.htmlspecialcharsbx((string)$this->getParam($colorCode, '')).'" placeholder="#000">'
            .'</div>';
    }

    /**
     * Высота/ширина 100% (h-100/w-100) - независимые тогглы, по табам
     */
    protected function sbSizeWidget(string $code): string
    {
        $assets = self::sbAssets();
        return $assets.'<div class="awz-sb" data-kind="size-r">'
            .'<div class="awz-sb-label">Размер 100%</div>'
            .'<div class="awz-sb-seg">'
            .'<button type="button" data-key="h" data-val="h100" title="h-100 (повторный клик — отмена)"><b>h-100</b></button>'
            .'<button type="button" data-key="w" data-val="w100" title="w-100 (повторный клик — отмена)"><b>w-100</b></button>'
            .'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($this->sbStateValue($code)).'">'
            .'</div>';
    }

    /**
     * Токены оформления поля (радиус/рамка/gap) с каскадом по брейкпоинтам
     * $edt = false (Bootstrap 5) - одно каскадное значение без адаптивных классов
     */
    protected function sbFieldDecorTokens(string $fieldCode, bool $edt = true): array
    {
        if (!$edt) {
            $tokens = [];
            $radiusCur = '';
            $borderCur = '';
            $gapCur = '';
            foreach (self::SB_BPS as $bp) {
                $rv = (string)($this->sbStateArr($fieldCode.'_RADIUS')[$bp] ?? '');
                if ($rv !== '') $radiusCur = $rv;
                $bv = (string)($this->sbStateArr($fieldCode.'_BORDER')[$bp] ?? '');
                if ($bv !== '') $borderCur = $bv;
                $gn = (string)($this->sbStateArr($fieldCode.'_GAP')[$bp] ?? '');
                if ($gn !== '') $gapCur = $gn;
            }
            if ($radiusCur !== '' && $radiusCur !== 'rounded-0') $tokens[] = 'radius:def:'.$radiusCur;
            if ($borderCur !== '' && $borderCur !== 'border-0') $tokens[] = 'border:def:'.substr($borderCur, 7);
            if ($gapCur !== '' && $gapCur !== '0') $tokens[] = 'gap:def:'.$gapCur;
            return $tokens;
        }
        $tokens = [];
        foreach (self::SB_BPS as $bp) {
            $rv = (string)($this->sbStateArr($fieldCode.'_RADIUS')[$bp] ?? '');
            if ($rv !== '' && $rv !== 'rounded-0') $tokens[] = 'radius:'.$bp.':'.$rv;
            $bv = (string)($this->sbStateArr($fieldCode.'_BORDER')[$bp] ?? '');
            if ($bv !== '' && $bv !== 'border-0') $tokens[] = 'border:'.$bp.':'.substr($bv, 7);
            $gn = (string)($this->sbStateArr($fieldCode.'_GAP')[$bp] ?? '');
            if ($gn !== '' && $gn !== '0') $tokens[] = 'gap:'.$bp.':'.$gn;
        }
        return $tokens;
    }

    /**
     * Стиль/цвет рамки: токены (awz-edt) или inline-style (Bootstrap 5).
     * Пустой результат, если рамка не установлена.
     * @return array{0: array, 1: string} [токены, style-фрагмент]
     */
    protected function sbFieldBorderStyleParts(string $fieldCode, bool $edt = true): array
    {
        $prefix = $fieldCode !== '' ? $fieldCode.'_' : '';
        $hasBorder = false;
        $borderState = $this->sbStateArr($prefix.'BORDER');
        foreach (self::SB_BPS as $bp) {
            $v = (string)($borderState[$bp] ?? '');
            if ($v !== '' && $v !== 'border-0') $hasBorder = true;
        }
        if (!$hasBorder) return [[], ''];
        $styleState = $this->sbStateArr($prefix.'BORDER_STYLE');
        $colorState = $this->sbStateArr($prefix.'BORDER_COLOR');
        $tokens = [];
        $style = '';
        $styleCur = '';
        $colorCur = '';
        foreach (self::SB_BPS as $bp) {
            $sv = (string)($styleState[$bp] ?? '');
            if ($sv !== '') $styleCur = $sv;
            $cv = (string)($colorState[$bp] ?? '');
            if ($cv !== '') $colorCur = $cv;
            if ($edt) {
                if ($styleCur !== '' && $styleCur !== 'solid') $tokens[] = 'bstyle:'.$bp.':'.$styleCur;
                if ($colorCur !== '') $tokens[] = 'bcolor:'.$bp.':'.$colorCur;
            } else {
                if ($styleCur !== '' && $styleCur !== 'solid') $style .= 'border-style:'.$styleCur.';';
                if ($colorCur !== '') $style .= 'border-color:'.htmlspecialcharsbx($colorCur).';';
            }
        }
        return [$tokens, $style];
    }

    /**
     * Нормализация состояния выравнивания: если все непустые значения - 'left'
     * (значение по умолчанию), состояние считается не заданным.
     * Для блоков с иным дефолтом выравнивания (см. alignLeftIsDefault()) 'left' - осмысленное значение.
     */
    protected function sbCleanAlignState(string $code): array
    {
        $state = $this->sbStateArr($code);
        $meaningful = false;
        foreach (self::SB_BPS as $bp) {
            $v = (string)($state[$bp] ?? '');
            if ($v !== '' && ($v !== 'left' || !$this->alignLeftIsDefault())) $meaningful = true;
        }
        if (!$meaningful) {
            $state = array_combine(self::SB_BPS, array_fill(0, count(self::SB_BPS), ''));
        }
        return $state;
    }

    /**
     * Дефолтное выравнивание блока - по левому краю (left = «не задано»).
     * Блоки с иным дефолтом (например, баннер - по центру) переопределяют: left там - осмысленное значение.
     */
    protected function alignLeftIsDefault(): bool
    {
        return true;
    }

    /**
     * Выравнивание поля: токены каскадом по табам + inline-style для justify в Bootstrap 5
     * @return array{0: array, 1: string} [токены, style-атрибут]
     */
    protected function sbFieldAlignParts(string $fieldCode, bool $edt = true): array
    {
        $prefix = $fieldCode !== '' ? $fieldCode.'_' : '';
        $state = $this->sbCleanAlignState($prefix.'ALIGN');
        $tokens = [];
        $style = '';
        $cur = '';
        foreach (self::SB_BPS as $bp) {
            $v = (string)($state[$bp] ?? '');
            if ($v !== '') $cur = $v;
            if ($cur === '') continue;
            if (!$edt && $cur === 'justify') {
                // в BS5 нет text-justify: def - inline style, брейкпоинты - fallback на start
                if ($bp === 'def') $style = 'text-align: justify';
                else $tokens[] = 'align:'.$bp.':start';
                continue;
            }
            $mode = ['left' => 'start', 'right' => 'end'][$cur] ?? $cur;
            $tokens[] = 'align:'.$bp.':'.$mode;
        }
        return [$tokens, $style];
    }

    /** Иконки выравнивания */
    protected function sbAlignIcon(string $type): string
    {
        $widths = [
            'left' => [12, 8, 10],
            'center' => [12, 8, 10],
            'right' => [12, 8, 10],
            'justify' => [14, 14, 14],
        ];
        $x = [
            'left' => [1, 1, 1],
            'center' => [1, 3, 2],
            'right' => [3, 7, 5],
            'justify' => [1, 1, 1],
        ];
        $svg = '<svg width="16" height="14" viewBox="0 0 16 14" xmlns="http://www.w3.org/2000/svg">';
        foreach ($widths[$type] as $i => $w) {
            $svg .= '<rect x="'.$x[$type][$i].'" y="'.($i * 5 + 1).'" width="'.$w.'" height="2" rx="1" fill="currentColor"/>';
        }
        return $svg.'</svg>';
    }

    /** Класс утилиты по токену: $edt = true - собственное пространство awz-edt-*, false - Bootstrap 5 */
    protected function sbTokenClass(string $token, bool $edt = true): string
    {
        $p = explode(':', $token);
        $suffix = isset($p[1]) && $p[1] !== 'def' && $p[0] !== 'radius' && $p[0] !== 'border' && $p[0] !== 'flex' ? '-'.$p[1] : '';
        switch ($p[0]) {
            case 'align':
                return $edt ? 'awz-edt-text'.$suffix.'-'.$p[2] : 'text'.$suffix.'-'.$p[2];
            case 'pad':
            case 'mar':
                $letter = $p[0] === 'pad' ? 'p' : 'm';
                if (count($p) === 4) {
                    // по стороне: pad:{side}:{bp}:{n}
                    if ($edt) {
                        return 'awz-edt-'.$letter.$p[1].($p[2] !== 'def' ? '-'.$p[2] : '').'-'.$p[3];
                    }
                    // BS5: логические стороны (r -> e, l -> s)
                    $sideBs = ['t' => 't', 'r' => 'e', 'b' => 'b', 'l' => 's'][$p[1]] ?? '';
                    return $letter.$sideBs.($p[2] !== 'def' ? '-'.$p[2] : '').'-'.$p[3];
                }
                // все стороны: pad:{bp}:{n}
                return ($edt ? 'awz-edt-' : '').$letter.($p[1] !== 'def' ? '-'.$p[1] : '').'-'.$p[2];
            case 'radius':
                if ($edt) {
                    $short = str_replace('rounded-', '', $p[2]);
                    return 'awz-edt-rounded'.($p[1] !== 'def' ? '-'.$p[1] : '').'-'.$short;
                }
                return $p[2];
            case 'border':
                return $edt
                    ? 'awz-edt-border'.($p[1] !== 'def' ? '-'.$p[1] : '').'-'.$p[2]
                    : 'border-'.$p[2];
            case 'bstyle':
                return $edt ? 'awz-edt-bstyle'.($p[1] !== 'def' ? '-'.$p[1] : '') : '';
            case 'bcolor':
                return $edt ? 'awz-edt-bc'.($p[1] !== 'def' ? '-'.$p[1] : '') : '';
            case 'col':
                // базовый класс нужен для правил .awz-edt-col (гаттеры, gap-паддинги)
                return $edt ? 'awz-edt-col awz-edt-col'.$suffix.'-'.$p[2] : 'col'.$suffix.'-'.$p[2];
            case 'order':
                return $edt ? 'awz-edt-order'.$suffix.'-'.$p[2] : 'order'.$suffix.'-'.$p[2];
            case 'offset':
                return $edt ? 'awz-edt-offset'.$suffix.'-'.$p[2] : 'offset'.$suffix.'-'.$p[2];
            case 'gap':
                return $edt ? 'awz-edt-gap'.$suffix.'-'.$p[2] : 'g'.$suffix.'-'.$p[2];
            case 'flex':
                $base = ['d' => 'd', 'dir' => 'flex', 'wrap' => 'flex', 'jc' => 'justify-content', 'ai' => 'align-items', 'ac' => 'align-content'][$p[2]] ?? '';
                if ($base === '') return '';
                $fsuffix = ($p[1] !== 'def' ? '-'.$p[1] : '');
                return $edt ? 'awz-edt-'.$base.$fsuffix.'-'.$p[3] : $base.$fsuffix.'-'.$p[3];
            case 'fs':
                // шрифт: fs:{bp}:{size} / lh:{bp}:{n} / fw:{bp}:{class} — размер, межстрочный, жирность.
                // Всегда неконфликтные классы awz-edt-* (css модуля font.css), чтобы не зависеть от классов шаблона
                return 'awz-edt-font-'.($p[1] !== 'def' ? $p[1].'-' : '').$p[2];
            case 'lh':
                return 'awz-edt-font-'.($p[1] !== 'def' ? $p[1].'-' : '').'lh-'.$p[2];
            case 'fw':
                return 'awz-edt-f'.($p[1] !== 'def' ? '-'.$p[1] : '').'-'.$p[2];
            case 'fsstyle':
                // стиль текста: italic/oblique/normal (классы из font.css: awz-edt-fst{bp}-fs-{val})
                return 'awz-edt-fst'.($p[1] !== 'def' ? '-'.$p[1] : '').'-fs-'.$p[2];
            case 'fst':
                // регистр: uppercase/lowercase/capitalize (классы из font.css: awz-edt-ftr{bp}-fs-{val})
                return 'awz-edt-ftr'.($p[1] !== 'def' ? '-'.$p[1] : '').'-fs-'.$p[2];
        }
        return '';
    }

    /** CSS по токенам (awz-edt-*): def-правила + @media(min-width) по брейкпоинтам */
    protected function sbCss(array $tokens): string
    {
        $tokens = array_values(array_unique($tokens));
        if (!$tokens) return '';
        $buckets = ['def' => [], 'sm' => [], 'md' => [], 'lg' => [], 'xl' => []];
        $colBase = false;
        $vMap = ['start' => 'flex-start', 'end' => 'flex-end', 'between' => 'space-between', 'around' => 'space-around', 'evenly' => 'space-evenly'];
        foreach ($tokens as $token) {
            $p = explode(':', $token);
            $bp = 'def';
            $class = '';
            $rule = '';
            switch ($p[0]) {
                case 'align':
                    $bp = $p[1];
                    $class = 'awz-edt-text'.($bp !== 'def' ? '-'.$bp : '').'-'.$p[2];
                    $rule = 'text-align:'.$p[2];
                    break;
                case 'pad':
                case 'mar':
                    $letter = $p[0] === 'pad' ? 'p' : 'm';
                    $prop = $p[0] === 'pad' ? 'padding' : 'margin';
                    if (count($p) === 4) {
                        // по стороне: pad:{side}:{bp}:{n}
                        $bp = $p[2];
                        $class = 'awz-edt-'.$letter.$p[1].($bp !== 'def' ? '-'.$bp : '').'-'.$p[3];
                        $sideCss = ['t' => 'top', 'r' => 'right', 'b' => 'bottom', 'l' => 'left'][$p[1]] ?? '';
                        $rule = $prop.($sideCss !== '' ? '-'.$sideCss : '').':'.self::SB_SPACE_VAL[$p[3]];
                    } else {
                        // все стороны: pad:{bp}:{n}
                        $bp = $p[1];
                        $class = 'awz-edt-'.$letter.($bp !== 'def' ? '-'.$bp : '').'-'.$p[2];
                        $rule = $prop.':'.self::SB_SPACE_VAL[$p[2]];
                    }
                    break;
                case 'radius':
                    $bp = $p[1];
                    $class = 'awz-edt-rounded'.($bp !== 'def' ? '-'.$bp : '').'-'.str_replace('rounded-', '', $p[2]);
                    $rule = 'border-radius:'.self::SB_RADIUS_VAL[$p[2]];
                    break;
                case 'border':
                    $bp = $p[1];
                    $class = 'awz-edt-border'.($bp !== 'def' ? '-'.$bp : '').'-'.$p[2];
                    $rule = 'border-style:solid;border-width:'.$p[2].'px;border-color:var(--awz-edt-bc,var(--bs-border-color,#dee2e6))';
                    break;
                case 'bstyle':
                    $bp = $p[1];
                    $class = 'awz-edt-bstyle'.($bp !== 'def' ? '-'.$bp : '');
                    $rule = 'border-style:'.$p[2];
                    break;
                case 'bcolor':
                    $bp = $p[1];
                    $class = 'awz-edt-bc'.($bp !== 'def' ? '-'.$bp : '');
                    $rule = '--awz-edt-bc:'.$p[2];
                    break;
                case 'row':
                    $class = 'awz-edt-row';
                    $rule = 'display:flex;flex-wrap:wrap;margin-left:-8px;margin-right:-8px';
                    break;
                case 'col':
                    $bp = $p[1];
                    $class = 'awz-edt-col'.($bp !== 'def' ? '-'.$bp : '').'-'.$p[2];
                    $rule = 'width:'.round(((int)$p[2]) / 12 * 100, 4).'%';
                    $colBase = true;
                    break;
                case 'order':
                    $bp = $p[1];
                    $class = 'awz-edt-order'.($bp !== 'def' ? '-'.$bp : '').'-'.$p[2];
                    $orderVal = $p[2] === 'first' ? '-1' : ($p[2] === 'last' ? '6' : (int)$p[2]);
                    $rule = 'order:'.$orderVal;
                    break;
                case 'offset':
                    $bp = $p[1];
                    $class = 'awz-edt-offset'.($bp !== 'def' ? '-'.$bp : '').'-'.$p[2];
                    $rule = 'margin-left:'.round(((int)$p[2]) / 12 * 100, 4).'%';
                    break;
                case 'gap':
                    $bp = $p[1];
                    $class = 'awz-edt-gap'.($bp !== 'def' ? '-'.$bp : '').'-'.$p[2];
                    $buckets[$bp][] = '.'.$class.'{column-gap:'.self::SB_SPACE_VAL[$p[2]].';row-gap:'.self::SB_SPACE_VAL[$p[2]].'}'
                        .'.'.$class.' .awz-edt-col{padding-left:'.self::SB_SPACE_HALF[$p[2]].';padding-right:'.self::SB_SPACE_HALF[$p[2]].'}';
                    continue 2;
                case 'flex':
                    $bp = $p[1];
                    $prop = $p[2];
                    $val = $p[3];
                    $base = ['d' => 'd', 'dir' => 'flex', 'wrap' => 'flex', 'jc' => 'justify-content', 'ai' => 'align-items', 'ac' => 'align-content'][$prop] ?? '';
                    if ($base === '') break;
                    $class = 'awz-edt-'.$base.($bp !== 'def' ? '-'.$bp : '').'-'.$val;
                    switch ($prop) {
                        case 'd':
                            $rule = 'display:'.$val;
                            break;
                        case 'dir':
                            $rule = 'flex-direction:'.$val;
                            break;
                        case 'wrap':
                            $rule = 'flex-wrap:'.$val;
                            break;
                        case 'ac':
                            $rule = 'align-content:'.($vMap[$val] ?? $val);
                            break;
                        default:
                            $rule = ($prop === 'jc' ? 'justify-content' : 'align-items').':'.($vMap[$val] ?? $val);
                    }
                    break;
                case 'fs':
                case 'lh':
                case 'fw':
                case 'fsstyle':
                case 'fst':
                    // шрифтовые классы уже определены в font.css (media-порядок sm → md → lg → xl → xxl).
                    // В inline-<style> их не дублируем: style-блоки разных блоков на странице
                    // идут в DOM-порядке, и правило md из следующего блока перебивало бы lg предыдущего.
                    continue 2;
            }
            if ($class === '') continue;
            $buckets[$bp][] = '.'.$class.'{'.$rule.'}';
        }
        if ($colBase) {
            array_unshift($buckets['def'], '.awz-edt-col{width:100%;padding-left:8px;padding-right:8px}');
        }
        $css = implode('', $buckets['def']);
        foreach (self::SB_BP_MIN as $bp => $min) {
            if ($buckets[$bp]) {
                $css .= '@media(min-width:'.$min.'){'.implode('', $buckets[$bp]).'}';
            }
        }
        return $css !== '' ? '<style>'.$css.'</style>' : '';
    }

    /**
     * Токены отступов по сторонам и брейкпоинтам из JSON-параметра
     */
    protected function sbSpacingTokens(string $code, string $type, string $legacyCode = ''): array
    {
        $state = $this->sbStateArr($code);
        // легаси: общий отступ со всех сторон (PADDING/MARGIN) или плоский JSON {t,r,b,l,all}
        if (!is_array($state['def'] ?? null)) {
            $legacy = (string)$this->getParam($legacyCode, '');
            if ($legacy !== '' && preg_match('/^[0-5]$/', $legacy)) {
                $state['def'] = ['all' => $legacy];
            } else {
                $state['def'] = [];
            }
        }
        $tokens = [];
        $sideMap = ['t' => 't', 'r' => 'r', 'b' => 'b', 'l' => 'l'];
        foreach (self::SB_BPS as $bp) {
            $s = is_array($state[$bp] ?? null) ? $state[$bp] : [];
            $all = (string)($s['all'] ?? '');
            if (preg_match('/^[0-5]$/', $all)) {
                $tokens[] = $type.':'.$bp.':'.$all;
                continue;
            }
            foreach ($sideMap as $key => $side) {
                $n = (string)($s[$key] ?? '');
                if (preg_match('/^[0-5]$/', $n)) {
                    $tokens[] = $type.':'.$side.':'.$bp.':'.$n;
                }
            }
        }
        return $tokens;
    }

    /** Глобальный таб-переключатель устройств (активен для всех виджетов) */
    protected function sbBpTabs(): string
    {
        $labels = ['def' => 'все', 'sm' => 'sm', 'md' => 'md', 'lg' => 'lg', 'xl' => 'xl'];
        $html = '';
        foreach (self::SB_BPS as $bp) {
            $html .= '<button type="button" data-bp="'.$bp.'"'.($bp === 'def' ? ' class="active"' : '').'>'.htmlspecialcharsbx($labels[$bp]).'</button>';
        }
        return '<div class="awz-sb awz-sb-bptabs" data-kind="tabs">'
            .'<div class="awz-sb-label">Устройства:</div>'
            .'<div class="awz-sb-tabs">'.$html.'</div>'
            .$this->sbStyleSetWidget('', true)
            .'</div>';
    }

    /**
     * Панель стилей - единый компонент для полей и блока:
     * табы устройств, отступы m/p, радиус/рамка/gap/фон/выравнивание, расположение.
     * $base - база кодов параметров: у поля "TITLE" (TITLE_MAR...), у блока "" (MAR, PAD...)
     */
    protected function sbStylesPanel(string $base, string $ownerTitle, bool $includeBg = true): string
    {
        $c = static function (string $suffix) use ($base): string {
            return $base !== '' ? $base.'_'.$suffix : $suffix;
        };
        return '<div class="awz-field-styles" style="display:none">'
            .$this->sbBpTabs()
            .'<div class="awz-field-styles-panel">'
            .'<div class="awz-sb-row">'
            .$this->sbSpacingWidget($c('MAR'), 'Отступы (m)', 'm')
            .$this->sbSpacingWidget($c('PAD'), 'Отступы внутри (p)', 'p')
            .$this->sbStepperCol($c('RADIUS'), $c('BORDER'), $c('GAP'))
            .'</div>'
            .'<div class="awz-sb-row">'
            .($includeBg ? $this->sbBgWidget($c('BG')) : '')
            .$this->sbBorderStyleWidget($c('BORDER_STYLE'), $c('BORDER_COLOR'))
            .$this->sbFontWidget($c('FONT'), 'Шрифт', $c('ALIGN'), $c('COLOR'))
            .'</div>'
            .$this->sbLayoutWidget('', $ownerTitle, $c('LAY'))
            .'</div>'
            .'</div>';
    }

    /**
     * Шрифт: размер, межстрочный (с «по умолчанию» — «—» и минус ниже минимума сбрасывает
     * на дефолт сайта), жирность, стиль (italic и т.д.), декор (underline и т.д.), регистр
     * (uppercase и т.д.). Кнопки +/- по активному брейкпоинту. Классы awz-edt-* (неконфликтные).
     */
    protected function sbFontWidget(string $code, string $title, string $alignCode = '', string $colorCode = ''): string
    {
        $assets = self::sbAssets();
        $alignCode = $alignCode !== '' ? $alignCode : $code.'_ALIGN';
        $colorCode = $colorCode !== '' ? $colorCode : $code.'_COLOR';
        $sizes = [];
        foreach ([8, 10, 11, 12, 13, 14, 15, 16, 18, 20, 22, 24, 26, 28, 30, 32, 36, 38, 40, 44] as $n) {
            $sizes[] = ['v' => (string)$n, 'n' => (string)$n];
        }
        $lhs = [];
        foreach (range(100, 200, 5) as $n) {
            $lhs[] = ['v' => (string)$n, 'n' => $n.'%'];
        }
        // одна строка «Шрифт:» + параметры контролами списка «− [значение ▾] +» (иконка, без подписи);
        // выравнивание и цвет - параметры уровня блока/поля (ALIGN/COLOR)
        $ctl = function (string $field, array $items, string $icon, string $t) use ($code): string {
            return $this->sbControlHtml($field, $items, [
                'icon' => $icon,
                'iconTitle' => $t,
                'title' => $t,
                'empty' => '—',
                'assets' => false,
            ]);
        };
        $fontIcon = '<svg viewBox="0 0 16 16" width="13" height="13" fill="currentColor" aria-hidden="true"><path d="M2 3h12v2.2h-1.5V4.4H8.9v7.7h1.4V13.5H5.7v-1.4h1.5V4.4H3.5v.8H2V3z"/></svg>';
        $lhIcon = '<svg viewBox="0 0 16 16" width="13" height="13" fill="currentColor" aria-hidden="true"><path d="M6 3h9v1.4H6V3zm0 4.3h9v1.4H6V7.3zM6 11.6h9v1.4H6v-1.4zM2.2 2.2l1.6 1.6L5.4 2.2v1.5L3.8 5.3 2.2 3.7V2.2zm0 11.6 1.6-1.6 1.6 1.6v-1.5L3.8 10.7l-1.6 1.6v1.5zM3.8 5.3v5.4h-.9V5.3h.9z"/></svg>';
        // выравнивание - сегмент иконок (как раньше), остальные - контролы списка
        $alignBtns = '';
        foreach (['left' => 'По левому краю', 'center' => 'По центру', 'right' => 'По правому краю', 'justify' => 'По ширине'] as $val => $name) {
            $alignBtns .= '<button type="button" data-val="'.$val.'" title="'.$name.' (повторный клик — отмена)">'.$this->sbAlignIcon($val).'</button>';
        }
        $align = '<div class="awz-sb awz-sb-alignseg" data-kind="seg-r" title="Выравнивание">'
            .'<div class="awz-sb-seg">'.$alignBtns.'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($alignCode).'" value="'.htmlspecialcharsbx($this->sbStateValue($alignCode)).'">'
            .'</div>';
        // цвет текста - обычное поле ввода + кнопка-образец (пикер BX.ColorPicker, panels.js)
        $colorVal = $this->sbFieldColor(preg_replace('/_COLOR$/', '', $colorCode));
        $color = '<div class="awz-sb awz-sb-colorwrap">'
            .'<input type="text" class="awz-editor-input awz-sb-color" data-field="'.htmlspecialcharsbx($colorCode).'" data-raw="'.htmlspecialcharsbx($colorVal).'" value="'.htmlspecialcharsbx($colorVal).'" placeholder="#fff" title="Цвет текста">'
            .'<button type="button" class="awz-color-btn" title="Выбрать цвет" style="background:'.htmlspecialcharsbx($colorVal).'"></button>'
            .'</div>';
        $weightItems = [['v' => '', 'n' => '—'], ['v' => 'fw-light', 'n' => 'light'], ['v' => 'fw-normal', 'n' => 'normal'], ['v' => 'fw-medium', 'n' => 'medium'], ['v' => 'fw-semibold', 'n' => 'semibold'], ['v' => 'fw-bold', 'n' => 'bold']];
        $styleItems = [['v' => '', 'n' => '—'], ['v' => 'normal', 'n' => 'normal'], ['v' => 'italic', 'n' => 'italic'], ['v' => 'oblique', 'n' => 'oblique']];
        $trItems = [['v' => '', 'n' => '—'], ['v' => 'uppercase', 'n' => 'AA — заглавные'], ['v' => 'lowercase', 'n' => 'aa — строчные'], ['v' => 'capitalize', 'n' => 'Aa — каждое слово'], ['v' => 'none', 'n' => 'none — как в тексте']];
        return $assets.'<div class="awz-sb-col awz-sb-fontcol">'
            .'<div class="awz-sb-row awz-sb-fontrow" style="margin:0">'
            .'<span class="awz-sb-label awz-sb-fonttitle">'.htmlspecialcharsbx($title).':</span>'
            .$align
            .$ctl($code.'_SIZE', $sizes, $fontIcon, 'Размер шрифта')
            .$ctl($code.'_LH', $lhs, $lhIcon, 'Межстрочный интервал')
            .$color
            .$ctl($code.'_WEIGHT', $weightItems, '<span class="awz-ctl-b">B</span>', 'Жирность')
            .$ctl($code.'_STYLE', $styleItems, '<span class="awz-ctl-i">I</span>', 'Стиль')
            .$ctl($code.'_TRANSFORM', $trItems, '<span class="awz-ctl-aa">AA</span>', 'Регистр')
            .'</div>'
            .'</div>';
    }

    /**
     * Слайдер отступов: prefix m/p, $code - полный код параметра (MAR/PAD или TITLE_MAR...)
     */
    protected function sbSpacingWidget(string $code, string $title, string $prefix): string
    {
        $assets = self::sbAssets();
        $dirs = ['t' => '&uarr;', 'l' => '&larr;', 'r' => '&rarr;', 'b' => '&darr;', 'all' => 'все'];
        $items = [['v' => '', 'n' => '—'], ['v' => '0', 'n' => '0'], ['v' => '1', 'n' => '1'], ['v' => '2', 'n' => '2'], ['v' => '3', 'n' => '3'], ['v' => '4', 'n' => '4'], ['v' => '5', 'n' => '5']];
        // единый контрол «− [значение ▾] +» (control-r, model=side) на каждую сторону;
        // в боксе свой input не выводится: значение пишется в input[data-field] бокса
        // (data-ctl-for - общий input бокса, панель panels.js находит его по data-ctl-for)
        $ctl = function (string $side) use ($code, $dirs, $items, $title): string {
            return $this->sbControlHtml($code, $items, [
                'cls' => 'awz-ctl-side',
                'model' => 'side',
                'key' => $side,
                'empty' => '—',
                'icon' => '<i class="awz-st-dir">'.$dirs[$side].'</i>',
                'title' => $title.': '.($side === 'all' ? 'все стороны' : ['t' => 'сверху', 'l' => 'слева', 'r' => 'справа', 'b' => 'снизу'][$side]),
                'assets' => false,
                'ctl_for' => $code,
            ]);
        };
        return $assets.'<div class="awz-sb awz-ctl-box" data-kind="box-r">'
            .'<div class="awz-sb-label">'.htmlspecialcharsbx($title).'</div>'
            .'<div class="awz-sb-box">'
            .'<div class="awz-sb-box-top">'.$ctl('t').'</div>'
            .'<div class="awz-sb-box-mid">'.$ctl('l').'<span class="awz-sb-core">'.$prefix.'</span>'.$ctl('r').'</div>'
            .'<div class="awz-sb-box-bottom">'.$ctl('b').'</div>'
            .'<div class="awz-sb-box-all">'.$ctl('all').'</div>'
            .'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($this->sbStateValue($code)).'">'
            .'</div>';
    }

    /** Стили и скрипт суперблок-виджетов (один раз на страницу; наследуются типами блоков) */
    protected static function sbAssets(): string
    {
        static $done = false;
        if ($done) return '';
        $done = true;
        // стили и JS панелей вынесены в файлы расширения awz.editor:
        // css - constructor.css, js - panels.js;
        // теги страхуют страницы, где расширение не подключено через CJSCore
        return '<link href="/bitrix/css/awz.editor/constructor.css" type="text/css" rel="stylesheet">'
            .'<script src="/bitrix/js/awz.editor/.default/panels.js"></script>'
            .'<script src="/bitrix/js/awz.editor/.default/quick-variants.js"></script>'
            // стандартный пикер цвета (BX.ColorPicker) для кнопки-образца у цвета текста
            .'<script src="/bitrix/js/main/colorpicker/colorpicker.min.js"></script>'
            .'<link href="/bitrix/js/main/colorpicker/css/colorpicker.css" type="text/css" rel="stylesheet">';
    }

    /**
     */
    protected function renderSbControl(string $code): string
    {
        $assets = self::sbAssets();
        switch ($code) {
            case 'BP':
                // единый таб-переключатель устройств для всех виджетов блока
                return $assets.$this->sbBpTabs();
            case 'TITLE_TAG':
                // тег заголовка - настройка заголовка, видна на всех табах
                return $assets.$this->sbSegControl($code, [
                    'h1' => '<b>H1</b>',
                    'h2' => '<b>H2</b>',
                    'h3' => '<b>H3</b>',
                    'h4' => '<b>H4</b>',
                    'p' => '<b>P</b>',
                    'b' => '<b>B</b>',
                ], 'Тег заголовка');
            case 'ICON_POS':
                return $assets.$this->sbSegControl($code, [
                    'left' => 'Слева',
                    'right' => 'Справа',
                ], 'Расположение иконки');
            case 'ALIGN':
                return $assets.$this->sbSegStateControl($code, [
                    'left' => $this->sbAlignIcon('left'),
                    'center' => $this->sbAlignIcon('center'),
                    'right' => $this->sbAlignIcon('right'),
                    'justify' => $this->sbAlignIcon('justify'),
                ], 'Выравнивание');
            case 'GRID':
                return $assets.$this->sbSegStateControl($code, [
                    '' => ['Без сетки', $this->sbGridIcon('none'), 'заголовок и текст в потоке'],
                    'rows' => ['2 строки', $this->sbGridIcon('rows'), 'каскад от меньшего'],
                    'cols' => ['2 колонки', $this->sbGridIcon('cols'), 'каскад от меньшего'],
                    '4-8' => ['4 / 8', $this->sbGridIcon('4-8'), 'col-12 col-md-6 col-lg-4'],
                    '8-4' => ['8 / 4', $this->sbGridIcon('8-4'), 'col-12 col-md-6 col-lg-8'],
                    '5-7' => ['5 / 7', $this->sbGridIcon('5-7'), 'col-12 col-md-6 col-lg-5'],
                    '7-5' => ['7 / 5', $this->sbGridIcon('7-5'), 'col-12 col-md-6 col-lg-7'],
                    'custom' => ['Своя сетка', $this->sbGridIcon('custom'), 'классы через запятую'],
                ], 'Сетка (Bootstrap 5)', true, false, 'GRID_W');
            case 'GRID_W':
                return $this->sbGridWidthWidget($code);
            case 'GRID_CUSTOM':
                // строка всегда видима - поле «своя сетка» не должно прятаться зависимостями
                return '<div class="awz-sb" data-griddep="custom">'
                    .'<div class="awz-sb-label">Своя сетка — классы колонок через запятую (1-я колонка, 2-я колонка)</div>'
                    .'<input type="text" class="awz-editor-input awz-sb-class" style="width:100%" data-field="GRID_CUSTOM" value="'.htmlspecialcharsbx((string)$this->getParam('GRID_CUSTOM', '')).'" placeholder="col-12 col-md-6 col-lg-5, col-12 col-md-6 col-lg-7">'
                    .'</div>';
            case 'PAD':
                return $assets.$this->sbBoxControl($code, 'p', 'Отступы внутри (p)', 'PADDING');
            case 'MAR':
                return $assets.$this->sbBoxControl($code, 'm', 'Отступы (m)', 'MARGIN');
            case 'GAP':
                return $assets.$this->sbStepperStateControl($code, 'Gap (в сетке)', [
                    ['v' => '', 'n' => '—'],
                    ['v' => '0', 'n' => '0'],
                    ['v' => '1', 'n' => '1'],
                    ['v' => '2', 'n' => '2'],
                    ['v' => '3', 'n' => '3'],
                    ['v' => '4', 'n' => '4'],
                    ['v' => '5', 'n' => '5'],
                ]);
            case 'LAY':
                // расположение блока - единый виджет, как у полей
                return $assets.$this->sbLayoutWidget('', 'блока', 'LAY');
            case 'RADIUS':
                return $assets.$this->sbStepperStateControl($code, 'Радиус', [
                    ['v' => '', 'n' => '—'],
                    ['v' => 'rounded-0', 'n' => '0'],
                    ['v' => 'rounded-1', 'n' => '1'],
                    ['v' => 'rounded-2', 'n' => '2'],
                    ['v' => 'rounded-3', 'n' => '3'],
                    ['v' => 'rounded-4', 'n' => '4'],
                    ['v' => 'rounded-5', 'n' => '5'],
                    ['v' => 'rounded-circle', 'n' => 'круг'],
                    ['v' => 'rounded-pill', 'n' => 'капсула'],
                ]);
            case 'BORDER':
                return $assets.$this->sbStepperStateControl($code, 'Рамка', [
                    ['v' => '', 'n' => '—'],
                    ['v' => 'border-0', 'n' => '0px'],
                    ['v' => 'border-1', 'n' => '1px'],
                    ['v' => 'border-2', 'n' => '2px'],
                    ['v' => 'border-3', 'n' => '3px'],
                    ['v' => 'border-4', 'n' => '4px'],
                ]);
            case 'BG':
                return $assets.'<div class="awz-sb awz-sb-block" style="flex:1;min-width:0">'
                    .'<div class="awz-sb-label">Фон блока (awz-editor-block)</div>'
                    .'<input type="text" class="awz-editor-input awz-sb-bg" data-field="BG" value="'.htmlspecialcharsbx((string)$this->getParam('BG', '')).'" placeholder="#fff / red / url(...)" style="width:100%">'
                    .'</div>';
            case 'ORDER':
                return $assets.$this->sbSegStateControl($code, [
                    '' => 'Заголовок, текст',
                    'text' => 'Текст, заголовок',
                ], 'Порядок (в сетке)');
            case 'WRAP_BG':
                return $assets.'<div class="awz-sb awz-sb-block" style="flex:1;min-width:0">'
                    .'<div class="awz-sb-label">Фон блока (awz-editor-text)</div>'
                    .'<input type="text" class="awz-editor-input awz-sb-bg" data-field="WRAP_BG" value="'.htmlspecialcharsbx((string)$this->getParam('WRAP_BG', '')).'" placeholder="#fff / red / url(...)" style="width:100%">'
                    .'</div>';
            case 'BLOCK_CLASS':
            case 'WRAP_CLASS':
                return '<div class="awz-sb awz-sb-block" style="flex:1;min-width:0">'
                    .'<div class="awz-sb-label">'.htmlspecialcharsbx($code === 'BLOCK_CLASS' ? 'Классы блока (awz-editor-block)' : 'Классы контента (awz-editor-text)').'</div>'
                    .'<input type="text" class="awz-editor-input awz-sb-class" style="width:100%" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx((string)$this->getParam($code, '')).'">'
                    .'</div>';
        }
        return '';
    }

    /** Сегмент-кнопки: выбор одного значения (пустое значение = первый вариант) */
    protected function sbSegControl(string $code, array $options, string $title, ?string $bplock = null): string
    {
        $value = (string)$this->getParam($code, '');
        if ($value === '' && $options) {
            $first = array_key_first($options);
            $value = (string)$first;
        }
        $buttons = '';
        foreach ($options as $val => $label) {
            $buttons .= '<button type="button" data-val="'.htmlspecialcharsbx((string)$val).'">'.$label.'</button>';
        }
        return '<div class="awz-sb" data-kind="seg"'.($bplock !== null ? ' data-bplock="'.htmlspecialcharsbx($bplock).'"' : '').'>'
            .'<div class="awz-sb-label">'.htmlspecialcharsbx($title).'</div>'
            .'<div class="awz-sb-seg">'.$buttons.'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($value).'">'
            .'</div>';
    }

    /** Сегмент-кнопки/карточки: состояние по активному брейкпоинту (глобальные табы) */
    protected function sbSegStateControl(string $code, array $options, string $title, bool $cards = false, bool $layDep = false, string $icon = ''): string
    {
        $value = $this->sbStateValue($code);
        $hint = 'Клик — выбрать, повторный клик — отменить';
        $buttons = '';
        foreach ($options as $val => $data) {
            if ($cards) {
                $buttons .= '<button type="button" class="awz-sb-card" data-val="'.htmlspecialcharsbx((string)$val).'" title="'.$hint.'">'
                    .$data[1]
                    .'<span>'.htmlspecialcharsbx($data[0]).'</span>'
                    .'<small>'.htmlspecialcharsbx($data[2]).'</small>'
                    .'</button>';
            } else {
                $buttons .= '<button type="button" data-val="'.htmlspecialcharsbx((string)$val).'" title="'.$hint.'">'.$data.'</button>';
            }
        }
        $list = $cards ? '<div class="awz-sb-cards">'.$buttons.'</div>' : '<div class="awz-sb-seg">'.$buttons.'</div>';
        $kind = $cards ? 'cards-r' : 'seg-r';
        $ic = $icon !== '' ? '<span class="awz-sb-ic" data-tgl="'.htmlspecialcharsbx($icon).'">⚙</span>' : '';
        return '<div class="awz-sb" data-kind="'.$kind.'"'.($layDep ? ' data-laydep="1"' : '').'>'
            .'<div class="awz-sb-label">'.htmlspecialcharsbx($title).$ic.'</div>'
            .$list
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($value).'">'
            .'</div>';
    }

    /** Индивидуальная ширина колонок сетки по устройствам (колонок из 12) */
    protected function sbGridWidthWidget(string $code): string
    {
        $assets = self::sbAssets();
        $value = $this->sbStateValue($code);
        $rows = '';
        foreach (self::SB_BPS as $bp) {
            $opts = '<option value="">— (по карточке)</option>';
            for ($n = 1; $n <= 12; $n++) {
                $opts .= '<option value="'.$n.'">'.$n.'/12</option>';
            }
            $rows .= '<div class="awz-gridw-row"><span class="awz-gridw-name">'.htmlspecialcharsbx($bp === 'def' ? 'все' : $bp).'</span>'
                .'<select data-bp="'.htmlspecialcharsbx($bp).'">'.$opts.'</select></div>';
        }
        return $assets.'<div class="awz-sb awz-gridw" data-kind="gridw" style="display:none">'
            .'<div class="awz-sb-label">Ширина колонок по устройствам (колонок из 12)</div>'
            .'<div class="awz-gridw-rows">'.$rows.'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($value).'">'
            .'</div>';
    }

    /**
     * Бокс отступов: контролы «− [значение ▾] +» по активному брейкпоинту (глобальные табы) + «все стороны»
     */
    protected function sbBoxControl(string $code, string $prefix, string $title, string $legacyCode = ''): string
    {
        $legacy = '';
        if ((string)$this->getParam($code, '') === '') {
            // легаси: прежний общий отступ со всех сторон
            $lg = (string)$this->getParam($legacyCode, '');
            if (preg_match('/^[0-5]$/', $lg)) {
                $legacy = Json::encode(['all' => $lg]);
            }
        }
        $value = $this->sbStateValue($code, $legacy);
        $dirs = ['t' => '&uarr;', 'l' => '&larr;', 'r' => '&rarr;', 'b' => '&darr;', 'all' => 'все'];
        $items = [['v' => '', 'n' => '—'], ['v' => '0', 'n' => '0'], ['v' => '1', 'n' => '1'], ['v' => '2', 'n' => '2'], ['v' => '3', 'n' => '3'], ['v' => '4', 'n' => '4'], ['v' => '5', 'n' => '5']];
        // единый контрол «− [значение ▾] +» (control-r, model=side) на каждую сторону;
        // hidden-input один на бокс (с legacy-стейтом отступов) - его контролы не дублируют
        $ctl = function (string $side) use ($code, $dirs, $items, $title): string {
            return $this->sbControlHtml($code, $items, [
                'cls' => 'awz-ctl-side',
                'model' => 'side',
                'key' => $side,
                'empty' => '—',
                'icon' => '<i class="awz-st-dir">'.$dirs[$side].'</i>',
                'title' => $title.': '.($side === 'all' ? 'все стороны' : ['t' => 'сверху', 'l' => 'слева', 'r' => 'справа', 'b' => 'снизу'][$side]),
                'assets' => false,
                'ctl_for' => $code,
            ]);
        };
        return '<div class="awz-sb awz-ctl-box" data-kind="box-r">'
            .'<div class="awz-sb-label">'.htmlspecialcharsbx($title).'</div>'
            .'<div class="awz-sb-box">'
            .'<div class="awz-sb-box-top">'.$ctl('t').'</div>'
            .'<div class="awz-sb-box-mid">'.$ctl('l').'<span class="awz-sb-core">'.$prefix.'</span>'.$ctl('r').'</div>'
            .'<div class="awz-sb-box-bottom">'.$ctl('b').'</div>'
            .'<div class="awz-sb-box-all">'.$ctl('all').'</div>'
            .'</div>'
            .'<input type="hidden" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'" value="'.htmlspecialcharsbx($value).'">'
            .'</div>';
    }

    /** Значение контрола со списком на активном брейкпоинте (глобальные табы) */
    protected function sbStepperStateControl(string $code, string $title, array $items): string
    {
        return $this->sbControlHtml($code, $items, ['label' => $title, 'empty' => '—', 'title' => $title]);
    }

    /** Иконки схем сетки */
    protected function sbGridIcon(string $type): string
    {
        $frame = 'fill="#fff" stroke="#ccd3dc"';
        $line = 'fill="#dde3ea"';
        $svg = '<svg width="44" height="32" viewBox="0 0 44 32" xmlns="http://www.w3.org/2000/svg">';
        if ($type === 'none') {
            $svg .= '<rect x="1" y="1" width="42" height="10" rx="2" '.$line.'/>'
                .'<rect x="1" y="14" width="42" height="4" rx="2" '.$line.'/>'
                .'<rect x="1" y="20" width="34" height="4" rx="2" '.$line.'/>'
                .'<rect x="1" y="26" width="40" height="4" rx="2" '.$line.'/>';
        } elseif ($type === 'rows') {
            $svg .= '<rect x="1" y="1" width="42" height="13" rx="3" '.$frame.'/><rect x="6" y="5" width="20" height="4" rx="2" '.$line.'/>'
                .'<rect x="1" y="18" width="42" height="13" rx="3" '.$frame.'/><rect x="6" y="22" width="28" height="4" rx="2" '.$line.'/>';
        } elseif (preg_match('/^(\d{1,2})-(\d{1,2})$/', $type, $m)) {
            // сплит колонок: два блока пропорционально N-M
            $a = (int)$m[1];
            $b = (int)$m[2];
            $w1 = max(6, (int)round(($a / max(1, $a + $b)) * 40));
            $w2 = max(6, 40 - $w1 - 2);
            $x2 = 1 + $w1 + 2;
            $svg .= '<rect x="1" y="1" width="'.$w1.'" height="30" rx="3" '.$frame.'/><rect x="5" y="6" width="'.max(4, $w1 - 8).'" height="4" rx="2" '.$line.'/><rect x="5" y="13" width="'.max(4, $w1 - 8).'" height="4" rx="2" '.$line.'/><rect x="5" y="20" width="'.max(3, $w1 - 10).'" height="4" rx="2" '.$line.'/>'
                .'<rect x="'.$x2.'" y="1" width="'.$w2.'" height="30" rx="3" '.$frame.'/><rect x="'.($x2 + 4).'" y="6" width="'.max(4, $w2 - 8).'" height="4" rx="2" '.$line.'/><rect x="'.($x2 + 4).'" y="13" width="'.max(4, $w2 - 8).'" height="4" rx="2" '.$line.'/><rect x="'.($x2 + 4).'" y="20" width="'.max(3, $w2 - 10).'" height="4" rx="2" '.$line.'/>';
        } else {
            $svg .= '<rect x="1" y="1" width="20" height="30" rx="3" '.$frame.'/><rect x="5" y="6" width="12" height="4" rx="2" '.$line.'/><rect x="5" y="13" width="12" height="4" rx="2" '.$line.'/><rect x="5" y="20" width="10" height="4" rx="2" '.$line.'/>'
                .'<rect x="23" y="1" width="20" height="30" rx="3" '.$frame.'/><rect x="27" y="6" width="12" height="4" rx="2" '.$line.'/><rect x="27" y="13" width="12" height="4" rx="2" '.$line.'/><rect x="27" y="20" width="10" height="4" rx="2" '.$line.'/>';
        }
        return $svg.'</svg>';
    }

    /**
     * HTML контрола поля в форме редактирования слайдера (переопределяется в типах).
     * Вся логика контрола - в классе блока; контроллер только собирает форму.
     */
    public function getEditFieldHtml(string $code, array $field): string
    {
        $name = (string)($field['NAME'] ?? $code);
        $type = (string)($field['TYPE'] ?? '');
        $value = $this->getSettingValue($code);
        // стили поля: табы устройств + отступы (m/p) + расположение - открываются ссылкой «стили»
        // панель стилей - единый компонент для всех полей (и блока): скрыта до клика по «стили»
        $hasStyles = $this->canFieldStyles($code);
        $styles = $hasStyles ? $this->sbStylesPanel($code, $name) : '';
        $head = '<div class="awz-field-head"><label>'.htmlspecialcharsbx($name).'</label>'
            .($hasStyles ? '<span class="awz-field-styles-links"><a href="#" class="awz-field-styles-link">стили</a>'
                .'<a href="#" class="awz-field-styles-copy" title="Скопировать все значения панели стилей (JSON)">скопировать стили</a>'
                .'<a href="#" class="awz-field-styles-paste" title="Вставить значения панели стилей из JSON">вставить стили</a></span>' : '')
            .'</div>';
        $after = $this->sbFieldAfterWidget($code);
        if ($type === 'HTML') {
            return '<div class="awz-field-wrap">'
                .'<div class="awz-field awz-field-html">'.$head.$styles
                .$this->buildLightEditorHtml($code, $value)
                .$after
                .'</div>'
                // маркер для awzCollect: инстанс LHE -> params[<code>]
                .'<input type="hidden" class="awz-lhe-id" data-field="'.htmlspecialcharsbx($code).'" data-editor="'.htmlspecialcharsbx($this->getEditorId($code)).'">'
                .'</div>';
        }
        $result = '<div class="awz-field-wrap"><div class="awz-field">'.$head.$styles;
        $noQuick = !empty($field['NO_QUICK']) ? ' data-no-quick="1"' : '';
        if ($type === 'TEXTAREA') {
            $result .= '<textarea class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'"'.$noQuick.'>'.htmlspecialcharsbx($value).'</textarea>';
        } elseif ($type === 'SELECT') {
            $current = (string)$value !== '' ? (string)$value : (string)($field['DEFAULT'] ?? '');
            $result .= '<select class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'"'.$noQuick.'>';
            foreach ((array)($field['OPTIONS'] ?? []) as $optVal => $optName) {
                $sel = (string)$optVal === $current ? ' selected' : '';
                $result .= '<option value="'.htmlspecialcharsbx((string)$optVal).'"'.$sel.'>'.htmlspecialcharsbx((string)$optName).'</option>';
            }
            $result .= '</select>';
        } else {
            $result .= '<input type="text" class="awz-editor-input" data-field="'.htmlspecialcharsbx($code).'"'.$noQuick.' value="'.htmlspecialcharsbx($value).'">';
        }
        $result .= $after.'</div></div>';
        return $result;
    }

    /** id инстанса редактора для поля */
    protected function getEditorId(string $code): string
    {
        return 'awz_lhe_'.preg_replace('/[^a-z0-9]/i', '', $code).'_'.$this->getId();
    }

    /** Штатный визуальный редактор ядра: CHTMLEditor (fileman), фолбэк - CLightHTMLEditor */
    protected function buildLightEditorHtml(string $code, string $value): string
    {
        ob_start();
        // классы редакторов живут в модулях fileman/main - в ajax-контексте их надо подгрузить
        if (!class_exists('CHTMLEditor')) {
            \Bitrix\Main\Loader::includeModule('fileman');
        }
        if (class_exists('CHTMLEditor')) {
            (new \CHTMLEditor())->Show([
                'id' => $this->getEditorId($code),
                'inputName' => 'params['.$code.']',
                'content' => $value,
                'width' => '100%',
                'height' => '420px',
                'autoResize' => false,
                'autoResizeSaveSize' => false,
                'bbCode' => false,
                'bAllowPhp' => false,
                'limitPhpAccess' => true,
                'useFileDialogs' => false,
                'showTaskbars' => false,
                'showNodeNavi' => false,
                'setFocusAfterShow' => false,
                'css' => 'body{font-family:-apple-system,Segoe UI,Arial,sans-serif;font-size:14px;line-height:1.5;color:#222;margin:8px 10px}',
            ]);
        } elseif (class_exists('CLightHTMLEditor')) {
            $lhe = new \CLightHTMLEditor();
            $lhe->Show([
                'id' => $this->getEditorId($code),
                'width' => '100%',
                'height' => '420px',
                'inputName' => 'params['.$code.']',
                'content' => $value,
                'bbCode' => false,
                'bWithoutPHP' => true,
                'theme' => 'default',
                'autoResize' => false,
                'background' => '#ffffff',
                'css' => 'body{font-family:-apple-system,Segoe UI,Arial,sans-serif;font-size:14px;color:#222}',
            ]);
        } else {
            // редакторы ядра недоступны - простой textarea
            echo '<textarea name="params['.htmlspecialcharsbx($code).']" style="width:100%;min-height:420px;box-sizing:border-box;font:inherit">'.htmlspecialcharsbx($value).'</textarea>';
        }
        return (string)ob_get_clean();
    }

    /**
     * HTML-редактирование блока (контент всплывашки) - переопределяется в типах
     */
    public function renderEdit(): string
    {
        $result = '';
        foreach (static::getSettingsConfig() as $code => $field) {
            if (($field['TYPE'] ?? '') === 'HTML') continue;
            $value = (string)($this->params[$code] ?? '');
            $result .= '<div class="awz-editor-field">';
            $result .= '<label>'.htmlspecialcharsbx($field['NAME'] ?? $code).'</label>';
            switch ($field['TYPE']) {
                case 'TEXTAREA':
                    $result .= '<textarea name="PARAMS['.$code.']" class="awz-editor-input" data-field="'.$code.'">'.htmlspecialcharsbx($value).'</textarea>';
                    break;
                case 'SELECT':
                    $current = $value !== '' ? $value : (string)($field['DEFAULT'] ?? '');
                    $result .= '<select name="PARAMS['.$code.']" class="awz-editor-input" data-field="'.$code.'">';
                    foreach ((array)($field['OPTIONS'] ?? []) as $optVal => $optName) {
                        $result .= '<option value="'.htmlspecialcharsbx((string)$optVal).'"'.((string)$optVal === $current ? ' selected' : '').'>'.htmlspecialcharsbx((string)$optName).'</option>';
                    }
                    $result .= '</select>';
                    break;
                default:
                    $result .= '<input type="text" name="PARAMS['.$code.']" class="awz-editor-input" data-field="'.$code.'" value="'.htmlspecialcharsbx($value).'">';
            }
            $result .= '</div>';
        }
        return $result;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getParams(): array
    {
        return $this->params;
    }

    public function getParam(string $code, $default = null)
    {
        return $this->params[$code] ?? $default;
    }

    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    /**
     * Права доступа к блоку по ролям (JSON из свойства ACCESS)
     * формат: {"<roleKey>":{"view":"Y","edit":"Y"}}
     */
    public function getAccess(): array
    {
        return $this->access;
    }

    public function setAccess(array $access): void
    {
        $this->access = $access;
    }

    /**
     * Проверка права текущего пользователя на блок через правила lib/access/custom/
     */
    public function canEdit(int $userId = 0): bool
    {
        return AccessController::can($userId, ActionDictionary::ACTION_ITEM_EDIT, $this->id);
    }

    public function canView(int $userId = 0): bool
    {
        return AccessController::can($userId, ActionDictionary::ACTION_ITEM_VIEW, $this->id);
    }

    /** Право текущего пользователя на удаление блока (Custom\Rules\ItemDelete) */
    public function canDelete(int $userId = 0): bool
    {
        return AccessController::can($userId, ActionDictionary::ACTION_ITEM_DELETE, $this->id);
    }

    /** Право текущего пользователя на откат версий блока (Custom\Rules\ItemRollback) */
    public function canRollback(int $userId = 0): bool
    {
        return AccessController::can($userId, ActionDictionary::ACTION_ITEM_ROLLBACK, $this->id);
    }

    /**
     * Кто может редактировать блок (для иконки прав): ключи ролей с view/edit/delete/rollback.
     * @return array [roleKey => ['view' => Y/N, 'edit' => Y/N, 'delete' => Y/N, 'rollback' => Y/N]]
     */
    public function getAccessMatrix(): array
    {
        $access = $this->getAccess();
        $matrix = [];
        $res = Access\Tables\RoleTable::query()
            ->addSelect('ID')
            ->addSelect('NAME')
            ->setOrder(['NAME' => 'ASC'])
            ->exec();
        foreach ($res as $row) {
            $roleKey = (string)$row['NAME'];
            $matrix[$roleKey] = $this->accessRow($access, $roleKey);
        }
        // роли из ACCESS, которых больше нет в таблице - сохранить нельзя, показываем серым
        foreach (array_keys($access) as $roleKey) {
            if (!is_string($roleKey) || isset($matrix[$roleKey])) continue;
            $matrix[$roleKey] = array_merge($this->accessRow($access, $roleKey), ['obsolete' => 'Y']);
        }
        return $matrix;
    }

    private function accessRow(array $access, string $roleKey): array
    {
        return [
            'view' => (string)($access[$roleKey]['view'] ?? ''),
            'edit' => (string)($access[$roleKey]['edit'] ?? ''),
            'delete' => (string)($access[$roleKey]['delete'] ?? ''),
            'rollback' => (string)($access[$roleKey]['rollback'] ?? ''),
        ];
    }

    /** Последняя ошибка сохранения (для отдачи в api) */
    public static string $lastError = '';

    /**
     * Сохранение блока (параметров и прав) - только через контроллер модуля
     */
    public function save(): bool
    {
        self::$lastError = '';
        if (!$this->id) {
            self::$lastError = 'empty id';
            return false;
        }
        $el = new \CIBlockElement();
        $params = $this->params;
        // нормализация выравнивания: сплошные 'left' (по умолчанию) не сохраняем
        foreach ($params as $k => $v) {
            if ($k === 'ALIGN' || (is_string($k) && substr($k, -7) === '_ALIGN')) {
                $params[$k] = Json::encode($this->sbCleanAlignState((string)$k));
            }
        }
        // нормализация каскадных параметров: дубли значений по брейкпоинтам схлопываются
        foreach ($params as $k => $v) {
            if ($k === 'ALIGN' || (is_string($k) && substr($k, -7) === '_ALIGN')) continue;
            if (is_string($k) && $this->isCascadeParam($k)) {
                $params[$k] = $this->sbNormalizeCascadeParam($k);
            }
        }
        $fields = [
            'NAME' => $this->name,
            'PROPERTY_VALUES' => [
                'PARAMS' => Json::encode($params),
                'ACCESS' => Json::encode($this->access),
            ],
        ];
        // контент визуального редактора хранится в детальном тексте элемента;
        // в PARAMS JSON не дублируем. Пустая строка (очистка описания) тоже
        // записывается в DETAIL_TEXT
        if (array_key_exists('CONTENT', $params)) {
            $fields['DETAIL_TEXT'] = (string)$params['CONTENT'];
            $fields['DETAIL_TEXT_TYPE'] = 'html';
            unset($params['CONTENT']);
            $fields['PROPERTY_VALUES']['PARAMS'] = Json::encode($params);
        }
        // TYPE и PARENT передаем всегда - Update с частичным PROPERTY_VALUES затирает остальные свойства
        $fields['PROPERTY_VALUES']['TYPE'] = static::class;
        $fields['PROPERTY_VALUES']['PARENT'] = $this->parentId;
        // версионность: снимок прежнего состояния (до записи новых значений)
        Versions::snapshot($this->id, '', 'сохранение блока');
        $ok = (bool)$el->Update($this->id, $fields, false, false, true);
        if (!$ok) {
            self::$lastError = (string)$el->LAST_ERROR;
        } else {
            self::clearCache($this->id);
        }
        return $ok;
    }

    /** Статический кеш загруженных строк элементов (id => row) */
    protected static array $loadCache = [];

    /**
     * Строка элемента ИБ (все поля + PROPERTIES) без привязки к классу типа.
     * Для служебных целей: определение TYPE, диагностика.
     */
    public static function loadRow(int $id): ?array
    {
        // ID элемента уникален для всех ИБ: страница-контейнер может быть
        // элементом целевого (не системного) инфоблока (editor.page ELEMENT_ID)
        $res = \CIBlockElement::GetList(
            [],
            ['ID' => $id, 'CHECK_PERMISSIONS' => 'N']
        );
        $ob = $res->GetNextElement();
        if (!$ob) return null;
        $row = $ob->GetFields();
        $row['PROPERTIES'] = $ob->GetProperties();
        return $row;
    }

    /**
     * Загрузка блока-элемента ИБ по id (все поля и все значения свойств), со статическим кешем
     */
    public static function load(int $id): ?static
    {
        if (isset(self::$loadCache[$id])) {
            $row = self::$loadCache[$id];
        } else {
            $res = \CIBlockElement::GetList(
                [],
                ['ID' => $id, 'IBLOCK_ID' => Iblock::getIblockId(), 'CHECK_PERMISSIONS' => 'N']
            );
            $ob = $res->GetNextElement();
            if (!$ob) return null;
            $row = $ob->GetFields();
            $row['PROPERTIES'] = $ob->GetProperties();
            self::$loadCache[$id] = $row;
        }
        return self::buildByRow($row);
    }

    /**
     * Сброс статического кеша загрузки (после сохранения/удаления)
     */
    public static function clearCache(int $id = 0): void
    {
        if ($id) {
            unset(self::$loadCache[$id]);
        } else {
            self::$loadCache = [];
        }
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * id родительской страницы (элемента-конструктора), к которой привязан блок
     */
    public function getParentId(): int
    {
        return $this->parentId;
    }

    /**
     * Все поля и значения свойств элемента из последней загрузки
     */
    public function getRaw(): array
    {
        return $this->raw;
    }

    /**
     * Сколько страниц-конструкторов используют блок:
     * страница из PARENT блока + страницы, в JSON-список которых входит id блока
     */
    public function getUsageCount(): int
    {
        if (!$this->id) return 0;
        $pages = [];
        if ($this->parentId > 0) $pages[$this->parentId] = true;
        $res = \CIBlockElement::GetList(
            [],
            ['IBLOCK_ID' => Iblock::getIblockId(), 'PROPERTY_TYPE' => 'page'],
            false,
            false,
            ['ID', 'NAME', 'PROPERTY_PARAMS']
        );
        while ($row = $res->GetNext(true, false)) {
            $raw = (string)($row['PROPERTY_PARAMS_VALUE'] ?? '');
            if ($raw === '') continue;
            try {
                $ids = Json::decode($raw);
            } catch (\Throwable $e) {
                $ids = null;
            }
            if (!is_array($ids)) {
                // легаси-формат: id через запятую
                $ids = explode(',', $raw);
            }
            if (is_array($ids) && in_array($this->id, array_map('intval', $ids), true)) {
                $pages[(int)$row['ID']] = true;
            }
        }
        return count($pages);
    }

    /**
     * Контент блока (детальный текст элемента ИБ)
     */
    public function setContent(string $html): bool
    {
        self::$lastError = '';
        if (!$this->id) {
            self::$lastError = 'empty id';
            return false;
        }
        $el = new \CIBlockElement();
        Versions::snapshot($this->id, '', 'изменение контента');
        $ok = (bool)$el->Update($this->id, ['DETAIL_TEXT' => $html, 'DETAIL_TEXT_TYPE' => 'html'], false, false, true);
        if (!$ok) {
            self::$lastError = (string)$el->LAST_ERROR;
        } else {
            self::clearCache($this->id);
            if ($this->raw) {
                $this->raw['DETAIL_TEXT'] = $html;
                $this->raw['DETAIL_TEXT_TYPE'] = 'html';
            }
        }
        return $ok;
    }

    /**
     * Привязка блока к странице-контейнеру (свойство PARENT); 0 - отвязать
     */
    public function setParent(int $parentId): bool
    {
        self::$lastError = '';
        if (!$this->id) {
            self::$lastError = 'empty id';
            return false;
        }
        // версионность: снимок прежнего состояния (до смены привязки)
        Versions::snapshot($this->id, '', 'изменение привязки к странице');
        $ok = (bool)\CIBlockElement::SetPropertyValuesEx($this->id, Iblock::getIblockId(), ['PARENT' => $parentId > 0 ? $parentId : false]);
        if ($ok) {
            self::clearCache($this->id);
            $this->parentId = $parentId;
            if ($this->raw) {
                $this->raw['PROPERTIES']['PARENT']['VALUE'] = $parentId;
            }
        } else {
            self::$lastError = 'Parent update error';
        }
        return $ok;
    }

    /**
     * Перенос блока в раздел инфоблока (0 - без раздела)
     */
    public function setSection(int $sectionId): bool
    {
        self::$lastError = '';
        if (!$this->id) {
            self::$lastError = 'empty id';
            return false;
        }
        $el = new \CIBlockElement();
        $ok = (bool)$el->Update($this->id, ['IBLOCK_SECTION_ID' => $sectionId > 0 ? $sectionId : false], false, false, true);
        if (!$ok) {
            self::$lastError = (string)$el->LAST_ERROR;
        } else {
            self::clearCache($this->id);
            if ($this->raw) {
                $this->raw['IBLOCK_SECTION_ID'] = $sectionId;
            }
        }
        return $ok;
    }

    /**
     * Создание нового блока (элемента ИБ) в указанной группе,
     * опционально с привязкой к родительской странице (свойство PARENT)
     */
    public static function create(int $sectionId, string $name = '', int $parentId = 0): ?static
    {
        $type = static::getTypeCode();
        if (!$name) {
            $name = static::getTitle();
        }
        // права нового блока: просмотр явно включен для всех ролей
        // (глобальные права роли при этом остаются заблокированными для правки),
        // остальные права не заданы - действуют глобальные настройки роли
        $access = [];
        try {
            $rolesRes = Access\Tables\RoleTable::query()->addSelect('NAME')->exec();
            foreach ($rolesRes as $role) {
                $access[(string)$role['NAME']] = ['view' => 'Y', 'edit' => '', 'delete' => '', 'rollback' => ''];
            }
        } catch (\Throwable $e) {
            $access = [];
        }
        $fields = [
            'IBLOCK_ID' => Iblock::getIblockId(),
            'IBLOCK_SECTION_ID' => $sectionId,
            'NAME' => $name,
            'ACTIVE' => 'Y',
            'SORT' => 500,
            'PROPERTY_VALUES' => [
                // в TYPE хранится полное имя класса с неймспейсом
                'TYPE' => static::class,
                'PARAMS' => Json::encode([]),
                'ACCESS' => Json::encode($access),
            ],
        ];
        if ($parentId > 0) {
            $fields['PROPERTY_VALUES']['PARENT'] = $parentId;
        }
        $el = new \CIBlockElement();
        $id = (int)$el->Add($fields);
        if (!$id) return null;
        if ($parentId > 0) {
            // привязка к странице - явной записью свойства, минуя Update-слияние
            \CIBlockElement::SetPropertyValuesEx($id, Iblock::getIblockId(), ['PARENT' => $parentId]);
        }
        $item = self::load($id);
        if ($item) {
            // предустановленный контент типа (параметры/картинки/текст)
            $item->applyPreset();
        }
        return $item ?: self::load($id);
    }

    /**
     * Пресет нового блока (предустановленный контент типа). Переопределяется в типах.
     * Формат:
     * - params  => [CODE => value] - параметры по умолчанию; строка 'preset://file.ext'
     *   заменяется на копию файла ассета типа в индивидуальной папке блока (/upload);
     * - content => string - детальный текст (DETAIL_TEXT);
     * - detail_picture => 'file' - фоновое изображение (DETAIL_PICTURE) из ассетов типа;
     * - props   => [PROP_CODE => ['file1','file2']] - файловые свойства (MORE_PHOTOS и т.п.).
     * Ассеты типа лежат в lib/items/<группа>/assets/<тип>/ модуля.
     */
    public static function getPreset(): array
    {
        return [];
    }

    /** Папка ассетов типа в модуле (заготовки картинок и т.п.) */
    public static function presetAssetsDir(): string
    {
        return str_replace('\\', '/', __DIR__).'/items/'.static::getGroupCode().'/assets/'.static::getTypeCode();
    }

    /** Индивидуальная папка файлов блока в /upload (у каждого блока своя) */
    public static function itemFilesDir(int $id): string
    {
        return \Bitrix\Main\Application::getDocumentRoot().'/upload/awz.editor/items/'.$id;
    }

    /** Подмена маркеров 'preset://<file>' на копию ассета в папке блока (URL из /upload) */
    protected function resolvePresetValue($value): string
    {
        if (!is_string($value)) return $value;
        return (string)preg_replace_callback('~preset://([\w\-\.]+)~i', function ($m) {
            $file = basename($m[1]);
            $src = static::presetAssetsDir().'/'.$file;
            if (!file_exists($src)) return '';
            $dir = self::itemFilesDir($this->id);
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            $dst = $dir.'/'.$file;
            if (!file_exists($dst)) @copy($src, $dst);
            return str_replace('\\', '/', str_replace($_SERVER['DOCUMENT_ROOT'], '', $dst));
        }, $value);
    }

    /**
     * Применение пресета к только что созданному блоку: параметры по умолчанию
     * (с копированием картинок-заготовок в папку блока), фон (DETAIL_PICTURE),
     * файловые свойства и контент.
     */
    public function applyPreset(): void
    {
        $preset = static::getPreset();
        if (!is_array($preset) || $preset === []) return;

        // параметры по умолчанию
        $params = is_array($preset['params'] ?? null) ? $preset['params'] : [];
        if ($params !== []) {
            $resolved = [];
            foreach ($params as $code => $value) {
                if (is_string($value)) $value = $this->resolvePresetValue($value);
                if (is_string($value) && $value === '') continue;
                $resolved[(string)$code] = $value;
            }
            if ($resolved !== []) {
                $merged = $this->getParams();
                foreach ($resolved as $code => $value) $merged[$code] = $value;
                $this->setParams($merged);
                $this->save();
            }
        }

        // фоновое изображение (DETAIL_PICTURE) из ассетов типа
        $bg = (string)($preset['detail_picture'] ?? '');
        if ($bg !== '') {
            $src = static::presetAssetsDir().'/'.basename($bg);
            if (file_exists($src)) {
                $file = \CFile::MakeFileArray($src);
                if ($file) {
                    $file['MODULE_ID'] = 'awz.editor';
                    $el = new \CIBlockElement();
                    if ($el->Update($this->id, ['DETAIL_PICTURE' => $file], false, false, true)) {
                        if ($this->raw) $this->raw['DETAIL_PICTURE'] = 1;
                    }
                }
            }
        }

        // файловые свойства пресета (например MORE_PHOTOS у «Преимуществ»):
        // формат записи множественного F-свойства - ключи n0/n1 (см. Advantages::saveFiles)
        $props = is_array($preset['props'] ?? null) ? $preset['props'] : [];
        if ($props !== []) {
            $iblockId = Iblock::getIblockId();
            foreach ($props as $code => $files) {
                if (!is_array($files)) $files = [$files];
                $values = [];
                $i = 0;
                foreach ($files as $f) {
                    $src = static::presetAssetsDir().'/'.basename((string)$f);
                    if (!file_exists($src)) continue;
                    $file = \CFile::MakeFileArray($src);
                    if (!$file) continue;
                    $file['MODULE_ID'] = 'awz.editor';
                    $values['n'.($i++)] = ['VALUE' => $file];
                }
                if ($values !== []) {
                    \CIBlockElement::SetPropertyValuesEx($this->id, $iblockId, [$code => $values]);
                }
            }
            // файловые свойства влияют на чтение параметров (ITEMS у «Преимуществ») - перечитка
            self::clearCache($this->id);
            $fresh = self::load($this->id);
            if ($fresh) {
                $this->raw = $fresh->raw;
                $this->params = $fresh->params;
            }
        }

        // контент по умолчанию (детальный текст)
        $content = (string)($preset['content'] ?? '');
        if ($content !== '') $this->setContent($content);
    }

    /**
     * Сохранение загруженных файлов блока (переопределяется в типах с файловыми полями).
     * Вызывается из itemSaveAction после сохранения параметров.
     * @param array $files $_FILES['file'] (нативные загрузки, если не использован FileInput)
     * @param array $post $_POST['file'] - значения стандартного загрузчика FileInput
     * @param array $params параметры формы
     */
    public function saveFiles(array $files, array $post, array $params): void {}

    /**
     * Объект блока из снимка версии (параметры/контент/права/привязка) БЕЗ проверки прав:
     * для предпросмотра отката и рендера версии (страница, блоки которой не проходят
     * canView/canEdit или уже удалены). Исходный элемент, если существует, нужен только
     * для файловых полей (фон, иконки); все данные блока берутся из снимка.
     * @param array $data снимок VER_DATA ({type, params, content, access, parent, name})
     * @param int $itemId исходный id блока (для data-атрибутов и файловых полей; 0 - удалён)
     * @param string $class FQN класса блока
     */
    public static function buildFromData(array $data, int $itemId, string $class): ?static
    {
        if ($class === '' || !class_exists($class) || !is_subclass_of($class, self::class)) {
            return null;
        }
        $item = null;
        if ($itemId > 0) {
            // исходный элемент - только как носитель файлов (DETAIL_PICTURE/свойства);
            // load() не проверяет права (CHECK_PERMISSIONS=N)
            try {
                $item = $class::load($itemId);
            } catch (\Throwable $e) {
                $item = null;
            }
        }
        $params = [];
        $paramsRaw = (string)($data['params'] ?? '');
        if ($paramsRaw !== '') {
            try {
                $decoded = Json::decode($paramsRaw);
                if (is_array($decoded)) $params = $decoded;
            } catch (\Throwable $e) {}
        }
        $access = [];
        $accessRaw = (string)($data['access'] ?? '');
        if ($accessRaw !== '') {
            try {
                $decoded = Json::decode($accessRaw);
                if (is_array($decoded)) $access = $decoded;
            } catch (\Throwable $e) {}
        }
        $content = (string)($data['content'] ?? '');
        if (!$item) {
            try {
                $item = new $class($itemId, (string)($data['name'] ?? ''), $params, $access);
            } catch (\Throwable $e) {
                return null;
            }
            $item->parentId = (int)($data['parent'] ?? 0);
            // без строки элемента: getRaw() отдаёт контент снимка (для getViewHtml),
            // файловые поля пустые (вывод без картинок удалённого блока)
            $item->raw = ['DETAIL_TEXT' => $content, 'DETAIL_TEXT_TYPE' => 'html'];
            return $item;
        }
        $item->setName((string)($data['name'] ?? ''));
        $item->setParams($params);
        $item->setAccess($access);
        $item->parentId = (int)($data['parent'] ?? 0);
        // контент (DETAIL_TEXT) - из снимка, без перезаписи в БД; файлы/прочие поля остаются элемента
        $item->raw['DETAIL_TEXT'] = $content;
        $item->raw['DETAIL_TEXT_TYPE'] = 'html';
        return $item;
    }

    public static function buildByRow(array $row): ?static
    {
        $props = is_array($row['PROPERTIES'] ?? null) ? $row['PROPERTIES'] : [];
        $stored = (string)($props['TYPE']['VALUE'] ?? '');
        // TYPE хранит FQN класса; регистр/старые значения нормализуются через реестр
        $className = $stored !== '' && class_exists($stored)
            ? $stored
            : (Items\Registry::resolveClass($stored) ?? '');
        if ($className === '' || !class_exists($className)) {
            return null;
        }
        $params = [];
        $access = [];
        try {
            $paramsRaw = $props['PARAMS']['~VALUE'] ?? ($props['PARAMS']['VALUE'] ?? '');
            if (!empty($paramsRaw)) $params = Json::decode((string)$paramsRaw);
        } catch (\Throwable $e) {}
        try {
            $accessRaw = $props['ACCESS']['~VALUE'] ?? ($props['ACCESS']['VALUE'] ?? '');
            if (!empty($accessRaw)) $access = Json::decode((string)$accessRaw);
        } catch (\Throwable $e) {}
        /** @var static $item */
        $item = new $className((int)$row['ID'], (string)$row['NAME'], $params, $access);
        $item->parentId = (int)($props['PARENT']['~VALUE'] ?? ($props['PARENT']['VALUE'] ?? 0));
        $item->raw = $row;
        return $item;
    }

    /**
     * Копирование файловых полей блока (фон, превью, файловые свойства) с исходного
     * элемента на копию - при копировании блока из палитры (itemAdd copy=1).
     * Параметры блока копируются как есть, а файлы (DETAIL_PICTURE, PREVIEW_PICTURE,
     * файловые свойства со значениями-id) у нового элемента нужно продублировать,
     * иначе копия теряет картинки.
     */
    public function copyFilesFrom(int $sourceId): void
    {
        if (!$this->id || $sourceId <= 0) return;
        $source = self::loadRow($sourceId);
        if (!$source) return;
        $props = is_array($source['PROPERTIES'] ?? null) ? $source['PROPERTIES'] : [];
        $propsValues = [];
        // карта старый id файла => новый id файла (для параметров со ссылками на файлы, напр. ITEMS)
        $idMap = [];
        foreach ($props as $code => $prop) {
            if (!is_array($prop)) continue;
            $type = (string)($prop['PROPERTY_TYPE'] ?? '');
            if ($type !== 'F') continue;
            // и только файловые значения-числа (id файла)
            $raw = $prop['~VALUE'] ?? ($prop['VALUE'] ?? null);
            $vals = is_array($raw) ? $raw : [$raw];
            $ids = [];
            foreach ($vals as $v) {
                if (is_numeric($v) && (int)$v > 0) $ids[] = (int)$v;
            }
            if ($ids === []) continue;
            // поле служебное/версионное (VER_ID и т.п. - строковые) отсекается типом F
            $newIds = [];
            foreach ($ids as $fid) {
                $newId = self::copyFile($fid);
                if ($newId > 0) {
                    $newIds[] = $newId;
                    $idMap[$fid] = $newId;
                }
            }
            if ($newIds === []) continue;
            // ВАЖНО: значение F-свойства ядро само копирует по маске (F~n / VALUE+DESCRIPTION),
            // если передать id - SetPropertyValuesEx считает его массивом и пишет 0.
            // Поэтому пишем id напрямую через Update PROPERTY_VALUES по маске "F~<n>".
            $propsValues[$code] = $newIds;
        }
        // поля элемента: DETAIL_PICTURE / PREVIEW_PICTURE
        $fields = [];
        foreach (['DETAIL_PICTURE', 'PREVIEW_PICTURE'] as $field) {
            $fid = (int)($source[$field] ?? 0);
            if ($fid <= 0) continue;
            $newId = self::copyFile($fid);
            if ($newId > 0) {
                $fields[$field] = \CFile::MakeFileArray($newId);
                $idMap[$fid] = $newId;
            }
        }
        if ($fields !== []) {
            $el = new \CIBlockElement();
            $el->Update($this->id, $fields, false, false, true);
        }
        if ($propsValues !== []) {
            $iblockId = Iblock::getIblockId();
            // Update(PROPERTY_VALUES) ядра прогоняет SetPropertyValues по ВСЕМ свойствам ИБ:
            // свойства, которых нет в PROPERTY_VALUES, ядро считает «не переданными» и УДАЛЯЕТ.
            // Поэтому берём текущие значения всех не-F свойств копии и добавляем их в тот же Update.
            $setProps = [];
            $cur = self::loadRow($this->id);
            foreach (($cur['PROPERTIES'] ?? []) as $code => $p) {
                if (!is_array($p)) continue;
                if ((string)($p['PROPERTY_TYPE'] ?? '') === 'F') continue;
                $v = $p['~VALUE'] ?? ($p['VALUE'] ?? null);
                if ($v === null || $v === '') continue;
                $setProps[$code] = $v;
            }
            foreach ($propsValues as $code => $newIds) {
                $multi = false;
                foreach ($props as $pc => $pp) {
                    if ($pc === $code && ($pp['MULTIPLE'] ?? 'N') === 'Y') { $multi = true; break; }
                }
                $arr = [];
                foreach ($newIds as $i => $fid) {
                    // "F~<n>" - маска для F-свойств: Update/SetPropertyValues сохранит id файла как есть
                    $arr[($multi ? 'F~n'.$i : 'F~0')] = $fid;
                }
                $setProps[$code] = $arr;
            }
            $el = new \CIBlockElement();
            $el->Update($this->id, ['PROPERTY_VALUES' => $setProps], false, false, true);
        }
        // параметры блока ключуются id файлов (напр. ITEMS => [<fileId> => [...]] и ITEMS_ORDER)
        // - переносим на новые id, иначе заголовки/описания пунктов теряют привязку к копиям фото
        if ($idMap !== []) {
            $this->remapParamsFileIds($idMap);
        }
        self::clearCache($this->id);
    }

    /**
     * Замена id файлов в параметрах блока по карте старый=>новый:
     * ITEMS (объект по id файла), ITEMS_ORDER (строка id через запятую),
     * а также ячейки-массивы, целиком состоящие из id файлов (напр. список фото).
     * @param array<int,int> $idMap
     */
    protected function remapParamsFileIds(array $idMap): void
    {
        if ($idMap === []) return;
        $params = $this->getParams();
        if ($params === []) return;
        $changed = false;
        foreach ($params as $code => $value) {
            if (!is_string($code)) continue;
            // ITEMS - JSON-строка/массив, ключи = id файлов
            if ($code === 'ITEMS' && ($value !== '' && $value !== null)) {
                $data = $value;
                if (is_string($value)) {
                    try { $data = Json::decode($value); } catch (\Throwable $e) { $data = null; }
                    if (!is_array($data)) continue;
                }
                if (is_array($data)) {
                    $new = [];
                    foreach ($data as $k => $v) {
                        $nk = (is_numeric($k) && isset($idMap[(int)$k])) ? $idMap[(int)$k] : $k;
                        $new[$nk] = $v;
                    }
                    if ($new !== $data) {
                        $params[$code] = is_string($value) ? Json::encode($new) : $new;
                        $changed = true;
                    }
                }
                continue;
            }
            if ($code === 'ITEMS_ORDER' && is_string($value) && $value !== '') {
                $parts = [];
                foreach (explode(',', $value) as $fid) {
                    $fid = (int)trim($fid);
                    if ($fid <= 0) continue;
                    $parts[] = (string)($idMap[$fid] ?? $fid);
                }
                $newVal = implode(',', $parts);
                if ($newVal !== $value) {
                    $params[$code] = $newVal;
                    $changed = true;
                }
                continue;
            }
            if (is_array($value) && $value !== [] && array_keys($value) === range(0, count($value) - 1)) {
                // список скалярных id файлов
                $allInt = true;
                $newList = [];
                foreach ($value as $v) {
                    if (!(is_int($v) || (is_string($v) && ctype_digit($v))) || (int)$v <= 0) { $allInt = false; break; }
                    $fid = (int)$v;
                    $newList[] = $idMap[$fid] ?? $fid;
                }
                if ($allInt && $newList !== $value) {
                    $params[$code] = $newList;
                    $changed = true;
                }
            }
        }
        if ($changed) {
            $this->setParams($params);
            $this->save();
        }
    }

    /** Копия файла в /upload (новый id файла; 0 при ошибке) */
    protected static function copyFile(int $fileId): int
    {
        if ($fileId <= 0) return 0;
        $info = \CFile::GetFileArray($fileId);
        if (!is_array($info) || empty($info['FILE_NAME'])) return 0;
        $path = (string)($info['SRC'] ?? '');
        if ($path === '') return 0;
        $abs = $_SERVER['DOCUMENT_ROOT'].$path;
        if (!is_file($abs)) return 0;
        $fileArr = \CFile::MakeFileArray($abs);
        if (!$fileArr) return 0;
        $fileArr['name'] = (string)($info['ORIGINAL_NAME'] ?? $info['FILE_NAME']);
        $fileArr['MODULE_ID'] = 'awz.editor';
        $newId = \CFile::SaveFile($fileArr, 'awz.editor');
        return (int)$newId;
    }
}
