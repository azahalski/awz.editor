<?php
namespace Awz\Editor\Controller\Api;

use Awz\Editor\ItemBase as Item;

/**
 * Страница редактирования блока для слайдера BX.SidePanel (GET, HTML-ответ).
 * Трейт для \Awz\Editor\Controller\Api\Editor.
 */
trait EditPage
{
    public static function getEditPageActions(): array
    {
        return [
            'editPage' => ['prefilters' => []],
            'propPanel' => ['prefilters' => []],
            'propQuick' => ['prefilters' => []],
        ];
    }

    /**
     * HTML быстрых действий inline-редактирования текста (размер шрифта, цвет,
     * межстрочный интервал) + реальное значение текста поля из настроек блока
     * (getSettingValue: для CONTENT - DETAIL_TEXT; input/textarea берут его, а не
     * textContent со страницы) + тип контрола control и html_mode/text_type.
     * GET prop=CODE. Используется кликом по data-prop на сайте (без слайдера).
     */
    public function propQuickAction(int $id = 0, string $prop = ''): array
    {
        $item = $this->loadItem($id);
        if (!$item) {
            return ['error' => 'Блок не найден'];
        }
        if (!$item->canEdit()) {
            return ['error' => 'Доступ запрещен'];
        }
        $prop = trim($prop);
        $config = $item->getPropFieldConfig();
        $field = isset($config[$prop]) && is_array($config[$prop]) ? $config[$prop] : null;
        // оформление блока: data-prop="default", совпадает с типом блока или поля
        // нет в форме блока (обёртки блоков, составные data-prop) - вместо текста
        // открывается слайдер панели стилей (propPanel)
        $isBlockDesign = $prop === '' || $prop === 'default'
            || $prop === strtolower((string)$item::getTypeCode()) || $field === null;
        $control = $isBlockDesign ? 'default' : $item->getPropFieldControlType($prop);
        // не текстовое поле (ITEM/ITEMS/ICONS/PLAY_COLOR или TYPE=SB/CUSTOM/FILE/SELECT):
        // инлайн-редактирование текста для него не открывается - элемент остаётся текстом
        $nonText = !$isBlockDesign && (
            !in_array($control, ['input', 'textarea', 'editor'], true)
            || !empty($field['NO_QUICK'])
            || $item->propIsNonText($prop)
        );
        // реальное значение поля из настроек блока (не из разметки на странице):
        // HTML-поля (CONTENT из DETAIL_TEXT и т.п.) сохраняют разметку и переносы
        $raw = $item->getRaw();
        $textType = strtolower(trim((string)($raw['DETAIL_TEXT_TYPE'] ?? '')));
        if ($textType !== 'text') $textType = 'html';
        // конфиг полей блока (только типы) - по нему JS определяет, куда сохранять
        // текст поля (CONTENT в DETAIL_TEXT или param в PARAMS)
        $configTypes = [];
        foreach ($item->getFormConfig() as $code => $cfg) {
            if (!is_array($cfg)) continue;
            $configTypes[(string)$code] = ['TYPE' => (string)($cfg['TYPE'] ?? '')];
        }
        return [
            'id' => $id,
            'prop' => $prop,
            'html' => $item->getPropHtmlPanel($prop),
            'value' => ($nonText || $isBlockDesign) ? '' : $item->getSettingValue($prop),
            'control' => $control,
            'html_mode' => ($control === 'editor' || $textType === 'html') ? 'Y' : 'N',
            'text_type' => $textType,
            'non_text' => $nonText,
            'editable' => !$nonText,
            'is_block' => $isBlockDesign,
            'config' => $configTypes,
        ];
    }

    /**
     * Страница слайдера «Стили выбранного поля/блока»: тот же шаблон слайдера,
     * но в форме только панель стилей выбранного data-prop (и текста, если поле
     * текстовое). Сверху - сообщение и кнопка «Полные настройки» (full=1 - вся
     * форма блока). Сохранение - штатное (itemSave), после него блок обновляется
     * в родителе (awz-editor:block-saved) и слайдер закрывается.
     */
    public function propPanelAction(int $id = 0, string $prop = 'default', string $full = 'N')
    {
        $item = $this->loadItem($id);
        $error = '';
        if (!$item) {
            $error = 'Блок не найден';
            foreach ($this->errorCollection as $err) {
                $error = $err->getMessage();
                break;
            }
        } elseif (!$item->canEdit()) {
            $error = 'Доступ запрещен';
        }
        $name = $item ? (string)$item->getName() : '';
        $typeTitle = $item ? (string)$item::getTitle() : '';
        $typeClass = $item ? $item::class.' ('.$item::getTypeCode().')' : '';
        $isFull = $full === 'Y';
        $formHtml = '';
        $rightsHtml = '';
        $versionsHtml = '';
        $topHtml = '';
        $sectionHtml = '';
        $usageHtml = '';
        $nameFieldHtml = '';
        $propMsg = '';
        if ($item) {
            $prop = trim($prop);
            if ($prop === '') $prop = 'default';
            if ($isFull) {
                // полная форма блока (все настройки) - тот же путь, что в editPage
                $formHtml = $this->buildEditFormHtml($item);
                $rightsHtml = $this->buildRightsHtml($item, 'awz-rights-row');
                $topHtml = $item->getEditPageHeaderHtml();
                $sectionHtml = $this->buildSectionSelect($item);
                $usageHtml = (string)$item->getUsageCount();
                $nameFieldHtml = $item->renderNameFieldHtml();
                $propMsg = $this->buildPropMsgHtml($prop, true);
            } else {
                // в слайдере «Все стили» выводим полную форму блока (все параметры),
                // лишние поля визуально скрываются в buildPageHtml (скрыть остальное)
                $formHtml = $this->buildEditFormHtml($item, $prop);
                $propMsg = $this->buildPropMsgHtml($prop, false);
            }
        }

        $html = $this->buildPageHtml($id, $name, $formHtml, $rightsHtml, $error, $typeTitle, $typeClass, $topHtml, $sectionHtml, $usageHtml, $versionsHtml, $nameFieldHtml, $propMsg, true, $prop, !$isFull);

        $response = new \Bitrix\Main\HttpResponse();
        $response->setContent($html);
        $response->addHeader('Content-Type', 'text/html; charset=utf-8');
        $response->addHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->addHeader('Pragma', 'no-cache');
        return $response;
    }

    /**
     * Сообщение-плашка панели стилей: выбранное поле и кнопка «Полные настройки»
     * (full=1 - все настройки блока). Для полного режима - ссылка «только стили».
     */
    protected function buildPropMsgHtml(string $prop, bool $isFull = false): string
    {
        $prop = trim($prop);
        $isBlock = $prop === '' || $prop === 'default';
        $label = $isBlock ? 'Оформление блока' : $prop;
        $msg = $isFull
            ? 'Показаны все настройки блока.'
            : ('Показаны только настройки стилей'
                .($isBlock ? ' блока (оформление).' : ' поля <b>'.htmlspecialcharsbx($label).'</b> (и его текст, если поле текстовое).')
                .' Остальные настройки блока скрыты.');
        $action = $isFull
            ? '<button type="button" class="awz-prop-only-link" data-prop-only="1">Только стили</button>'
            : '<button type="button" class="awz-prop-full-link" data-prop-full="1">Полные настройки</button>';
        return '<div class="awz-prop-msg">'
            .'<div class="awz-prop-msg-text">'.$msg.'</div>'
            .'<div class="awz-prop-msg-actions">'.$action.'</div>'
            .'</div>';
    }

