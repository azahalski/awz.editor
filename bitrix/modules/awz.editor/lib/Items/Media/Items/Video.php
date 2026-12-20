<?php
namespace Awz\Editor\Items\Media\Items;

use Awz\Editor\ItemBase;
use Awz\Editor\Logger;

class Video extends ItemBase
{
    public static function getTitle(): string
    {
        return 'Видео';
    }

    public static function getDescription(): string
    {
        return 'Видео в блоке: превью из PREVIEW_PICTURE, видео из свойства VIDEO (файл), ссылки или произвольного HTML';
    }

    /**
     * HTML-разметка блока: куда применяется каждый параметр
     */
    public static function getMarkupDoc(): string
    {
        return <<<'HTML'
<!-- обертка блока: PAD/MAR/RADIUS/BORDER/LAY/ALIGN/FONT блока, WRAP_BG, WRAP_CLASS -->
<div class="awz-editor-text {WRAP_CLASS} {токены блока}" style="background:{WRAP_BG};border:...">
  <!-- видео: пропорции 16x9 -->
  <div class="awz-editor-video awz-edt-ratio awz-edt-ratio-16x9 awz-edt-overflow-hidden awz-edt-position-relative" data-video-src="..." data-video-type="file|embed">
    <img src="{POSTER}" class="awz-edt-position-absolute awz-edt-top-0 awz-edt-start-0 awz-edt-w-100 awz-edt-h-100" style="object-fit:cover">
    <button class="awz-edt-btn awz-edt-btn-primary awz-edt-btn-lg awz-edt-rounded-circle awz-edt-position-absolute ..." style="background:{PLAY_COLOR}">Play</button>
  </div>
  <div class="modal fade awz-editor-video-modal">...</div>
</div>
HTML;
    }
    /**
     * SVG-схема блока для палитры конструктора
     */
    public static function getSvg(): string
    {
        return '<svg viewBox="0 0 120 70" xmlns="http://www.w3.org/2000/svg"><rect x="1" y="1" width="118" height="68" rx="6" fill="#fff" stroke="#ccd3dc"/><rect x="10" y="10" width="100" height="50" rx="4" fill="#eef2f6" stroke="#dde3ea"/><circle cx="60" cy="35" r="13" fill="#2f6db5"/><path d="M56 28 L70 35 L56 42 Z" fill="#fff"/></svg>';
    }

    public static function getSettingsConfig(): array
    {
        return [
            'POSTER' => ['NAME' => 'Превью (картинка блока, PREVIEW_PICTURE)', 'TYPE' => 'FILE'],
            'VIDEO' => ['NAME' => 'Видеофайл (свойство VIDEO)', 'TYPE' => 'FILE'],
            'VIDEO_LINK' => ['NAME' => 'HTML-код видео (iframe) или ссылка (YouTube / RuTube / VK / mp4), если нет файла', 'TYPE' => 'TEXTAREA'],
            'VIDEO_HTML' => ['NAME' => 'Произвольный HTML-код видео (если нет файла и ссылки)', 'TYPE' => 'TEXTAREA'],
            'TITLE' => ['NAME' => 'Заголовок (alt картинки)', 'TYPE' => 'STRING', 'NO_QUICK' => true],
            'PLAY_COLOR' => ['NAME' => 'Цвет кнопки Play', 'TYPE' => 'STRING', 'DEFAULT' => '#0d6efd'],
            // Общие настройки блока (стили): MAR/PAD/RADIUS/BORDER/GAP/BG/ALIGN/BORDER_STYLE/BORDER_COLOR/LAY
            // Общие настройки работают от поля BP, остальные общие — по аналогии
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
            'BG' => ['NAME' => 'Фон блока (awz-editor-block)', 'TYPE' => 'SB'],
            'WRAP_CLASS' => ['NAME' => 'Классы контента (awz-editor-text)', 'TYPE' => 'STRING'],
            'WRAP_BG' => ['NAME' => 'Фон блока (awz-editor-text)', 'TYPE' => 'STRING'],
        ];
    }