    /** Страница редактирования блока для слайдера */
    public function editPageAction(int $id = 0)
    {
        $item = $this->loadItem($id);
        $error = '';
        if (!$item) {
            $error = 'Блок не найден';
            // уточняем ошибку из loadItem (тип/элемент)
            foreach ($this->errorCollection as $err) {
                $error = $err->getMessage();
                break;
            }
        } elseif (!$item->canEdit()) {
            $error = 'Доступ запрещен';
        }

        $formHtml = '';
        $rightsHtml = '';
        $versionsHtml = '';
        $name = '';
        $typeLabel = '';
        $topHtml = '';
        $sectionHtml = '';
        $usageHtml = '';
        $nameFieldHtml = '';
        if ($item) {
            $name = (string)$item->getName();
            $typeTitle = (string)$item::getTitle();
            $typeClass = $item::class.' ('.$item::getTypeCode().')';
            $formHtml = $this->buildEditFormHtml($item);
            $rightsHtml = $this->buildRightsHtml($item, 'awz-rights-row');
            // верхний блок формы (виджеты блока, напр. система классов)
            $topHtml = $item->getEditPageHeaderHtml();
            // выбор раздела инфоблока (0 - без раздела)
            $sectionHtml = $this->buildSectionSelect($item);
            // на скольких страницах используется блок
            $usageHtml = (string)$item->getUsageCount();
            // название + превью для списков блоков
            $nameFieldHtml = $item->renderNameFieldHtml();
            // версионность: список снимков блока с кнопками отката (право ItemRollback)
            $versionsHtml = $this->buildVersionsHtml($item);
            // строка предпросмотра отката (заполняется по клику «Откатить» через versionPreview)
            $versionsHtml .= '<div id="awzVerPreview" class="awz-ver-preview" style="display:none">'
                .'<div class="awz-ver-preview-head"><b>Предпросмотр отката блока</b>'
                .'<span class="awz-ver-preview-ver" id="awzVerPreviewVer"></span>'
                .'<button type="button" class="awz-btn awz-btn-cancel awz-ver-cancel" id="awzVerCancel">Отмена</button>'
                .'<button type="button" class="awz-btn awz-btn-ok awz-ver-confirm" id="awzVerConfirm">Подтвердить откат</button></div>'
                .'<div class="awz-ver-preview-msg" id="awzVerPreviewMsg"></div>'
                .'<div class="awz-ver-preview-body" id="awzVerPreviewBody"></div>'
                .'</div>';
        }

        $html = $this->buildPageHtml($id, $name, $formHtml, $rightsHtml, $error, $typeTitle, $typeClass, $topHtml, $sectionHtml, $usageHtml, $versionsHtml, $nameFieldHtml);

        $response = new \Bitrix\Main\HttpResponse();
        $response->setContent($html);
        $response->addHeader('Content-Type', 'text/html; charset=utf-8');
        // страница правится в процессе разработки - браузер не должен кешировать GET-ответ
        $response->addHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->addHeader('Pragma', 'no-cache');
        return $response;
    }

    /** Форма полей: контролы рендерит сам класс блока (ItemBase::getEditFieldHtml) */
    protected function buildEditFormHtml(Item $item, string $markProp = ''): string
    {
        $result = '';
        foreach ($item::getFormConfig() as $code => $field) {
            $code = (string)$code;
            $one = $item->getEditFieldHtml($code, (array)$field);
            if ($one === '') continue;
            $html = $markProp !== '' ? '<div class="awz-form-field" data-field-code="'.htmlspecialcharsbx($code).'">'.$one.'</div>' : $one;
            $result .= $html;
        }
        return $result;
    }

    /** Селект раздела инфоблока (0 - без раздела) */
    protected function buildSectionSelect(Item $item): string
    {
        $current = (int)($item->getRaw()['IBLOCK_SECTION_ID'] ?? 0);
        $options = '<option value="0"'.($current === 0 ? ' selected' : '').'>Без раздела</option>';
        $res = \CIBlockSection::GetList(
            ['SORT' => 'ASC', 'NAME' => 'ASC'],
            ['IBLOCK_ID' => \Awz\Editor\Iblock::getIblockId()],
            false,
            ['ID', 'NAME']
        );
        while ($row = $res->Fetch()) {
            $sid = (int)$row['ID'];
            $options .= '<option value="'.$sid.'"'.($sid === $current ? ' selected' : '').'>'.htmlspecialcharsbx((string)$row['NAME']).'</option>';
        }
        // без класса awz-editor-input: значение уходит отдельно (fd.append("section")), не как параметр блока
        return '<div class="awz-field"><label>Раздел</label>'
            .'<select class="awz-editor-select" id="awzSection">'.$options.'</select></div>';
    }

    /**
     * Версии блока: список снимков (новые сверху) с кнопками отката.
     * Откат — отдельное право (правило ItemRollback / общее право роли MODULE_ITEM_ROLLBACK);
     * без права список читается, кнопки скрыты.
     */
    protected function buildVersionsHtml(Item $item): string
    {
        $versions = \Awz\Editor\Versions::getList($item->getId());
        $canRollback = $item->canRollback();
        $html = '<div class="awz-versions"><div class="awz-versions-head"><b>Версии блока</b>'
            .'<span class="awz-versions-cnt">'.count($versions).'</span>'
            .($canRollback ? '' : ' <span class="awz-versions-ro">(право отката не выдано)</span>')
            .'</div>';
        if (!$versions) {
            $html .= '<div class="awz-versions-empty">Версий пока нет — они появятся после изменений блока.</div></div>';
            return $html;
        }
        $html .= '<div class="awz-versions-list">';
        foreach ($versions as $ver) {
            $date = (string)$ver['date'] !== '' ? FormatDate('d.m.Y H:i:s', strtotime((string)$ver['date']) ?: time()) : '';
            $html .= '<div class="awz-versions-row" data-version-id="'.(int)$ver['id'].'">'
                .'<span class="awz-versions-num">#'.(int)$ver['num'].'</span>'
                .'<span class="awz-versions-date">'.htmlspecialcharsbx($date).'</span>'
                .'<span class="awz-versions-user">'.htmlspecialcharsbx((string)$ver['user']).'</span>'
                .($ver['comment'] !== '' ? '<span class="awz-versions-comment">'.htmlspecialcharsbx((string)$ver['comment']).'</span>' : '')
                .($canRollback
                    ? '<button type="button" class="awz-btn awz-ver-restore" data-version-id="'.(int)$ver['id'].'" title="Откатить блок к этой версии (текущее состояние сохранится как новая версия)">Откатить</button>'
                    : '')
                .'</div>';
        }
        $html .= '</div></div>';
        return $html;
    }

    /** Пролог для голого iframe: ядро BX + стандартный загрузчик FileInput, детерминированно */
    protected function buildPrologScripts(bool $withEditorAssets = false): string
    {
        // 1) базовые языковые сообщения сразу после ядра: их читают core_window/core_fileinput при загрузке
        $msg = '<script type="text/javascript">'
            .'(function(){'
            .'  if (window.BX && typeof BX.message === "function") BX.message({'
            .'    LANGUAGE_ID: '.\Bitrix\Main\Web\Json::encode(\Bitrix\Main\Context::getCurrent()->getLanguage()).','
            .'    bitrix_sessid: '.\Bitrix\Main\Web\Json::encode(bitrix_sessid()).','
            .'    SESSID: '.\Bitrix\Main\Web\Json::encode(bitrix_sessid()).','
            .'    USER_ID: '.\Bitrix\Main\Web\Json::encode((string)(int)\Bitrix\Main\Engine\CurrentUser::get()->getId()).','
            .'    JS_CORE_WINDOW_SAVE: "Сохранить",'
            .'    JS_CORE_WINDOW_CANCEL: "Отменить",'
            .'    JS_CORE_WINDOW_CLOSE: "Закрыть",'
            .'    JS_CORE_WINDOW_AUTH: "Авторизация",'
            .'    JS_CORE_WINDOW_EXPAND: "Развернуть",'
            .'    JS_CORE_WINDOW_NARROW: "Свернуть",'
            .'    JS_CORE_WINDOW_LOADING: "Загрузка...",'
            .'    phpUploadMaxFilesize: '.\Bitrix\Main\Web\Json::encode(
                (string)(ini_get('upload_max_filesize') ?: '')
            ).','
            .'});'
            .'})();'
            .'</script>';
        // 2) расширения ядра через Init(bReturn=true) - теги для прямого вывода
        // (Asset в ajax-контроллере не рендерится, Extension::load() здесь не работает)
        // ВАЖНО: HTML формы (FileInput::show()) уже вызвал CJSCore::Init(['fileinput']) и
        // помечает 'uploader' как загруженный - поэтому Init(['uploader']) здесь пуст
        // (BX.Uploader не появляется в странице, FileInput падает на Hash/getInstance).
        // Поэтому скрипты загрузчика выводим явными тегами ниже (блок $must).
        // md5 обязателен: BX.md5.Hash используется в core_fileinput
        $init = '';
        try {
            $init = (string)\CJSCore::Init(
                ['core', 'ajax', 'window', 'popup', 'dd', 'uploader', 'canvas', 'md5', 'fileinput'],
                true
            );
        } catch (\Throwable $e) {}
        // 3) если Init не выдал core (в ajax-контексте 'core' уже помечен загруженным) -
        // ядро должно идти ПЕРВЫМ, до остальных тегов
        $head = '';
        if ($init === '' || (mb_stripos($init, 'core.min.js') === false && mb_stripos($init, 'core.js?') === false && mb_stripos($init, 'core.js"') === false)) {
            $head .= '<script type="text/javascript" src="/bitrix/js/main/core/core.min.js"></script>';
        }
        $head .= $msg.$init;
        // 4) страховка: чего Init не выдал - явные теги (пути проверены на домене)
        $must = [
            '/bitrix/js/main/core/core.min.js',
            '/bitrix/js/main/core/core_ajax.min.js',
            '/bitrix/js/main/core/core_window.min.js',
            '/bitrix/js/main/core/core_popup.min.js',
            '/bitrix/js/main/core/core_dd.min.js',
            '/bitrix/js/main/core/core_canvas.min.js',
            '/bitrix/js/main/core/core_uploader/common.min.js',
            '/bitrix/js/main/core/core_uploader/queue.min.js',
            '/bitrix/js/main/core/core_uploader/file.min.js',
            '/bitrix/js/main/core/core_uploader/uploader.min.js',
            '/bitrix/js/main/core/core_fileinput.min.js',
        ];
        foreach ($must as $src) {
            // дедуп по имени: для uploader-файлов (common/queue/file/uploader) имя basename
            // у всех разное, а вот core.min.js уже мог быть в $init - его не дублируем
            $needle = basename($src);
            if (mb_stripos($head, $needle) !== false) continue;
            $head .= '<script type="text/javascript" src="'.$src.'"></script>';
        }
        // 4.1) сообщения загрузчика: phpMaxFileUploads / phpPostMaxSize / phpUploadMaxFilesize /
        // bxImageExtensions / lang uploader - читает BX.Uploader и FileInput (без них upload не работает)
        $head .= '<script type="text/javascript">(window.BX||top.BX).message('.json_encode([
            'phpMaxFileUploads' => (string)ini_get('max_file_uploads'),
            'phpPostMaxSize' => \CUtil::Unformat(ini_get('post_max_size')),
            'phpUploadMaxFilesize' => \CUtil::Unformat(ini_get('upload_max_filesize')),
            'bxImageExtensions' => implode(',', (array)\CFile::GetImageExtensions()),
            'bxUploaderLog' => 'N',
            'FILE_BAD_SIZE' => 'Превышен максимальный размер загружаемого файла',
            'UPLOADER_UPLOADING_ERROR' => 'Ошибка загрузки.',
            'UPLOADER_UPLOADING_ERROR1' => 'Некорректный ответ сервера.',
            'UPLOADER_UPLOADING_ERROR2' => 'Ошибка при загрузке файла. Проверьте права на доступ к файлу.',
            'UPLOADER_UPLOADING_ERROR3' => 'Файл не загружен.',
            'UPLOADER_UPLOADING_ERROR4' => 'Размер файла слишком велик.',
            'UPLOADER_UPLOADING_ERROR5' => 'Не удалось получить файл с сервера.',
            'UPLOADER_UPLOADING_ERROR6' => 'Не хватает места на сервере.',
            'UPLOADER_INPUT_IS_NOT_DEFINED' => 'Не указан файл для загрузки.',
            'UPLOADER_ACTION_URL_NOT_DEFINED' => 'Не задан путь для обработки данных.',
        ], JSON_UNESCAPED_UNICODE).');</script>';
        $head .= '<link href="/bitrix/js/main/core/css/core_fileinput.min.css" type="text/css" rel="stylesheet">';
        $head .= '<link href="/bitrix/js/main/core/css/core_window.css" type="text/css" rel="stylesheet">';
        // 5) стили кнопок/форм/иконок + загрузчик (BX.Uploader/BX.UploaderUtils) - теги для прямого вывода
        foreach (['ui.buttons', 'ui.forms', 'ui.icons'] as $ext) {
            try {
                $head .= (string)\Bitrix\Main\UI\Extension::getHtml($ext);
            } catch (\Throwable $e) {}
        }
        // 6) визуальный редактор (fileman): без его JS редактор описания не инициализируется
        try {
            \Bitrix\Main\Loader::includeModule('fileman');
        } catch (\Throwable $e) {}
        foreach (['html_editor', 'fileman'] as $ext) {
            try {
                $head .= (string)\Bitrix\Main\UI\Extension::getHtml($ext);
            } catch (\Throwable $e) {}
        }
        // 7) стили и скрипты редактора (панель «Стили» - .awz-sb/.awz-ctl из constructor.css,
        // виджеты panels.js/quick-variants.js): в iframe слайдера расширение не подключается
        // через CJSCore - выводим файлы напрямую (те же, что в ItemBase::sbAssets).
        // $withEditorAssets=false (формат editPage - его грузит штатный слайдер) - только
        // self-contained propPanel: там показывается вёрстка панели стилей и виджеты
        if ($withEditorAssets) {
            foreach (['/bitrix/css/awz.editor/constructor.css', '/bitrix/css/awz.editor/font.css'] as $href) {
                if (strpos($head, $href) !== false) continue;
                $head .= '<link href="'.$href.'" type="text/css" rel="stylesheet">';
            }
            foreach (['/bitrix/js/awz.editor/.default/panels.js', '/bitrix/js/awz.editor/.default/quick-variants.js'] as $src) {
                $needle = basename($src);
                if (strpos($head, $needle) !== false) continue;
                $head .= '<script type="text/javascript" src="'.$src.'"></script>';
            }
        }
        return $head;
    }