    /** Коды настроек, рендеримые суперблок-виджетами (панель «Оформление блока») */
    protected const SB_CODES = ['BP', 'GRID', 'GRID_W', 'GRID_CUSTOM', 'MAR', 'PAD', 'RADIUS', 'BORDER', 'GAP', 'BG', 'ALIGN', 'BORDER_STYLE', 'BORDER_COLOR', 'LAY', 'ORDER', 'BLOCK_CLASS', 'WRAP_CLASS', 'WRAP_BG'];

    /** Брейкпоинты виджетов (def = все устройства) */
    protected const SB_BPS = ['def', 'sm', 'md', 'lg', 'xl'];

    /** Каскад стилей блока рендерится самим блоком (без внешней обертки шаблона) */
    public function handlesWrapClass(): bool
    {
        return true;
    }

    /** Не в основных полях формы — рендерится через SB-виджеты */
    protected function canFieldStyles(string $code): bool
    {
        if (in_array($code, self::SB_CODES, true)) return false;
        // TITLE - только alt картинки превью, визуального элемента нет
        if ($code === 'TITLE') return false;
        return parent::canFieldStyles($code);
    }

    /**
     * Специальная форма - поля панели стилей внутри поля (ссылкой на вкладку «Стили»)
     */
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
                case 'GRID':
                    return '<div class="awz-sb-panel">'.$this->renderSbControl($code);
                case 'GRID_W':
                case 'GRID_CUSTOM':
                    return $this->renderSbControl($code);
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
        if (($field['TYPE'] ?? '') === 'FILE') {
            return $this->getFileFieldHtml($code, $field);
        }
        return parent::getEditFieldHtml($code, $field);
    }

    /**
     * Загрузка файлов блока - используется штатный контрол Bitrix (\Bitrix\Main\UI\FileInput):
     * мультизагрузка, drag-and-drop, удаление файла. Сохранение - в saveFiles().
     */
    protected function getFileFieldHtml(string $code, array $field): string
    {
        $fileId = 0;
        if ($code === 'POSTER') {
            $fileId = (int)($this->getRaw()['PREVIEW_PICTURE'] ?? 0);
        } elseif ($code === 'VIDEO') {
            $value = $this->getRaw()['PROPERTIES']['VIDEO']['VALUE'] ?? null;
            if (is_array($value)) $value = $value[0] ?? null;
            $fileId = (int)$value;
        }
        $info = $fileId > 0 ? \CFile::GetFileArray($fileId) : false;

        $preview = '';
        if ($info && $code === 'VIDEO') {
            $preview = '<div class="awz-file-preview" style="margin-bottom:8px;font-size:12px;color:#697480">Загружен: '
                .htmlspecialcharsbx((string)$info['FILE_NAME']).' ('.round(((int)$info['FILE_SIZE'])/1048576, 1).' Мб)'
                .' <a href="'.htmlspecialcharsbx($info['SRC']).'" target="_blank">открыть</a></div>';
        }

        $inputName = 'file['.$code.']';
        $input = \Bitrix\Main\UI\FileInput::createInstance([
            'name' => $inputName,
            'description' => false,
            'upload' => true,
            'allowUpload' => $code === 'POSTER' ? 'I' : 'F',
            'allowUploadExt' => $code === 'POSTER' ? '' : 'mp4,webm,ogg',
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
            .'<button type="button" class="awz-edt-btn awz-edt-btn-sm awz-edt-btn-outline-danger awz-file-del-btn" data-code="'.htmlspecialcharsbx($code).'">Удалить файл</button>'
                .'<input type="hidden" class="awz-file-del-flag" name="file_del['.htmlspecialcharsbx($code).']" value="">'
                .'</div>';
        }
        return '<div class="awz-field-wrap"><div class="awz-field">'
            .'<div class="awz-field-head"><label>'.htmlspecialcharsbx((string)($field['NAME'] ?? $code)).'</label></div>'
            .$preview
            // ключ массива значений - имя input'а, иначе JS удаления получает числовой input_name
            .$input->show($fileId > 0 ? [$inputName => $fileId] : [])
            .$deleteHtml
            .'</div></div>';
    }

    /** Признак удаления в значении FileInput (в т.ч. вложенный формат file[CODE][slot][del]=Y) */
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

    /**
     * Нормализация значения FileInput: строка (JSON токен загрузчика или id файла)
     * или массив - к единому виду (массив токена / число id / исходная строка).
     */
    protected static function normalizeFileInputValue($value)
    {
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : (ctype_digit($value) ? (int)$value : $value);
        }
        return $value;
    }

    /**
     * Файл из значения FileInput:
     * - массив с tmp_name (нативная загрузка или токен uploader) -> CFile::MakeFileArray;
     * - число (id ранее загруженного файла) -> переиспользование.
     */
    protected static function fileInputFileArray($value): ?array
    {
        $value = self::normalizeFileInputValue($value);
        if (is_numeric($value) && (int)$value > 0) {
            $file = \CFile::MakeFileArray((int)$value);
            Logger::debug('fileInputFileArray: по id файла', [
                'file_id' => (int)$value,
                'resolved' => $file ? 'Y' : 'N',
            ]);
            if ($file) {
                $file['MODULE_ID'] = 'awz.editor';
                return $file;
            }
            return null;
        }
        if (!is_array($value)) {
            Logger::debug('fileInputFileArray: значение не массив', ['type' => gettype($value)]);
            return null;
        }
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
            // токен загрузчика: путь вида /BXTEMP-.../ хранится относительно /upload/tmp/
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
            Logger::debug('fileInputFileArray: кандидат', [
                'candidate' => $idx,
                'name' => $candidate['name'] ?? null,
                'tmp_original' => $tmpOriginal,
                'tmp_resolved' => $tmp,
                'exists' => file_exists($_SERVER['DOCUMENT_ROOT'].$tmp) ? 'Y' : 'N',
                'make_file_array' => $file ? 'Y' : 'N',
            ]);
            if (!$file) continue;
            $file['name'] = (string)($candidate['name'] ?? $file['name']);
            $file['MODULE_ID'] = 'awz.editor';
            return $file;
        }
        Logger::debug('fileInputFileArray: подходящий кандидат не найден', [
            'candidates_count' => count($candidates),
        ]);
        return null;
    }

    /**
     * Краткое описание значения FileInput для отладочного лога
     * (без содержимого бинарных данных и длинных строк)
     */
    protected static function describeInputValue($value): array
    {
        if ($value === null) return ['type' => 'null'];
        if (is_bool($value)) return ['type' => 'bool', 'value' => $value];
        if (is_int($value) || is_float($value)) return ['type' => gettype($value), 'value' => $value];
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            return [
                'type' => 'string',
                'length' => strlen($value),
                'value' => strlen($value) > 200 ? substr($value, 0, 200).'...' : $value,
                'is_json' => is_array($decoded) ? 'Y' : 'N',
            ];
        }
        if (!is_array($value)) return ['type' => gettype($value)];
        $result = ['type' => 'array', 'keys' => array_map('strval', array_keys($value))];
        foreach (['name', 'type', 'tmp_name', 'path', 'size', 'error', 'del', 'old_id', 'id', 'file', 'files'] as $key) {
            if (!array_key_exists($key, $value)) continue;
            $item = $value[$key];
            if (is_array($item)) {
                $result[$key] = self::describeInputValue($item);
            } elseif (is_string($item)) {
                $result[$key] = strlen($item) > 200 ? substr($item, 0, 200).'...' : $item;
            } elseif (is_scalar($item) || $item === null) {
                $result[$key] = $item;
            } else {
                $result[$key] = gettype($item);
            }
        }
        return $result;
    }

    /**
     * Краткое описание массива для CFile::MakeFileArray / CFile::SaveFile
     */
    protected static function describeFileArray(?array $file): array
    {
        if ($file === null) return ['resolved' => 'N'];
        $result = ['resolved' => 'Y'];
        foreach (['name', 'tmp_name', 'size', 'type', 'error', 'MODULE_ID', 'old_file'] as $key) {
            if (array_key_exists($key, $file)) {
                $result[$key] = $file[$key];
            }
        }
        return $result;
    }

    /**
     * Сохранение файлов блока: POSTER -> PREVIEW_PICTURE элемента, VIDEO -> свойство VIDEO.
     * Значения приходят из стандартного загрузчика (FileInput):
     * число (id сохраненного файла), ['del'=>'Y','old_id'=>..] (удаление), ['tmp_name'=>..] (новый)
     */
    public function saveFiles(array $files, array $post, array $params): void
    {
        if (!$this->id) {
            Logger::debug('saveFiles: пропуск - нет id блока');
            return;
        }

        Logger::debug('saveFiles: старт', [
            'item_id' => $this->id,
            'post_keys' => array_map('strval', array_keys($post)),
            'files_keys' => array_map('strval', array_keys($files)),
            'poster_input' => self::describeInputValue($post['POSTER'] ?? null),
            'video_input' => self::describeInputValue($post['VIDEO'] ?? null),
            'raw_preview_picture' => (int)($this->getRaw()['PREVIEW_PICTURE'] ?? 0),
            'raw_video_value' => $this->getRaw()['PROPERTIES']['VIDEO']['VALUE'] ?? null,
        ]);

        $fileDelPost = is_array($_POST['file_del'] ?? null) ? $_POST['file_del'] : [];

        // превью
        $oldPosterId = (int)($this->getRaw()['PREVIEW_PICTURE'] ?? 0);
        $posterValue = self::normalizeFileInputValue($post['POSTER'] ?? null);
        $posterFile = static::fileInputFileArray($posterValue);
        $posterDel = (string)($fileDelPost['POSTER'] ?? '') === 'Y'
            || self::isFileDeleteValue($posterValue);
        if ($posterDel && is_numeric($posterValue) && (int)$posterValue === $oldPosterId) {
            // старый id, оставшийся в скрытом инпуте, не должен перезаписать удаление
            $posterFile = null;
        }
        Logger::debug('POSTER: разбор значения', [
            'item_id' => $this->id,
            'normalized' => self::describeInputValue($posterValue),
            'file' => self::describeFileArray($posterFile),
            'delete' => $posterDel,
        ]);
        if ($posterFile !== null) {
            $posterFile['old_file'] = $oldPosterId;
            $el = new \CIBlockElement();
            if (!$el->Update($this->id, ['PREVIEW_PICTURE' => $posterFile], false, false, true)) {
                Logger::error('POSTER: ошибка обновления PREVIEW_PICTURE', [
                    'item_id' => $this->id,
                    'error' => (string)$el->LAST_ERROR,
                ]);
                throw new \RuntimeException((string)$el->LAST_ERROR);
            }
            Logger::debug('POSTER: PREVIEW_PICTURE обновлен', [
                'item_id' => $this->id,
                'old_file' => $posterFile['old_file'],
            ]);
        } elseif ($posterDel) {
            $el = new \CIBlockElement();
            // удаление файла: штатный механизм ИБ - del=Y + old_file
            $el->Update($this->id, ['PREVIEW_PICTURE' => ['del' => 'Y', 'old_file' => $oldPosterId]], false, false, true);
            if ($this->raw) $this->raw['PREVIEW_PICTURE'] = 0;
            Logger::debug('POSTER: PREVIEW_PICTURE удален', ['item_id' => $this->id]);
        }

        // видеофайл
        // свойство VIDEO должно существовать - иначе SetPropertyValuesEx молча ничего не пишет
        self::ensureVideoProperty();
        $iblockId = \Awz\Editor\Iblock::getIblockId();
        $oldVideoId = 0;
        $rawVideo = $this->getRaw()['PROPERTIES']['VIDEO']['VALUE'] ?? null;
        if (is_array($rawVideo)) $rawVideo = $rawVideo[0] ?? null;
        $oldVideoId = (int)$rawVideo;
        $videoValue = self::normalizeFileInputValue($post['VIDEO'] ?? null);
        $videoFile = static::fileInputFileArray($videoValue);
        $videoDel = (string)($fileDelPost['VIDEO'] ?? '') === 'Y'
            || self::isFileDeleteValue($videoValue);
        if ($videoDel && is_numeric($videoValue) && (int)$videoValue === $oldVideoId) {
            // старый id в скрытом инпуте не должен перезаписать удаление
            $videoFile = null;
        }
        Logger::debug('VIDEO: разбор значения FileInput', [
            'item_id' => $this->id,
            'normalized' => self::describeInputValue($videoValue),
            'file' => self::describeFileArray($videoFile),
            'delete' => $videoDel,
        ]);
        if ($videoFile !== null) {
            // для свойства типа F SetPropertyValuesEx принимает массив файла в VALUE
            \CIBlockElement::SetPropertyValuesEx($this->id, $iblockId, ['VIDEO' => ['VALUE' => $videoFile]]);
            Logger::debug('VIDEO: свойство записано', [
                'item_id' => $this->id,
                'iblock_id' => $iblockId,
                'file' => self::describeFileArray($videoFile),
            ]);
        } elseif ($videoDel) {
            \CIBlockElement::SetPropertyValuesEx($this->id, $iblockId, ['VIDEO' => ['del' => 'Y']]);
            if ($this->raw) $this->raw['PROPERTIES']['VIDEO']['VALUE'] = 0;
            Logger::debug('VIDEO: свойство удалено', ['item_id' => $this->id]);
        } else {
            Logger::debug('VIDEO: значение не распознано как файл/удаление - свойство не трогаем', [
                'item_id' => $this->id,
            ]);
        }

        self::clearCache($this->id);

        $rs = \CIBlockElement::GetProperty($iblockId, $this->id, 'sort', 'asc', ['CODE' => 'VIDEO']);
        $row = $rs->Fetch();
        Logger::debug('VIDEO: свойство после сохранения', [
            'item_id' => $this->id,
            'saved_value' => $row['VALUE'] ?? null,
            'saved_type' => $row['PROPERTY_TYPE'] ?? null,
        ]);
    }

    /** Свойство VIDEO в инфоблоке конструктора - создать при отсутствии (idempotent) */
    protected static function ensureVideoProperty(): void
    {
        $iblockId = \Awz\Editor\Iblock::getIblockId();
        $rs = \CIBlockProperty::GetList([], ['IBLOCK_ID' => $iblockId, 'CODE' => 'VIDEO']);
        if ($rs->Fetch()) return;
        $prop = new \CIBlockProperty;
        $id = $prop->Add([
            'IBLOCK_ID' => $iblockId,
            'NAME' => 'Видеофайл',
            'ACTIVE' => 'Y',
            'SORT' => '550',
            'CODE' => 'VIDEO',
            'PROPERTY_TYPE' => 'F',
            'MULTIPLE' => 'N',
            'FILE_TYPE' => 'mp4, webm, ogg',
        ]);
        if (!$id) {
            Logger::error('Не удалось создать свойство VIDEO', ['error' => (string)$prop->LAST_ERROR]);
        } else {
            Logger::info('Создано свойство VIDEO', ['property_id' => (int)$id]);
        }
    }

    /**
     * Превью блока - PREVIEW_PICTURE элемента ИБ
     */
    protected function getPosterUrl(): string
    {
        $fileId = (int)($this->getRaw()['PREVIEW_PICTURE'] ?? 0);
        if ($fileId <= 0) return '';
        $path = \CFile::GetPath($fileId);
        return is_string($path) ? $path : '';
    }

    /**
     * Файл видео из свойства VIDEO элемента ИБ
     */
    protected function getVideoFileUrl(): string
    {
        $raw = $this->getRaw();
        $value = $raw['PROPERTIES']['VIDEO']['VALUE'] ?? null;
        if (is_array($value)) $value = $value[0] ?? null;
        $fileId = (int)$value;
        if ($fileId <= 0) return '';
        $path = \CFile::GetPath($fileId);
        return is_string($path) ? $path : '';
    }

    /**
     * Ссылка из настроек
     */
    protected function getVideoLink(): string
    {
        return trim((string)$this->getParam('VIDEO_LINK', ''));
    }

    /**
     * Произвольный HTML-код видео из настроек
     */
    protected function getVideoHtml(): string
    {
        return trim((string)$this->getParam('VIDEO_HTML', ''));
    }

    /**
     * Источник видео: ['file' => url] или ['embed' => url]
     * null - источник не задан
     */
    protected function getVideoSource(): ?array
    {
        $file = $this->getVideoFileUrl();
        if ($file !== '') return ['file' => $file];
        $link = $this->getVideoLink();
        if ($link === '') return null;

        // HTML-код (iframe/embed): извлекаем src
        if (preg_match('~<iframe[^>]*src=["\']([^"\']+)["\']~i', $link, $mm)) {
            $src = $mm[1];
            if (stripos($src, 'autoplay') === false) {
                $src .= (stripos($src, '?') === false ? '?' : '&').'autoplay=1';
            }
            return ['embed' => $src];
        }
        if (preg_match('~data-video=["\']([^"\']+)["\']~i', $link, $mm)) {
            return ['embed' => $mm[1].(stripos($mm[1], '?') === false ? '?' : '&').'autoplay=1'];
        }

        // YouTube: watch?v=, youtu.be/, shorts/, embed/
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([a-z0-9_-]{6,20})~i', $link, $m)) {
            return ['embed' => 'https://www.youtube.com/embed/'.$m[1].'?autoplay=1&rel=0'];
        }
        // RuTube: /video/<hash>/ или /embed/<hash>
        if (preg_match('~rutube\.ru/(?:video|embed)/([a-z0-9]+)~i', $link, $m)) {
            return ['embed' => 'https://rutube.ru/play/embed/'.$m[1].'?autoplay=1'];
        }
        // VK: video-<oid>_<id> или video_ext.php с параметрами
        if (preg_match('~vk(?:\.com|\.ru)/video(-?\d+)_(\d+)~i', $link, $m)) {
            return ['embed' => 'https://vk.com/video_ext.php?oid='.$m[1].'&id='.$m[2].'&autoplay=1'];
        }
        if (preg_match('~vk\.com/video_ext\.php\?(.+)~i', $link, $m)) {
            return ['embed' => 'https://vk.com/video_ext.php?'.$m[1].(stripos($m[1], 'autoplay') === false ? '&autoplay=1' : '')];
        }
        // прямой mp4/webm
        if (preg_match('~\.(mp4|webm|ogg)(\?|$)~i', $link)) {
            return ['file' => $link];
        }
        // неизвестный формат - пробуем как iframe-embed как есть
        return ['embed' => $link];
    }

    public function getViewHtml(): string
    {
        $poster = $this->getPosterUrl();
        $source = $this->getVideoSource();
        $customHtml = $this->getVideoHtml();
        if ($source === null && $customHtml === '' && $poster === '') {
            return '';
        }
        $linkSource = $source !== null && $this->getVideoFileUrl() === '' && $this->getVideoLink() !== '';

        $alt = (string)$this->getParam('TITLE', '');
        $playColor = trim((string)$this->getParam('PLAY_COLOR', ''));
        if ($playColor === '') {
            $playColor = '#0d6efd';
        }
        $src = $source['file'] ?? $source['embed'] ?? '';
        $isFile = isset($source['file']);

        // уникальный id модалки на страницу
        $modalId = 'awz-editor-video-modal-'.((int)$this->id);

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

        // классы обертки: токены + свой класс контента (если задан)
        $wrap = ['awz-editor-text'];
        foreach ($tokens as $token) {
            $class = $this->sbTokenClass($token, true);
            if ($class !== '') $wrap[] = $class;
        }
        $wrapClsExtra = trim((string)$this->getParam('WRAP_CLASS', ''));
        $wrapClass = trim(implode(' ', $wrap).($wrapClsExtra !== '' ? ' '.$wrapClsExtra : ''));
        // фон контента (awz-editor-text)
        $wrapBg = trim((string)$this->getParam('WRAP_BG', ''));
        $wrapStyle = ($wrapBg !== '' ? 'background:'.htmlspecialcharsbx($wrapBg).';' : '').$borderStyle.$alignStyle;

        $img = $poster !== ''
            ? '<img src="'.htmlspecialcharsbx($poster).'" alt="'.htmlspecialcharsbx($alt).'" class="awz-edt-position-absolute awz-edt-top-0 awz-edt-start-0 awz-edt-w-100 awz-edt-h-100" style="object-fit:cover" loading="lazy">'
            : '';

        // кнопка Play: панель стилей PLAY_COLOR_* + цвет PLAY_COLOR
        $playCls = $this->sbFieldWrapCls($this->sbFieldWrapTokens('PLAY_COLOR', true), true);
        $playDefaultCss = '--awz-play-color:'.htmlspecialcharsbx($playColor).';width:88px;height:88px;display:inline-flex;align-items:center;justify-content:center;background:'.htmlspecialcharsbx($playColor).';';
        $playStyle = $this->sbFieldWrapStyle('PLAY_COLOR', $playDefaultCss.$this->sbFieldBgCss('PLAY_COLOR'), true);
        $play = $src !== ''
            ? '<button type="button" class="awz-edt-btn awz-edt-btn-primary awz-edt-btn-lg awz-edt-rounded-circle awz-edt-position-absolute awz-edt-top-50 awz-edt-start-50 awz-edt-translate-middle awz-editor-video-play'.($playCls !== '' ? ' '.htmlspecialcharsbx($playCls) : '').'" aria-label="Смотреть видео" data-bs-toggle="modal" data-bs-target="#'.$modalId.'"'.$this->awzPropAttr('PLAY_COLOR').$playStyle.'>'
            .'<svg width="38" height="38" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>'
            .'</button>'
            : '';

        if ($src === '') {
            if ($customHtml !== '') {
                // стили поля VIDEO_HTML (панель «Стили» у поля)
                $htmlCls = $this->sbFieldWrapCls($this->sbFieldWrapTokens('VIDEO_HTML', true), true);
                $htmlStyle = $this->sbFieldWrapStyle('VIDEO_HTML', $this->sbFieldBgCss('VIDEO_HTML'), true);
                $body = '<div class="awz-editor-video-html'.($htmlCls !== '' ? ' '.htmlspecialcharsbx($htmlCls) : '').'"'.$this->awzPropAttr('VIDEO_HTML').$htmlStyle.'>'.$customHtml.'</div>';
            } else {
                $body = $img;
            }
            $videoInner = '<div class="awz-editor-video awz-edt-ratio awz-edt-ratio-16x9 awz-edt-overflow-hidden awz-edt-position-relative">'
                .$body
                .'</div>';
            return '<div class="'.$wrapClass.'"'.$this->awzIdAttr().$this->awzPropAttr('default').($wrapStyle !== '' ? ' style="'.$wrapStyle.'"' : '').'>'.$videoInner.'</div>';
        }

        $modal = '<div class="modal fade awz-editor-video-modal" id="'.$modalId.'" tabindex="-1" aria-labelledby="'.$modalId.'-label" aria-hidden="true">'
            .'<div class="modal-dialog modal-lg modal-dialog-centered">'
            .'<div class="modal-content awz-edt-bg-white awz-edt-border-0 awz-edt-p-2" style="position:relative;overflow:visible">'
            .'<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Закрыть" style="position:absolute;top:-34px;right:-34px;width:28px;height:28px;opacity:1"></button>'
            .'<div class="modal-body awz-edt-ratio awz-edt-ratio-16x9 awz-edt-p-0" id="'.$modalId.'-label"></div>'
            .'</div>'
            .'</div>'
            .'</div>';

        $videoInner = '<div id="awz-editor-video-'.((int)$this->id).'" class="awz-editor-video awz-edt-ratio awz-edt-ratio-16x9 awz-edt-overflow-hidden awz-edt-position-relative"'
            .' data-bs-toggle="modal" data-bs-target="#'.$modalId.'"'
            .' data-video-src="'.htmlspecialcharsbx($src).'" data-video-type="'.($isFile ? 'file' : 'embed').'"'
            .' data-video-poster="'.htmlspecialcharsbx($poster).'">'
            .$img.$play
            .'</div>'
            .$modal
            .'<style>@keyframes awzPlayWave{from{transform:scale(1);opacity:.65}to{transform:scale(1.45);opacity:0}}@media (prefers-reduced-motion:no-preference){.awz-editor-video-play{transition:transform .2s,background .2s}.awz-editor-video-play::after{content:"";position:absolute;inset:-8px;border-radius:50%;border:3px solid var(--awz-play-color,#0d6efd);animation:awzPlayWave 2.2s ease-out infinite;pointer-events:none}.awz-editor-video-play:hover{transform:translate(-50%,-50%) scale(1.07)}}.awz-editor-video-play:focus-visible{outline:3px solid #fff;outline-offset:4px}</style>'
            .'<script>if(!window.awzEditorVideoInit){window.awzEditorVideoInit=true;window.awzEditorVideoFill=function(m){var body=m.querySelector(".modal-body");if(!body||body.querySelector("video,iframe"))return;var num=m.id.replace(/\D/g,"");var w=document.getElementById("awz-editor-video-"+num);if(!w)return;var src=w.getAttribute("data-video-src"),type=w.getAttribute("data-video-type"),poster=w.getAttribute("data-video-poster")||"";if(!src)return;body.innerHTML="";var el;if(type==="file"){el=document.createElement("video");el.controls=true;el.autoplay=true;if(poster)el.poster=poster;el.src=src;el.style.cssText="position:absolute;top:0;left:0;width:100%;height:100%;border-radius:0.3rem";}else{el=document.createElement("iframe");el.setAttribute("allowfullscreen","");el.setAttribute("allow","autoplay; fullscreen; picture-in-picture; encrypted-media");el.setAttribute("referrerpolicy","strict-origin-when-cross-origin");el.src=src;el.style.cssText="position:absolute;top:0;left:0;width:100%;height:100%;border:0;border-radius:0.3rem";}body.appendChild(el);};["show.bs.modal","shown.bs.modal"].forEach(function(ev){document.addEventListener(ev,function(e){var m=e.target;if(m&&m.classList&&m.classList.contains("awz-editor-video-modal"))window.awzEditorVideoFill(m);});});document.addEventListener("hidden.bs.modal",function(e){var m=e.target;if(m&&m.classList&&m.classList.contains("awz-editor-video-modal")){var body=m.querySelector(".modal-body");if(body)body.innerHTML="";}});}</script>';

        $mediaHtml = $videoInner;
        if ($linkSource) {
            // стили поля VIDEO_LINK (панель «Стили» у поля)
            $linkCls = $this->sbFieldWrapCls($this->sbFieldWrapTokens('VIDEO_LINK', true), true);
            $linkStyle = $this->sbFieldWrapStyle('VIDEO_LINK', $this->sbFieldBgCss('VIDEO_LINK'), true);
            $mediaHtml = '<div class="awz-editor-video-field'.($linkCls !== '' ? ' '.htmlspecialcharsbx($linkCls) : '').'"'.$this->awzPropAttr('VIDEO_LINK').$linkStyle.'>'.$videoInner.'</div>';
        }

        return '<div class="'.$wrapClass.'"'.$this->awzIdAttr().$this->awzPropAttr('default').($wrapStyle !== '' ? ' style="'.$wrapStyle.'"' : '').'>'.$mediaHtml.$modal.'</div>';
    }
}