    /**
     * Режим «Все стили» (скрыть остальное): в полной форме блока оставляем видимой
     * только панель стилей выбранного поля/блока, остальные поля — визуально скрыты.
     * ВАЖНО: скрытие только CSS (display:none), поля остаются в DOM и отдаются в
     * awzCollect/itemSave - иначе itemSave (replace PARAMS) обнулит остальные параметры.
     * Выбранное поле = $prop; '' / 'default' — набор общих параметров оформления блока.
     * Входный $formHtml размечен обёртками .awz-form-field[data-field-code].
     */
    protected function filterFormForProp(string $formHtml, string $prop): string
    {
        $prop = trim($prop);
        $isBlockProp = ($prop === '' || $prop === 'default');
        if ($isBlockProp) {
            // оформление блока: панель стилей блока рендерится ВНУТРИ поля BP,
            // а SB-группа (BLOCK_CLASS/BG/WRAP_CLASS/WRAP_BG) - один awz-sb-row,
            // поэтому оставляем BP и все поля SB-группы (сетка и прочее скрыты)
            $allow = ['BP', 'BLOCK_CLASS', 'BG', 'WRAP_CLASS', 'WRAP_BG'];
        } else {
            // выбранное поле - его поле и панель стилей; BP - переключатель устройств
            // (панель стилей поля рендерится внутри его awz-field-wrap)
            $allow = [$prop, 'BP'];
        }
        // каждый элемент формы - <div class="awz-form-field" data-field-code="CODE">...</div>
        $parts = preg_split('/(?=<div class="awz-form-field")/', $formHtml);
        if (!$parts) return $formHtml;
        $out = '';
        foreach ($parts as $part) {
            if ($part === '') continue;
            $code = '';
            if (preg_match('/data-field-code="([^"]+)"/', $part, $m)) {
                $code = $m[1];
            }
            if ($code === '' || in_array($code, $allow, true)) {
                // выбранное поле: панель стилей раскрыта сразу (как в propPanel было);
                // в оформлении блока (default) раскрывается панель BP (со всеми стилями блока)
                $openCode = $isBlockProp ? 'BP' : $prop;
                if ($code !== '' && $code === $openCode) {
                    $part = str_replace('<div class="awz-field-styles" style="display:none">', '<div class="awz-field-styles" style="display:block">', $part);
                    $part = str_replace('<a href="#" class="awz-field-styles-link">', '<a href="#" class="awz-field-styles-link active">', $part);
                }
                $out .= $part;
            } else {
                // визуально скрываем, но оставляем в DOM (значения уйдут в itemSave)
                $out .= preg_replace('/^(<div class="awz-form-field")/', '$1 style="display:none"', $part, 1);
            }
        }
        return $out;
    }

    /** Полный HTML страницы (стили + форма + версии + JS сохранения) */
    protected function buildPageHtml(int $id, string $name, string $formHtml, string $rightsHtml, string $error, string $typeTitle = '', string $typeClass = '', string $topHtml = '', string $sectionHtml = '', string $usageHtml = '', string $versionsHtml = '', string $nameFieldHtml = '', string $propMsg = '', bool $propMode = false, string $prop = 'default', bool $hideRest = false): string
    {
        // лого редактора (svg-файл из css модуля)

        $formHtmlOut = $formHtml;
        if ($hideRest && $formHtml !== '') {
            $formHtmlOut = $this->filterFormForProp($formHtml, $prop);
        }
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>'.htmlspecialcharsbx($name ?: 'Блок').'</title>'
            .'<style>'
            .'.awz-editor-logo{background:url("/bitrix/css/awz.editor/logo-v9.svg") no-repeat center/contain;display:inline-block;flex:0 0 auto}'
            .'body{font-family:-apple-system,Segoe UI,Arial,sans-serif;font-size:14px;margin:0;padding:24px;color:#222}'
            .'.awz-type{margin-bottom:2px;color:#8a93a0;font-size:11px;text-transform:uppercase;letter-spacing:.6px}'
            .'.awz-type-class{color:#98a1ad;font-size:11px}'
            .'.awz-head{display:flex;gap:24px;align-items:center;margin-bottom:4px}'
            .'.awz-head .awz-editor-logo{width:100px;height:52px;margin-left:-6px}'
            .'.awz-head-info{flex:0 0 auto}'
            .'.awz-head-side{flex:0 0 auto}'
            .'.awz-head-usage{margin-left:auto;font-size:12px;color:#555;white-space:nowrap}'
            .'.awz-head-side .awz-sb{margin:0}'
            .'.awz-head-side .awz-sb-label{margin-bottom:2px}'
            .'.awz-field{margin-bottom:16px}.awz-field label,.awz-field-head label{display:block;margin-bottom:6px;color:#222;font-weight:700}'
            .'.awz-field-head{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:6px}'
            .'.awz-field-styles-links{display:inline-flex;gap:10px;white-space:nowrap;margin-left:12px}'
            .'.awz-field-styles-link,.awz-field-styles-copy,.awz-field-styles-paste{font-size:11px;color:#2f6db5;cursor:pointer;text-decoration:none;opacity:.85}'
            .'.awz-field-styles-copy:hover,.awz-field-styles-paste:hover,.awz-field-styles-link:hover{text-decoration:underline;opacity:1}'
            .'.awz-field-styles-link.active{color:#c00}'
            .'#awzEditForm > .awz-field-wrap:not(:first-child),#awzEditForm > .awz-field:not(:first-child){border-top:1px solid #2f6db5;margin-top:16px;padding-top:16px}'
            .'.awz-form-sep{display:flex;align-items:center;gap:12px;margin:20px 0 12px;color:#98a1ad;font-size:11px;text-transform:uppercase;letter-spacing:.6px;white-space:nowrap}'
            .'.awz-form-sep:before,.awz-form-sep:after{content:"";flex:1;border-top:1px solid #e2e7ee}'
            .'.awz-editor-input{width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #d5dbe3;border-radius:4px;font:inherit}'
            .'.awz-editor-select{width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #d5dbe3;border-radius:4px;font:inherit;background:#fff}'
            .'.bxhtmled-iframe-cnt,.bxhtmled-textarea-cnt{height:370px !important;box-sizing:border-box}'
            .'.bxhtmled-container{width:100% !important;max-width:100% !important;table-layout:fixed}'
            .'.bxhtmled-editor-cnt{width:100% !important}'
            .'.bxhtmled-editor-cnt iframe{width:100% !important;display:block}'
            .'.bxhtmled-code-view{display:none !important}'
            .'.bxhtmled-iframe-cnt{background:#fff;border:1px solid #d5dbe3;border-radius:4px;overflow:hidden}'
            .'.bxhtmled-container{width:100%;box-sizing:border-box}'
            .'.bxhtmled-bar{position:relative}'
            .'.bxhtmled-area-btns{position:relative}'
            .'textarea.awz-editor-input{min-height:140px;resize:vertical}'
            .'.awz-rights{margin:16px 0;padding:12px;background:#f4f6f9;border-radius:6px}'
            .'.awz-rights>b{display:block;margin-bottom:8px;color:#222}'
            .'.awz-rights .awz-rights-table{border:1px solid #dbe2ea;border-radius:6px;overflow-x:auto;background:#fff}'
            .'.awz-rights .awz-rights-head,.awz-rights .awz-rights-row{display:grid;grid-template-columns:minmax(150px,1fr) minmax(120px,140px) minmax(150px,170px) minmax(110px,130px) minmax(120px,140px);align-items:center;column-gap:16px;padding:8px 12px;min-width:780px;box-sizing:border-box}'
            .'.awz-rights .awz-rights-head{background:#e9eef5;border-bottom:1px solid #dbe2ea;font-size:11px;font-weight:700;color:#5a6676;text-transform:uppercase;letter-spacing:.5px}'
            .'.awz-rights .awz-rights-row{border-bottom:1px solid #eef2f6;margin:0}'
            .'.awz-rights .awz-rights-row:last-child{border-bottom:0}'
            .'.awz-rights .awz-rights-role{font-weight:600;color:#222;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            .'.awz-rights .awz-rights-head .awz-rights-role{color:#5a6676;font-weight:700}'
            .'.awz-rights .awz-rights-col{white-space:nowrap}'
            .'.awz-rights .awz-rights-switch{display:inline-flex;align-items:center;gap:7px;justify-self:start;margin:0;padding:0;min-height:0;cursor:pointer}'
            .'.awz-rights .awz-rights-switch .form-check-input{appearance:none;-webkit-appearance:none;box-sizing:border-box;flex:0 0 auto;float:none;width:34px;height:18px;margin:0;padding:0;border:0;border-radius:9px;background-color:#aeb8c4;background-image:radial-gradient(circle,#fff 0,#fff 5.5px,transparent 6px);background-repeat:no-repeat;background-size:14px 14px;background-position:2px center;cursor:pointer;opacity:1;transition:background-color .15s,background-position .15s}'
            .'.awz-rights .awz-rights-switch .form-check-input:checked{background-color:#2f6db5;background-position:calc(100% - 2px) center}'
            .'.awz-rights .awz-rights-switch .form-check-input:focus{outline:0;box-shadow:0 0 0 2px rgba(47,109,181,.25)}'
            .'.awz-rights .awz-rights-switch .form-check-input:disabled{cursor:default;opacity:.5}'
            .'.awz-rights .awz-rights-switch .form-check-label{margin:0;padding:0;color:#333;font-size:13px;line-height:1.2;cursor:pointer;user-select:none}'
            .'.awz-rights .awz-rights-switch .form-check-input:disabled + .form-check-label{cursor:default;color:#8a93a0}'
            .'.awz-versions{margin:16px 0;padding:12px;background:#f4f6f9;border-radius:6px}'
            .'.awz-versions-head{display:flex;align-items:baseline;gap:8px;margin-bottom:8px;color:#222}'
            .'.awz-versions-cnt{font-size:11px;color:#8a93a0}'
            .'.awz-versions-ro,.awz-versions-empty{font-size:12px;color:#8a93a0}'
            .'.awz-versions-list{border:1px solid #dbe2ea;border-radius:6px;background:#fff;overflow-x:auto}'
            .'.awz-versions-row{display:flex;align-items:center;gap:14px;padding:7px 12px;border-bottom:1px solid #eef2f6;font-size:12px}'
            .'.awz-versions-row:last-child{border-bottom:0}'
            .'.awz-versions-num{color:#2f6db5;font-weight:700;flex:0 0 auto}'
            .'.awz-versions-date{color:#333;flex:0 0 auto;white-space:nowrap}'
            .'.awz-versions-user{color:#5a6676;flex:0 0 auto;white-space:nowrap}'
            .'.awz-versions-comment{color:#98a1ad;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
            .'.awz-versions-row .awz-btn{margin-left:auto;padding:5px 14px;font-size:12px;flex:0 0 auto}'
            .'.awz-ver-preview{margin:12px 0;padding:12px;border:2px solid #c00;border-radius:6px;background:#fff8f8}'
            .'.awz-ver-preview-head{display:flex;align-items:center;gap:10px;margin-bottom:8px;color:#c00;flex-wrap:wrap}'
            .'.awz-ver-preview-head b{font-size:15px}'
            .'.awz-ver-preview-ver{color:#555;font-size:12px;flex:1}'
            .'.awz-ver-preview-head .awz-ver-confirm{background:#c00;color:#fff}'
            .'.awz-ver-preview-head .awz-ver-confirm:disabled{opacity:.6;cursor:default}'
            .'.awz-ver-preview-msg{font-size:13px;color:#333;margin-bottom:8px}'
            .'.awz-ver-preview-body{border:1px dashed #c00;border-radius:4px;padding:8px;background:#fff;min-height:60px;overflow:auto}'
            .'.awz-ver-preview-body .awz-editor-block{position:relative;min-height:40px}'
            .'.awz-prop-msg{display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin:0 0 16px;padding:10px 14px;background:#f4f7fc;border:1px solid #d5dfef;border-radius:6px;font-size:13px;color:#333}'
            .'.awz-prop-msg-text{flex:1;min-width:220px;line-height:1.4}'
            .'.awz-prop-msg-actions{flex:0 0 auto}'
            .'.awz-prop-full-link,.awz-prop-only-link{display:inline-block;padding:6px 14px;border-radius:4px;font-size:12px;text-decoration:none;cursor:pointer;white-space:nowrap}'
            .'.awz-prop-full-link{background:#2f6db5;color:#fff}.awz-prop-full-link:hover{background:#245a96}'
            .'.awz-prop-only-link{background:#e9edf2;color:#333}.awz-prop-only-link:hover{background:#dee4ec}'
            .'.awz-error{color:#c00;padding:12px}'
            .'.awz-btns{margin-top:24px;display:flex;gap:12px}'
            .'.awz-btn{padding:9px 26px;border:0;border-radius:4px;font:inherit;cursor:pointer}'
            .'.awz-btn-ok{background:#2f6db5;color:#fff}.awz-btn-cancel{background:#e9edf2;color:#333}'
            .'.awz-admin-link{margin-left:auto;align-self:center;font-size:13px;color:#2f6db5;text-decoration:none}'
            .'.awz-admin-link:hover{text-decoration:underline}'
            .Item::getPreviewFieldCss()
            .'</style>'
            .$this->buildPrologScripts($propMode)
            .'</head><body>';
        if ($error !== '') {
            $html .= '<div class="awz-error">'.htmlspecialcharsbx($error).'</div>';
        } else {
            // шапка в две колонки: слева тип блока, справа - системные виджеты блока
            $headInfo = '';
            if ($typeTitle !== '') {
                $headInfo = '<div class="awz-type">Тип блока: '.htmlspecialcharsbx(mb_strtoupper($typeTitle)).'</div>'
                    .'<div class="awz-type-class">'.htmlspecialcharsbx($typeClass).'</div>';
            }
            $html .= '<div class="awz-head">'
                .'<div class="awz-editor-logo" title="AWZ редактор"></div>'
                .'<div class="awz-head-info">'.$headInfo.'</div>'
                .'<div class="awz-head-side">'.$topHtml.'</div>'
                .($usageHtml !== '' ? '<div class="awz-head-usage">Используется раз: <b>'.$usageHtml.'</b></div>' : '')
                .'</div>'
                .($propMsg !== '' ? $propMsg : '')
                .'<form onsubmit="return false;" id="awzEditForm">'
                .($nameFieldHtml !== '' ? $nameFieldHtml
                    : '<div class="awz-field"><label>Название</label>'
                    .'<input type="text" class="awz-editor-input" id="awzName" value="'.htmlspecialcharsbx($name).'"></div>')
                .$sectionHtml
                .$formHtmlOut
                .$rightsHtml
                .$versionsHtml
                .'<div class="awz-btns">'
                .'<button type="button" class="awz-btn awz-btn-ok" id="awzSave">OK</button>'
                .'<button type="button" class="awz-btn awz-btn-cancel" id="awzCancel">Отмена</button>'
                .($id > 0 ? '<a class="awz-admin-link" target="_blank" href="/bitrix/admin/iblock_element_edit.php?ID='.$id.'&IBLOCK_ID='.(int)\Awz\Editor\Iblock::getIblockId().'&active_tab=edit&lang=ru">Редактировать в админ-панели</a>' : '')
                .'</div></form>'
                .$this->buildPageScript($id, $name, $propMode, $prop);
        }
        $html .= '</body></html>';
        return $html;
    }

    /** JS страницы: сбор полей, сохранение itemSave/rightsSave, откат версии, закрытие слайдера */
    protected function buildPageScript(int $id, string $name, bool $propMode = false, string $prop = 'default'): string
    {
        $sessid = bitrix_sessid();
        return '<script>'
            .'window.awzId = '.(int)$id.';'
            .'window.awzSessid = '.\Bitrix\Main\Web\Json::encode($sessid).';'
            .'window.awzName = '.\Bitrix\Main\Web\Json::encode($name).';'
            .'window.awzPropMode = '.($propMode ? 'true' : 'false').';'
            .'window.awzProp = '.\Bitrix\Main\Web\Json::encode($prop).';'
            // откат версии блока: СНАЧАЛА предпросмотр (versionPreview + рендер снимка без записи),
            // потом подтверждение (versionRestore)
            .'document.addEventListener("click", function(e){'
            .'  var b = e.target && e.target.closest ? e.target.closest(".awz-ver-restore") : null;'
            .'  if (!b) return;'
            .'  e.preventDefault();'
            .'  var versionId = b.getAttribute("data-version-id");'
            .'  openVerPreview(versionId, b);'
            .'});'
            .'function openVerPreview(versionId, btn){'
            .'  var box = document.getElementById("awzVerPreview");'
            .'  if (!box) return;'
            .'  if (btn) btn.disabled = true;'
            .'  var fd = new FormData();'
            .'  fd.append("sessid", window.awzSessid);'
            .'  fd.append("versionId", versionId);'
            .'  awzPost("versionPreview", fd).then(function(res){'
            .'    if (btn) btn.disabled = false;'
            .'    if (res.status !== "success" || !res.data){ alert((res.errors||[]).map(function(e){return e.message;}).join("\\n") || "Preview error"); return; }'
            .'    var d = res.data;'
            .'    var v = d.version || {};'
            .'    document.getElementById("awzVerPreviewVer").innerHTML = "Версия <b>#" + parseInt(v.num, 10) + "</b>"'
            .'      + (v.date ? " от " + escVerHtml((v.date || "").replace("T", " ")) : "")'
            .'      + (v.user ? ", автор: " + escVerHtml(v.user) : "")'
            .'      + (v.comment ? ", комментарий: «" + escVerHtml(v.comment) + "»" : "");'
            .'    document.getElementById("awzVerPreviewMsg").innerHTML = "Ниже — как блок будет выглядеть после отката. "'
            .'      + (v.name ? "Название: «" + escVerHtml(v.name) + "». " : "")'
            .'      + "Данные не изменятся, пока вы не нажмёте «Подтвердить откат». Текущее состояние сохранится как новая версия."'
            .'      + (d.exists === false ? " Исходный блок не найден и будет пересоздан из снимка." : "");'
            .'    var body = document.getElementById("awzVerPreviewBody");'
            .'    body.innerHTML = d.html || "<div style=\\"padding:12px;color:#8a93a0\\">Не удалось отрендерить блок из снимка</div>";'
            .'    box.setAttribute("data-version-id", versionId);'
            .'    box.style.display = "block";'
            .'    try { box.scrollIntoView({behavior: "smooth", block: "center"}); } catch(e2) { box.scrollIntoView(); }'
            .'  }).catch(function(){ if (btn) btn.disabled = false; alert("Ошибка запроса версии"); });'
            .'}'
            .'function escVerHtml(s){ var m = {"&":"&amp;","<":"&lt;",">":"&gt;","\\"":"&quot;"}; return String(s == null ? "" : s).replace(/[&<>"]/g, function(c){ return m[c]; }); }'
            .'var verCancel = document.getElementById("awzVerCancel");'
            .'if (verCancel) verCancel.addEventListener("click", function(){'
            .'  var box = document.getElementById("awzVerPreview");'
            .'  if (box) box.style.display = "none";'
            .'});'
            .'var verConfirm = document.getElementById("awzVerConfirm");'
            .'if (verConfirm) verConfirm.addEventListener("click", function(){'
            .'  var box = document.getElementById("awzVerPreview");'
            .'  var versionId = box ? box.getAttribute("data-version-id") : "";'
            .'  if (!versionId) return;'
            .'  verConfirm.disabled = true; verConfirm.textContent = "Откат…";'
            .'  var fd = new FormData();'
            .'  fd.append("sessid", window.awzSessid);'
            .'  fd.append("versionId", versionId);'
            .'  awzPost("versionRestore", fd).then(function(res){'
            .'    if (res.status !== "success"){ alert((res.errors||[]).map(function(e){return e.message;}).join("\\n") || "Restore error"); verConfirm.disabled = false; verConfirm.textContent = "Подтвердить откат"; return; }'
            .'    try {'
            .'      var restoredId = (res.data && res.data.item_id) || window.awzId;'
            .'      window.top.document.dispatchEvent(new CustomEvent("awz-editor:block-saved", {detail: {id: restoredId}}));'
            .'    } catch(e) {}'
            .'    window.location.reload();'
            .'  }).catch(function(){ verConfirm.disabled = false; verConfirm.textContent = "Подтвердить откат"; });'
            .'});'
            .'function awzEditorFix(){'
            .'  if (!window.BXHtmlEditor || !BXHtmlEditor.editors) return;'
            .'  Object.keys(BXHtmlEditor.editors).forEach(function(k){'
            .'    var ed = BXHtmlEditor.editors[k];'
            .'    var root = (ed && ed.pEditor && (ed.pEditor.pEditorContainer || ed.pEditor.oTable)) || null;'
            .'    if (root){ root.style.width = "100%"; var tbl = (root.tagName === "TABLE") ? root : root.querySelector("table"); if (tbl) tbl.style.width = "100%"; }'
            .'    var cv = document.querySelector(".bxhtmled-code-view");'
            .'    if (cv) cv.style.display = "none";'
            .'    document.querySelectorAll(".bxhtmled-container, .bxhtmled-editor-cnt, .bxhtmled-editor-cnt iframe").forEach(function(n){ n.style.width = "100%"; });'
            .'  });'
            .'}'
            .'window.setTimeout(awzEditorFix, 400); window.setTimeout(awzEditorFix, 1200);'
            .'function awzCollect(){'
            .'  var params = {};'
            .'  document.querySelectorAll(".awz-editor-input").forEach(function(inp){'
            .'    params[inp.getAttribute("data-field")] = (inp.type === "checkbox") ? (inp.checked ? "Y" : "") : inp.value;'
            .'  });'
            .'  document.querySelectorAll(".awz-lhe-id").forEach(function(marker){'
            .'    var code = marker.getAttribute("data-field");'
            .'    var edId = marker.getAttribute("data-editor");'
            // CHTMLEditor: контент берется из BXHtmlEditor.editors[id]
            .'    var ned = (window.BXHtmlEditor && window.BXHtmlEditor.editors) ? window.BXHtmlEditor.editors[edId] : null;'
            .'    if (ned && ned.GetContent) { params[code] = ned.GetContent(); return; }'
            // фолбэк: CLightHTMLEditor (window[<id>].Save()) или textarea от редактора
            .'    var editor = window[edId];'
            .'    if (editor && editor.Save){ try { editor.Save(); } catch(e) {} }'
            .'    var ta = document.getElementsByName("params[" + code + "]")[0];'
            .'    if (ta) params[code] = ta.value;'
            .'  });'
            .'  var access = {};'
            .'  document.querySelectorAll(".awz-rights-row").forEach(function(row){'
            .'    var role = row.getAttribute("data-role");'
            .'    var isGuestRow = row.classList.contains("awz-rights-row-guest");'
            .'    access[role] = {};'
            .'    row.querySelectorAll(".awz-editor-right").forEach(function(chk){'
            .'      var r = chk.getAttribute("data-right");'
            // роль «Гость»: выключенный просмотр сохраняем как явное "N" (иначе
            // сработал бы глобальный просмотр роли), остальные права - пусто
            .'      var v = chk.checked ? "Y" : (isGuestRow && r === "view" ? "N" : "");'
            .'      access[role][r] = v;'
            .'    });'
            .'  });'
            // ITEMS[<fileId>][TITLE|TEXT]: PHP не парсит вложенные скобки в ключах -
            // сворачиваем в один JSON-параметр params[ITEMS]
            .'  var items = {};'
            .'  Object.keys(params).forEach(function(k){'
            .'    var m = k.match(/^ITEMS\\[(\\d+)\\]\\[(TITLE|TEXT)\\]$/);'
            .'    if (!m) return;'
            .'    items[m[1]] = items[m[1]] || {};'
            .'    items[m[1]][m[2]] = params[k];'
            .'    delete params[k];'
            .'  });'
            .'  if (Object.keys(items).length) params.ITEMS = JSON.stringify(items);'
            // свои параметры компонента (строки .awz-cp-row) - в один JSON-параметр CUSTOM_PARAMS
            .'  if (document.querySelector(".awz-cp-wrap")) {'
            .'    var cps = [];'
            .'    document.querySelectorAll(".awz-cp-row").forEach(function(r){'
            .'      var nI = r.querySelector(".awz-cp-name"), vI = r.querySelector(".awz-cp-val");'
            .'      if (!nI || !vI) return;'
            .'      var n = nI.value.trim();'
            .'      if (n === "") return;'
            .'      cps.push({NAME: n, VALUE: vI.value});'
            .'    });'
            .'    params.CUSTOM_PARAMS = JSON.stringify(cps);'
            .'  }'
            // стандартные параметры компонента SP[<code>] - PHP не парсит такие ключи,
            // сворачиваем в один JSON-параметр params[SP]
            .'  if (document.querySelector(".awz-sp-wrap")) {'
            .'    var sp = {};'
            .'    Object.keys(params).forEach(function(k){'
            .'      var m = k.match(/^SP\\[([^\\]]+)\\]$/);'
            .'      if (!m) return;'
            .'      sp[m[1]] = params[k];'
            .'      delete params[k];'
            .'    });'
            .'    params.SP = JSON.stringify(sp);'
            .'  }'
            .'  return {params: params, access: access};'
            .'}'
            .'function awzClose(){'
            .'  try { window.top.BX.SidePanel.Instance.close(); } catch(e) {}'
            .'}'
            .'function awzPost(action, fd){'
            .'  return fetch("/bitrix/services/main/ajax.php?action=awz:editor.api.editor." + action, {method: "POST", body: fd, credentials: "same-origin"})'
            .'    .then(function(r){ return r.json(); });'
            .'}'
            // свои параметры компонента: добавление/удаление строк (делегирование, один обработчик на страницу)
            .'if (!window.awzCpInit) { window.awzCpInit = 1;'
            .'  document.addEventListener("click", function(e){'
            .'    var t = e.target && e.target.closest ? e.target.closest(".awz-cp-add,.awz-cp-del") : null;'
            .'    if (!t) return;'
            .'    var wrap = t.closest(".awz-cp-wrap");'
            .'    if (!wrap) return;'
            .'    if (t.classList.contains("awz-cp-add")) {'
            .'      var d = document.createElement("div");'
            .'      d.className = "awz-cp-row awz-edt-d-flex awz-edt-gap-2 awz-edt-align-items-center awz-edt-mb-2";'
            .'      d.innerHTML = \'<input type="text" class="awz-cp-name awz-editor-input" placeholder="Код параметра" style="flex:0 0 40%"><input type="text" class="awz-cp-val awz-editor-input" placeholder="Значение" style="flex:1"><button type="button" class="awz-edt-btn awz-edt-btn-sm awz-edt-btn-outline-danger awz-cp-del" title="Удалить">&times;</button>\';'
            .'      wrap.insertBefore(d, wrap.querySelector(".awz-cp-actions"));'
            .'    } else {'
            .'      var row = t.closest(".awz-cp-row");'
            .'      if (row) {'
            .'        if (wrap.querySelectorAll(".awz-cp-row").length > 1) { row.remove(); }'
            .'        else { row.querySelectorAll("input").forEach(function(i){ i.value = ""; }); }'
            .'      }'
            .'    }'
            .'  });'
            .'}'
            .'document.getElementById("awzSave").addEventListener("click", function(){'
            // режим панели стилей: сохраняем только параметры (без названия/раздела/прав),
            // после сохранения обновляем блок в родителе и остаёмся в панели стилей
            .'  var propMode = !!(window.awzPropMode);'
            .'  var data = awzCollect();'
            // мультизагрузчик FileInput создает дескрипторы файлов с одинаковыми ключами
            // file[CODE][name|type|tmp_name|size] - раскладываем по слотам file[CODE][<slot>][...]
            .'  var slot = {};'
            .'  document.querySelectorAll(\'input[name^="file["]\').forEach(function(inp){'
            .'    var m = inp.name.match(/^file\\[([^\\]]+)\\]\\[(name|type|tmp_name|size)\\]$/);'
            .'    if (!m) return;'
            .'    var code = m[1], key = m[2];'
            .'    slot[code] = slot[code] || 0;'
            .'    if (key === "name") slot[code]++;'
            .'    inp.name = "file[" + code + "][" + slot[code] + "][" + key + "]";'
            .'  });'
            .'  var fd = new FormData();'
            .'  fd.append("sessid", window.awzSessid);'
            .'  fd.append("id", window.awzId);'
            .'  var nameEl = document.getElementById("awzName");'
            .'  fd.append("name", nameEl ? nameEl.value : (window.awzName || ""));'
            .'  var secEl = document.getElementById("awzSection");'
            .'  if (secEl) fd.append("section", secEl.value);'
            .'  Object.keys(data.params).forEach(function(k){ fd.append("params["+k+"]", data.params[k]); });'
            .'  document.querySelectorAll(\'input[type="file"][name^="file["]\').forEach(function(inp){'
            .'    if (inp.files && inp.files[0]) fd.append(inp.name, inp.files[0]);'
            .'  });'
            // значения FileInput (токен uploader после ajax-загрузки) - скрытые инпуты file[CODE]
            .'  document.querySelectorAll(\'input[name^="file["]\').forEach(function(inp){'
            .'    if (inp.type !== "file" && inp.value && !(inp.type === "checkbox" && !inp.checked)) fd.append(inp.name, inp.value);'
            .'  });'
            // своя кнопка удаления файла: флаг file_del[CODE]=Y
            .'  document.querySelectorAll(\'input[name^="file_del["]\').forEach(function(inp){'
            .'    if (inp.value) fd.append(inp.name, inp.value);'
            .'  });'
            .'  awzPost("itemSave", fd)'
            .'    .then(function(res){'
            .'      if (res.status !== "success"){ alert((res.errors||[]).map(function(e){return e.message;}).join("\\n") || "Save error"); return null; }'
            .'      var fdr = new FormData();'
            .'      fdr.append("sessid", window.awzSessid);'
            .'      fdr.append("id", window.awzId);'
            .'      Object.keys(data.access).forEach(function(role){'
            .'        Object.keys(data.access[role]).forEach(function(r){'
            .'          fdr.append("access["+role+"]["+r+"]", data.access[role][r]);'
            .'        });'
            .'      });'
            .'      if (Object.keys(data.access).length) return awzPost("rightsSave", fdr);'
            .'    })'
            .'    .then(function(){'
            .'      try {'
            .'        window.top.document.dispatchEvent(new CustomEvent("awz-editor:block-saved", {detail: {id: window.awzId}}));'
            .'      } catch(e) {'
            .'        window.top.location.reload();'
            .'      }'
            // остаёмся в панели стилей: форма и так содержит только её контролы
            .'      if (!window.awzPropMode) awzClose();'
            .'    });'
            .'});'
            // кнопка «Полные настройки»: перезагружаем тот же слайдер со всеми настройками блока
            .'if (!window.awzPropLinkInit) { window.awzPropLinkInit = 1;'
            .'  document.addEventListener("click", function(e){'
            .'    var b = e.target && e.target.closest ? e.target.closest("[data-prop-full]") : null;'
            .'    if (!b) return;'
            .'    e.preventDefault();'
            .'    try { window.location.href = "/bitrix/services/main/ajax.php?action=awz%3Aeditor.api.editor.propPanel&id=" + encodeURIComponent(window.awzId) + "&prop=" + encodeURIComponent(window.awzProp || "default") + "&full=Y"; } catch(e2) {}'
            .'  });'
            .'}'
            // кнопка «Только стили»: возврат к панели стилей выбранного поля
            .'if (!window.awzPropOnlyInit) { window.awzPropOnlyInit = 1;'
            .'  document.addEventListener("click", function(e){'
            .'    var b = e.target && e.target.closest ? e.target.closest("[data-prop-only]") : null;'
            .'    if (!b) return;'
            .'    e.preventDefault();'
            .'    try { window.location.href = "/bitrix/services/main/ajax.php?action=awz%3Aeditor.api.editor.propPanel&id=" + encodeURIComponent(window.awzId) + "&prop=" + encodeURIComponent(window.awzProp || "default") + "&full=N"; } catch(e2) {}'
            .'  });'
            .'}'
            .'document.getElementById("awzCancel").addEventListener("click", function(){ awzClose(); });'
            // удаление файла: своя кнопка выставляет file_del[CODE]=Y и очищает скрытые инпуты file[CODE]
            .'if (!window.awzFileDelInit) { window.awzFileDelInit = 1;'
            .'  document.addEventListener("click", function(e){'
            .'    var b = e.target && e.target.closest ? e.target.closest(".awz-file-del-btn") : null;'
            .'    if (!b) return;'
            .'    e.preventDefault();'
            .'    var code = b.getAttribute("data-code") || "";'
            .'    var field = b.closest(".awz-field");'
            .'    if (!code || !field) return;'
            .'    var flag = field.querySelector(\'input[name="file_del[\' + code + \']"]\');'
            .'    if (flag) flag.value = "Y";'
            .'    field.querySelectorAll(\'input[name^="file[\' + code + \']"]\').forEach(function(inp){ inp.value = ""; });'
            .'    field.querySelectorAll(".awz-file-preview").forEach(function(n){ n.style.display = "none"; });'
            .'    b.textContent = "Файл будет удалён при сохранении";'
            .'    b.disabled = true;'
            .'  });'
            .'}'
            .'</script>';
    }
}
