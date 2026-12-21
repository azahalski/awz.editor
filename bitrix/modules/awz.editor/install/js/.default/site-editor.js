(function(){
'use strict';
var api = function(action, data){
    return BX.ajax.runAction('awz:editor.api.editor.' + action, {data: data || {}}).then(null, function(res){
        if (window.console && res && res.errors){
            var msg = res.errors.map(function(e){ return e && e.message ? e.message : ''; }).join('; ');
            console.error('awz.editor: ' + action + (msg ? ': ' + msg : ''), res.errors);
        }
        // BxPromise не адаптирует нативный Promise.reject - роняем цепочку через throw
        throw res;
    });
};

function apiErrorText(res, fallback){
    var errs = res && res.errors;
    if (errs && errs.length && errs[0] && errs[0].message) return errs[0].message;
    return fallback || 'Ошибка запроса';
}

function getPageId(){
    var cfg = window.awzEditorCfg || {};
    if (cfg.elementId) return parseInt(cfg.elementId, 10) || cfg.elementId;
    var el = document.querySelector('.awz-editor-page[data-page-id]');
    return el ? (parseInt(el.getAttribute('data-page-id'), 10) || 0) : 0;
}

    function getPageRoot(){
        return document.querySelector('.awz-editor-page') || document;
    }

    function getPageBlocks(){
    var page = document.querySelector('.awz-editor-page');
    var root = page || document;
    return Array.prototype.map.call(
        root.querySelectorAll('.awz-editor-block[data-block-id]'),
        function(n){ return parseInt(n.getAttribute('data-block-id'), 10); }
    ).filter(function(id){ return id > 0; });
}

function cfgFlag(key){
    var cfg = window.awzEditorCfg || {};
    return cfg[key] !== 'N';
}

function escHtml(s){
    return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){
        return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
    });
}

function pageIcon(name){
    var icons = {
        add: '<svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M8 2a.75.75 0 0 1 .75.75v4.5h4.5a.75.75 0 0 1 0 1.5h-4.5v4.5a.75.75 0 0 1-1.5 0v-4.5h-4.5a.75.75 0 0 1 0-1.5h4.5v-4.5A.75.75 0 0 1 8 2z"/></svg>',
        versions: '<svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M8 1.5a6.5 6.5 0 1 0 6.35 7.86.75.75 0 0 0-1.47-.3A5 5 0 1 1 8 3a4.98 4.98 0 0 1 3.4 1.35l-.9.9a.5.5 0 0 0 .35.85h2.4a.5.5 0 0 0 .5-.5V3.2a.5.5 0 0 0-.85-.35l-.72.72A6.48 6.48 0 0 0 8 1.5z"/><path d="M8.75 4.5a.75.75 0 0 0-1.5 0v3.5c0 .2.08.39.22.53l2 2a.75.75 0 0 0 1.06-1.06L8.75 7.69V4.5z"/></svg>',
        rights: '<svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M8 1.5 2.5 3.7v3.8c0 3.1 2.1 5.6 5.5 7 3.4-1.4 5.5-3.9 5.5-7V3.7L8 1.5zm0 1.6 4 1.6v2.8c0 2.4-1.5 4.4-4 5.6-2.5-1.2-4-3.2-4-5.6V4.7l4-1.6z"/><path d="M7.2 9.9 5.4 8.1l1.1-1.1.7.7 2.3-2.3 1.1 1.1-3.4 3.4z"/></svg>',
        grid: '<svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M1 2h14v2.5H1V2zm0 4.75h6.75v2.5H1v-2.5zm8.25 0H15v2.5H9.25v-2.5zM1 11.5h6.75V14H1v-2.5zm8.25 0H15V14H9.25v-2.5z"/></svg>',
        view: '<svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M8 3C4.5 3 1.7 5.1.5 8c1.2 2.9 4 5 7.5 5s6.3-2.1 7.5-5C14.3 5.1 11.5 3 8 3zm0 8.2A3.2 3.2 0 1 1 8 4.8a3.2 3.2 0 0 1 0 6.4zm0-5.2a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>'
    };
    return icons[name] || '';
}

/**
 * Переключатель ширины (эмуляция брейкпоинтов сетки Bootstrap 5):
 * ограничивает ширину body (на сайте) или контейнера редактора (в админке),
 * брейкпоинты awz-edt-* переопределяются на выбранную ширину.
 * Значение хранится в урле (?awzEdtW=768) — после перезагрузки ширина восстанавливается.
 */
var EDITOR_WIDTHS = [420, 576, 768, 992, 1200, 1400];
var EDITOR_WIDTH_PARAM = 'awzEdtW';
var editorWidthCss = null; // исходный текст utilities.css для генерации эмуляции

function getWidthParam(){
    var m = new RegExp('[?&]' + EDITOR_WIDTH_PARAM + '=(\\d+)').exec(window.location.search);
    var w = m ? parseInt(m[1], 10) : 0;
    return EDITOR_WIDTHS.indexOf(w) >= 0 ? w : 0;
}

function setUrlWidth(w){
    try {
        var url = new URL(window.location.href);
        if (w) {
            url.searchParams.set(EDITOR_WIDTH_PARAM, w);
        } else {
            url.searchParams.delete(EDITOR_WIDTH_PARAM);
        }
        window.history.replaceState(null, '', url.toString());
    } catch (e) {}
}

// режим просмотра страницы (?awzEdtView=1): сервер выводит страницу как для посетителя
var VIEW_MODE_PARAM = 'awzEdtView';

function isViewMode(){
    return /[?&]awzEdtView=(1|Y|y)(?:&|$)/.test(window.location.search);
}

// адрес страницы в нужном режиме: текущий URL +/ - параметр (awzEdtFrame в нём не сохраняется)
function buildModeUrl(param, on){
    try {
        var url = new URL(window.location.href);
        url.searchParams.delete(EDITOR_WIDTH_PARAM);
        url.searchParams.delete('awzEdtFrame');
        url.searchParams.delete('awzEdtRollback');
        url.searchParams.delete(VIEW_MODE_PARAM);
        if (on) {
            url.searchParams.set(param, on === true ? '1' : String(on));
        }
        url.hash = '';
        return url.toString();
    } catch (e) {
        return window.location.pathname + (on ? '?' + param + '=' + encodeURIComponent(on === true ? '1' : String(on)) : '');
    }
}

function isAdminPage(){
    return window.location.pathname.indexOf('/bitrix/admin/') === 0;
}

// страница открыта внутри iframe предпросмотра устройства (панель управления - в родителе)
function isFrameMode(){
    return /[?&]awzEdtFrame=1/.test(window.location.search);
}

// на сайте ограничиваем body, в админке (usertype в форме элемента) — контейнер редактора
function getWidthTarget(){
    return isAdminPage() ? document.querySelector('.awz-editor-page') : document.body;
}

function applyEditorWidth(w){
    // на сайте ширина эмулируется честно - через iframe с реальным viewport (работают все media-запросы сайта)
    if (!isAdminPage()){
        applyDeviceFrame(w);
        return;
    }
    var target = getWidthTarget();
    if (!target) return;
    if (w) {
        target.setAttribute('data-awz-w', String(w));
        // ширина холста = минимум (брейкпоинт) + 10px: компенсация скроллбара,
        // чтобы полезная ширина совпадала с реальным брейкпоинтом
        target.style.maxWidth = (w + 10) + 'px';
        target.style.marginLeft = 'auto';
        target.style.marginRight = 'auto';
        ensureWidthCss().then(function(text){
            applyWidthEmulStyle(text, w);
        }).catch(function(e){
            if (window.console) console.warn('awz.editor: width emul css not loaded', e);
        });
    } else {
        target.removeAttribute('data-awz-w');
        target.style.maxWidth = '';
        target.style.marginLeft = '';
        target.style.marginRight = '';
        applyWidthEmulStyle('', 0);
    }
}

// предпросмотр устройства: страница в iframe шириной W (реальный viewport => работают media-запросы сайта)
function applyDeviceFrame(w){
    var old = document.getElementById('awz-editor-device-overlay');
    if (old) old.remove();
    if (!w) return;
    var src;
    try {
        src = new URL(window.location.href);
    } catch (e) { return; }
    src.searchParams.delete(EDITOR_WIDTH_PARAM);
    src.searchParams.delete('awzEdtRollback');
    src.searchParams.set('awzEdtFrame', '1');
    var overlay = document.createElement('div');
    overlay.id = 'awz-editor-device-overlay';
    overlay.className = 'awz-editor-device-overlay';
    var wrap = document.createElement('div');
    wrap.className = 'awz-editor-device-wrap';
    // +15px компенсация скроллбара iframe: полезная ширина viewport = W
    wrap.style.width = (w + 15) + 'px';
    var bar = document.createElement('div');
    bar.className = 'awz-editor-device-bar';
    bar.innerHTML = '<span class="awz-editor-device-w">' + w + 'px</span>';
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'awz-editor-device-close';
    close.title = 'Закрыть предпросмотр';
    close.setAttribute('aria-label', 'Закрыть предпросмотр');
    close.innerHTML = '×';
    close.addEventListener('click', function(){
        applyDeviceFrame(0);
        setUrlWidth(0);
        setWidthBtnActive(0);
    });
    bar.appendChild(close);
    var frame = document.createElement('iframe');
    frame.src = src.toString();
    frame.title = 'Предпросмотр страницы ' + w + 'px';
    wrap.appendChild(bar);
    wrap.appendChild(frame);
    overlay.appendChild(wrap);
    document.body.appendChild(overlay);
}

// синхронизация списка ширины (в т.ч. после закрытия предпросмотра)
function setWidthBtnActive(w){
    var sel = document.querySelector('.awz-editor-width-select');
    if (sel) sel.value = String(w);
}

function ensureWidthCss(){
    if (editorWidthCss) return Promise.resolve(editorWidthCss);
    return fetch('/bitrix/css/awz.editor/utilities.css').then(function(res){
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.text();
    }).then(function(text){
        editorWidthCss = text;
        return text;
    });
}

// сбалансированное тело { ... } блока с позиции открывающей скобки
function extractBraceBlock(css, openPos){
    var depth = 0;
    for (var i = openPos; i < css.length; i++){
        var ch = css.charAt(i);
        if (ch === '{') depth++;
        else if (ch === '}') { depth--; if (depth === 0) break; }
    }
    return css.substring(openPos + 1, i);
}

/**
 * Генерация эмуляции: правила @media (min-width: Xpx) сетки awz-edt-*
 * при X <= W переписываются в область видимости [data-awz-w="W"]
 * (специфичность выше базовых правил, порядок — по возрастанию брейкпоинтов).
 */
function buildWidthEmul(rawCss, w){
    var css = rawCss.replace(/\/\*[\s\S]*?\*\//g, '');
    var blocks = {};
    var re = /@media[^{]*min-width:\s*(\d+)px[^{]*\{/g;
    var m;
    while ((m = re.exec(css)) !== null){
        var bp = parseInt(m[1], 10);
        blocks[bp] = (blocks[bp] || '') + extractBraceBlock(css, re.lastIndex - 1);
    }
    var parts = [];
    Object.keys(blocks).map(Number).sort(function(a, b){ return a - b; }).forEach(function(bp){
        if (bp > w) return;
        var rr = /([^{}]+)\{([^{}]*)\}/g;
        var r;
        while ((r = rr.exec(blocks[bp])) !== null){
            var sel = r[1].trim();
            var decls = r[2].trim();
            if (!sel || !decls) continue;
            parts.push(sel.split(',').map(function(s){
                s = s.trim();
                // utilities.css скоупится на .awz-editor-page: снимаем префикс,
                // т.к. в админке data-awz-w ставится на сам .awz-editor-page
                if (s.indexOf('.awz-editor-page ') === 0) s = s.slice('.awz-editor-page '.length);
                if (!s || s === '.awz-editor-page') return '';
                return '[data-awz-w="' + w + '"] ' + s;
            }).filter(Boolean).join(',') + '{' + decls + '}');
        }
    });
    return parts.join('\n');
}

function applyWidthEmulStyle(rawCss, w){
    var id = 'awz-editor-width-emul-style';
    var style = document.getElementById(id);
    if (!w){
        if (style && style.parentNode) style.parentNode.removeChild(style);
        return;
    }
    if (!style){
        style = document.createElement('style');
        style.id = id;
        document.head.appendChild(style);
    }
    style.textContent = buildWidthEmul(rawCss, w);
}

function buildWidthBar(){
    var current = getWidthParam();
    var bar = document.createElement('div');
    bar.className = 'awz-editor-width-bar';
    // одна кнопка-список вместо ряда кнопок
    var sel = document.createElement('select');
    sel.className = 'awz-editor-width-select';
    sel.title = 'Предпросмотр ширины';
    var options = [{w: 0, label: 'Авто'}].concat(EDITOR_WIDTHS.map(function(w){
        return {w: w, label: String(w) + ' px'};
    }));
    options.forEach(function(opt){
        var o = document.createElement('option');
        o.value = String(opt.w);
        o.textContent = opt.label;
        if (opt.w === current) o.selected = true;
        sel.appendChild(o);
    });
    sel.addEventListener('change', function(){
        var w = parseInt(sel.value, 10) || 0;
        applyEditorWidth(w);
        setUrlWidth(w);
        setWidthBtnActive(w);
    });
    bar.appendChild(sel);
    return bar;
}

function getAdjacentBlock(node, direction){
    var page = node.closest ? node.closest('.awz-editor-page') : null;
    var blocks = Array.prototype.slice.call(
        (page || document).querySelectorAll('.awz-editor-block[data-block-id]')
    );
    var idx = blocks.indexOf(node);
    if (idx < 0) return null;
    return blocks[idx + (direction === 'up' ? -1 : 1)] || null;
}

// синхронизация скрытого input свойства (форма админки) с составом блоков
function syncIds(ids){
    var cfg = window.awzEditorCfg || {};
    if (!cfg.inputName) return;
    Array.prototype.forEach.call(
        document.querySelectorAll('input[name="' + cfg.inputName + '"]'),
        function(inp){ inp.value = JSON.stringify(ids); }
    );
}

function saveOrder(){
    var ids = getPageBlocks();
    syncIds(ids);
    api('itemsSave', {
        iblockId: window.awzEditorCfg.iblockId,
        elementId: window.awzEditorCfg.elementId,
        propertyId: window.awzEditorCfg.propertyId,
        items: JSON.stringify(ids)
    });
}

function moveBlock(node, direction){
    var id = parseInt(node.getAttribute('data-block-id'), 10);
    var neighbor = getAdjacentBlock(node, direction);
    if (!neighbor) return;
    var cfg = window.awzEditorCfg || {};
    api('itemMove', {
        id: id,
        direction: direction,
        list: JSON.stringify(getPageBlocks()),
        iblockId: cfg.iblockId || 0,
        elementId: cfg.elementId || 0,
        propertyId: cfg.propertyId || 0
    }).then(function(res){
        // переставляем именно соседние блоки после серверного сохранения порядка
        if (direction === 'up'){
            node.parentNode.insertBefore(node, neighbor);
        } else {
            node.parentNode.insertBefore(neighbor, node);
        }
        syncIds(getPageBlocks());
        return res;
    });
}

document.addEventListener('DOMContentLoaded', function(){
    /**
     * Режим просмотра страницы: перезагрузка страницы с GET-параметром awzEdtView=1
     * (сервер выводит страницу как для посетителя - без контролов, панели и редактирования);
     * снять режим можно кнопкой «Редактировать страницу» на странице (убирает параметр).
     */
    function toggleViewMode(btn){
        window.location.href = buildModeUrl(VIEW_MODE_PARAM, true);
    }

    /**
     * Клик по data-prop в блоке в два шага:
     * 1) первый клик - "режим стилей": исходный элемент оборачивается в контейнер,
     *    над ним показывается панель быстрого редактирования стилей (шрифт, интервал,
     *    цвет) и кнопка «Все стили», сам текст НЕ заменяется на input;
     * 2) второй клик по тому же элементу - панель стилей скрывается, текст
     *    заменяется на input/textarea, значение берётся из настроек блока (propQuick.value),
     *    а не из разметки страницы (HTML-текст из разметки искажается).
     * Служебные контролы редактора и элементы слайдера не перехватываются.
     * Клик вне области стилей закрывает панель без сохранения.
     */
    document.addEventListener('click', function(e){
        if (!window.awzEditorCfg || !window.awzEditorCfg.elementId) return;
        var target = e.target;
        if (!target || !target.closest) return;
        // клик внутри активного inline-редактора (по самому контролу или панели стилей) -
        // обычное редактирование/работа с панелью; клик по скрытому исходному
        // элементу внутри контейнера (el/ph/root) тоже относится к редактору
        if (inlineEdit && inlineEdit.root && inlineEdit.root.contains(target)) {
            if (target.closest('.awz-editor-inline-input, .awz-editor-quick-panel, .awz-editor-quick-outer, .awz-editor-quick-close, .awz-editor-style-btn, .popup-window, .main-color-picker-container')) return;
        }
        // клик по панели стилей/кнопкам - обрабатывается её собственными делегатами
        if (target.closest('.awz-editor-quick-panel, .awz-editor-quick-outer, .awz-editor-quick-close, .awz-editor-style-btn')) return;
        if (target.closest('.popup-window, .main-color-picker-container')) return;
        if (target.closest('.awz-editor-site-controls, .awz-editor-page-toolbar, .awz-editor-modal-overlay, .awz-editor-device-overlay, [data-awz-slider], .awz-slider-body, .awz-editor-prop-panel, .awz-field-wrap, .awz-sb')) return;
        var inInlineRoot = !!(inlineEdit && inlineEdit.root && inlineEdit.root.contains(target));
        // клик вне области inline-редактора - закрыть (с сохранением)
        if (inlineEdit && !inInlineRoot) {
            closeInlineEdit(true);
        }
        // собственный текст внутри контейнера стилей ищется по исходному элементу
        var t = target.closest('[data-prop]');
        if (!t) return;
        var block = t.closest('.awz-editor-block[data-block-id]');
        if (!block) return;
        if (block.getAttribute('data-editable') !== 'Y') return;
        if (target.closest('[data-act]')) return;
        var prop = t.getAttribute('data-prop') || 'default';
        // data-prop="default" (корень блока или обёртка контента .awz-editor-text -
        // оформление всего блока): клик по блоку/обёртке/пустому месту слайдер и
        // инлайн НЕ открывает - слайдеры доступны только кнопками блока (карандашик -
        // настройки, «Все стили» - кнопка панели быстрых стилей текстового поля)
        if (prop === 'default' || t === block) {
            e.preventDefault();
            e.stopPropagation();
            return;
        }
        // Другие незакрытые inline-контейнеры восстанавливают исходный элемент (без itemPatch).
        var page = getPageRoot();
        page.querySelectorAll('.awz-editor-inline-wrap[data-inline-wrap="1"]').forEach(function(w){
            var ws = w.__awzInlineSt;
            if (ws) restoreInlineElement(ws);
        });
        var id = parseInt(block.getAttribute('data-block-id'), 10) || 0;
        if (!id) return;
        e.preventDefault();
        e.stopPropagation();
        var existing = inlineEdit;
        if (existing) {
            // режим стилей уже открыт для этого же элемента (id+prop): второй клик
            // по тексту переводит в редактирование (панель стилей скрывается)
            if (existing.control === 'none' && existing.id === id && existing.prop === prop) {
                startInlineTextEdit(id, prop, t, block);
                return;
            }
            if (existing.el === t && existing.control !== 'none') return;
            closeInlineEdit(true);
        }
        // клик по вложенным элементам уже открытого контейнера стилей - не открываем заново
        if (inInlineRoot) return;
        openInlineStyleBar(id, prop, t, block);
    }, true);

    /**
     * Esc в режиме панели быстрых стилей (control='none') - отменить: закрыть
     * панель и вернуть исходные классы/стиль (resetQuickState). В режиме
     * редактирования текста Esc обрабатывается в bindInlineControl.
     */
    document.addEventListener('keydown', function(e){
        if (!e || e.key !== 'Escape' || !inlineEdit) return;
        if (inlineEdit.control !== 'none' || inlineEdit.editing) return;
        e.preventDefault();
        closeInlineEdit(false);
    });

    /**
     * Inline-редактор поля блока (две стадии):
     *  control='none' - режим стилей: элемент остаётся текстом, над ним панель стилей
     *                    (первый клик); значение и тип контрола запрашивает propQuick;
     *  control='input'/'textarea' - редактирование текста (второй клик): значение
     *                    берётся из реального значения поля (propQuick.value), а не
     *                    из textContent страницы; для HTML-полей value - HTML-разметка
     *                    (TEXTAREA-поля - обычный текст).
     * Изменения текста применяются по Enter (в textarea - Ctrl/Cmd+Enter), Esc - отменить,
     * клик вне области - сохранить и выйти.
     */
    var inlineEdit = null;

    function restoreInlineElement(st){
        if (!st || !st.el) return;
        // исходный элемент переносится обратно из контейнера на его место.
        // Важно: после ph.appendChild(el) переносить root нельзя (root.remove()
        // удалил бы элемент вместе с root) - вынимаем el и ставим перед root,
        // затем убираем пустой root. el остаётся дочерним узлом root (в ph), а
        // root - на месте исходного элемента (insertBefore(root, el)).
        if (st.root && st.root.parentNode) {
            if (st.el.parentNode !== st.root.parentNode) {
                st.root.parentNode.insertBefore(st.el, st.root);
            }
            st.root.parentNode.removeChild(st.root);
        }
        st.el.style.display = '';
    }

    /**
     * Закрытие inline-редактора поля. save=true - сохранить изменения (itemPatch),
     * save=false - отменить. Для панели быстрых стилей (первый клик) накопленные
     * параметры панели уходят одним itemPatch; при отмене обёртке поля и панели
     * возвращаются исходные классы/стиль/значения блока.
     */
    function closeInlineEdit(save){
        if (!inlineEdit) return;
        var st = inlineEdit;
        inlineEdit = null;
        if (st.root) {
            st.root.classList.remove('awz-editor-inline-wrap-styles');
            st.root.__awzInlineSt = null;
        }
        // панель быстрых стилей: до удаления панели снимаем значения (сброс при отмене)
        var quickParams = {};
        if (st.panel) {
            if (st.quickRaw && Object.keys(st.quickRaw).length) {
                if (save) {
                    quickParams = quickPatchParams(st);
                } else {
                    resetQuickState(st);
                }
            }
            if (st.panel.parentNode) st.panel.parentNode.removeChild(st.panel);
        }
        st.panel = null;
        st.quickRaw = {};
        st.control = 'none';
        restoreInlineElement(st);
        if (Object.keys(quickParams).length && st.id && st.prop) {
            api('itemPatch', {id: st.id, params: quickParams}).then(function(res){
                var d = res && res.data ? res.data : (res || {});
                if (d && d.viewHtml) {
                    var old = document.querySelector('.awz-editor-block[data-block-id="' + parseInt(st.id, 10) + '"]');
                    if (old) {
                        old.insertAdjacentHTML('afterend', d.viewHtml);
                        var nb = old.nextElementSibling;
                        old.parentNode.removeChild(old);
                        initBlockControls(nb);
                    }
                }
            }).catch(function(){});
        }
        // редактирование текста: сохраняем только при save=true
        if (st.editing && save && st.changed && st.id && st.prop) {
            // content/textType уходят верхним уровнем запроса (itemPatchAction:
            // string $content, string $textType), остальные поля - params[PROP];
            //BX.ajax.runAction сериализует data как есть - вложенный объект дал бы
            // params[content], который упал бы в PARAMS блока, а не в DETAIL_TEXT
            var apiData = {id: st.id};
            var params = null;
            var isContent = false;
            // контент блока хранится в DETAIL_TEXT: сохраняем через content/textType,
            // если поле CONTENT есть в конфиге блока (TYPE=HTML или TEXTAREA) -
            // независимо от режима textarea ('editor' - TYPE=HTML, 'textarea' - TYPE=TEXTAREA):
            // params[CONTENT] положил бы текст в PARAMS, а не в DETAIL_TEXT
            var cfg = st.config || {};
            // isContent - только для самого поля CONTENT: у блока textblock поле
            // CONTENT (DETAIL_TEXT) есть в конфиге всегда, поэтому проверка только
            // по наличию CONTENT в конфиге отправляла бы TITLE в DETAIL_TEXT
            if (st.prop === 'CONTENT' && Object.prototype.hasOwnProperty.call(cfg, 'CONTENT')) {
                var ct = String((cfg.CONTENT && cfg.CONTENT.TYPE) || '').toUpperCase();
                if (ct === 'TEXTAREA' || ct === 'HTML') isContent = true;
            }
            if (isContent) {
                apiData.content = st.value;
                // тип контента передаём отдельным параметром (а не в params - не попадёт в PARAMS блока)
                apiData.textType = (st.mode === 'editor' && htmlString(st.value)) ? 'html' : 'text';
            } else if (Object.prototype.hasOwnProperty.call(st.config || {}, st.prop)) {
                // остальные поля (TITLE/SUBTITLE/BUTTON_TEXT/...): обычный параметр PARAMS как есть
                params = {};
                params[st.prop] = st.value;
                apiData.params = params;
            } else {
                // неизвестный prop: не отправляем - иначе в PARAMS попадёт мусорный ключ
                st.editing = false;
                st.changed = false;
                return;
            }
            api('itemPatch', apiData).then(function(res){
                // заменяем блок на обновлённый viewHtml, чтобы текст остался на странице
                var d = res && res.data ? res.data : (res || {});
                if (d && d.viewHtml) {
                    var old = document.querySelector('.awz-editor-block[data-block-id="' + parseInt(st.id, 10) + '"]');
                    if (old) {
                        old.insertAdjacentHTML('afterend', d.viewHtml);
                        var nb = old.nextElementSibling;
                        old.parentNode.removeChild(old);
                        initBlockControls(nb);
                    }
                }
            }).catch(function(){});
        }
        st.editing = false;
    }

    /**
     * Первый клик по data-prop: режим быстрых стилей. Исходный элемент не заменяется,
     * а оборачивается в контейнер (placeholder + панель); над панелью - кнопка
     * «Все стили» (слайдер стилей поля) и крестик.
     */
    function openInlineStyleBar(id, prop, el, block){
        if (inlineEdit) closeInlineEdit(true);
        var isText = el.matches && !el.matches('img, input, video, iframe, svg, button, a');
        if (!isText) return;
        var root = document.createElement('span');
        root.className = 'awz-editor-inline-wrap awz-editor-inline-wrap-styles';
        root.setAttribute('data-inline-wrap', '1');
        var ph = document.createElement('span');
        ph.className = 'awz-editor-inline-ph';
        // исходный элемент остаётся текстом внутри контейнера (без выхода из потока).
        // root ставим на место el (перед ним), затем вставляем el внутрь - порядок
        // соседей в DOM сохраняется
        el.parentNode.insertBefore(root, el);
        ph.appendChild(el);
        root.appendChild(ph);
        var st = {
            id: id, prop: prop, el: el, block: block, root: root,
            value: '', changed: false, placeholder: ph, input: null, panel: null,
            control: 'none', composing: false, rawText: false, editing: false,
            useContentField: false, quickControl: '', quickResolved: false,
            quickValue: '', quickHtmlMode: false, quickPromise: null,
            editable: false, config: null, quickNonText: false, quickIsBlock: false,
            quickRaw: {}, quickSaved: {}, quickBaseCls: ''
        };
        root.__awzInlineSt = st;
        inlineEdit = st;
        // реальное значение поля (из настроек блока), тип контрола (input/textarea/editor)
        // и режим HTML приходят с сервера (propQuick): текст берётся НЕ из разметки
        // страницы, иначе HTML-поля искажаются (теги/сущности/форматирование)
        st.quickPromise = api('propQuick', {id: id, prop: prop}).then(function(res){
            if (inlineEdit !== st) return;
            var d = res && res.data ? res.data : (res || {});
            st.quickResolved = true;
            st.editable = !!(d && d.editable === true);
            st.config = (d && d.config && typeof d.config === 'object') ? d.config : {};
            st.quickNonText = !!(d && d.non_text === true);
            st.quickIsBlock = !!(d && d.is_block === true);
            st.quickControl = (d && d.control) ? d.control : 'input';
            st.quickValue = (d && d.value != null) ? String(d.value) : '';
            st.quickHtmlMode = !!(d && d.html_mode === 'Y');
            // spread: для data-prop, который не является полем формы блока (оформление
            // блока, обёртки блоков), control=default - сразу слайдер стилей блока
            // (propPanel full=Y), а не панель/редактирование текста
            if (st.quickControl === 'default' || st.quickIsBlock) {
                // prop без поля в форме блока (например data-prop="default" у вложенной
                // обёртки блока без .awz-editor-text): слайдер по клику не открываем -
                // восстанавливаем исходный элемент; слайдеры доступны только кнопками блока
                closeInlineEdit(false);
                return;
            }
            // поле есть в конфиге блока, но не текстовое (ITEM/ITEMS/ICONS/PLAY_COLOR):
            // инлайн-редактирование текста не открывается - у составного поля нет
            // единого текста (текст пунктов редактируется в карточке блока) и нет
            // панели быстрых стилей; элемент остаётся текстом (без замены на input)
            if (st.quickNonText) return;
            if (st.control === 'none' && !st.editing && st.editable) {
                var html = (d && d.html) ? String(d.html) : '';
                // у поля нет панели быстрых стилей (например TYPE=SELECT) - не открываем пустую панель
                if (!/<(input|select|textarea|button|div|span)\b/i.test(html)) {
                    closeInlineEdit(false);
                    return;
                }
                var panel = document.createElement('div');
                panel.className = 'awz-editor-quick-panel awz-editor-quick-outer';
                panel.innerHTML = html;
                // «Все стили» — перед иконкой сохранения (зелёная галочка)
                var qc = panel.querySelector('.awz-editor-quick-close');
                var asBtn = document.createElement('button');
                asBtn.type = 'button';
                asBtn.className = 'awz-editor-style-btn';
                asBtn.setAttribute('data-act', 'allstyles');
                asBtn.title = 'Все стили поля';
                asBtn.textContent = 'Все стили';
                if (qc && qc.parentNode) qc.parentNode.insertBefore(asBtn, qc);
                else panel.appendChild(asBtn);
                root.insertBefore(panel, ph);
                st.panel = panel;
                prepareInlineQuickState(panel, st);
                bindInlineQuickPanel(panel, st);
                // панель от левого края блока (а не от текста): пересчёт после
                // рендера виджетов (rAF), чтобы ширина панели была финальной
                positionQuickPanel(panel, block);
            }
        }).catch(function(){});
    }

    /**
     * Позиционирование панели быстрых стилей от левого края блока: смещает
     * abs-панель относительно inline-wrap, с защитой от выхода за левый/правый
     * край экрана. Вызывается сразу и повторно в rAF (после рендера виджетов).
     */
    function positionQuickPanel(panel, block){
        if (!panel || !panel.parentNode) return;
        try {
            var blockEl = (block && block.closest && block.closest('.awz-editor-block')) || panel.parentNode;
            // блок (например баннер) может иметь overflow:hidden - панель внутри
            // блока обрезается. Выносим панель в body (position:absolute в
            // координатах страницы), клипы предков блока больше не действуют
            if (panel.ownerDocument && panel.parentNode !== panel.ownerDocument.body) {
                panel.style.position = 'absolute';
                panel.style.bottom = 'auto';
                panel.style.margin = '0';
                panel.style.left = '0px';
                panel.style.top = '0px';
                panel.ownerDocument.body.appendChild(panel);
            }
            // дельта-подход: панель в body, координаты страницы от блока
            var recalc = function(){
                if (!panel.parentNode) return;
                var br = blockEl.getBoundingClientRect();
                var pw = panel.offsetWidth || 0;
                var ph = panel.offsetHeight || 0;
                var left = br.left + window.pageXOffset;
                var top = br.top + window.pageYOffset - ph - 4;
                if (br.top - ph - 4 < 8) top = br.bottom + window.pageYOffset + 4;
                if (pw) {
                    if (left < 8) left = 8;
                    else if (left + pw > window.pageXOffset + window.innerWidth - 8) left = window.pageXOffset + window.innerWidth - 8 - pw;
                }
                panel.style.left = Math.round(left) + 'px';
                panel.style.top = Math.round(top) + 'px';
            };
            recalc();
            requestAnimationFrame(function(){
                if (panel.parentNode) recalc();
            });
        } catch(e){}
    }

    /**
     * Второй клик по элементу в режиме стилей: панель стилей скрывается, поле
     * переводится в редактирование (input, для editor/textarea - textarea).
     * Значение берётся из реального значения поля (propQuick.value), а не из
     * textContent на странице. Для HTML-полей (control=editor или
     * DETAIL_TEXT_TYPE=html) в textarea показывается HTML-разметка из значения,
     * при правке - сохранение через params[PROP] (редактор), а не content.
     */
    function startInlineTextEdit(id, prop, el, block){
        var prev = inlineEdit;
        var isSame = !!(prev && prev.el === el && prev.prop === prop && prev.id === id && prev.control === 'none');
        if (prev && !isSame) {
            closeInlineEdit(true);
            prev = null;
        } else if (isSame) {
            // панель стилей скрывается: из DOM удаляется сразу, ответ propQuick
            // (если ещё не пришёл) панель не покажет - st.editing=true
            if (prev.panel && prev.panel.parentNode) prev.panel.parentNode.removeChild(prev.panel);
            prev.panel = null;
        }
        openTextEdit(id, prop, el, block);
    }

    /**
     * Редактирование текста поля на месте: input -> (по типу поля) textarea.
     * $5 (pre) - уже известные значение/тип (переоткрытие после itemPatch).
     * Значение и тип контрола при изменении режима перезапрашиваются с сервера
     * (propQuick) - значение берётся из настроек блока, а не из разметки страницы.
     */
    function openTextEdit(id, prop, el, block, pre){
        var isText = el.matches && !el.matches('img, input, video, iframe, svg, button, a');
        if (!isText) return;
        var prev = inlineEdit;
        var reuse = !!(prev && prev.el === el && prev.prop === prop && prev.id === id && prev.control !== 'none');
        var root, ph, st;
        if (reuse) {
            st = prev;
            root = st.root;
            ph = st.placeholder;
        } else {
            root = document.createElement('span');
            root.className = 'awz-editor-inline-wrap';
            root.setAttribute('data-inline-wrap', '1');
            ph = document.createElement('span');
            ph.className = 'awz-editor-inline-ph';
            // исходный элемент остаётся в DOM (скрыт) и возвращается в closeInlineEdit
            el.style.display = 'none';
            el.parentNode.insertBefore(root, el);
            ph.appendChild(el);
            root.appendChild(ph);
            st = {
                id: id, prop: prop, el: el, block: block, root: root,
                value: '', changed: false, placeholder: ph, input: null, panel: null,
                control: 'input', composing: false, rawText: false, editing: true,
                useContentField: false, mode: 'input', quickControl: '', quickResolved: false,
                quickValue: '', quickHtmlMode: false, quickPromise: null,
                editable: true, config: null, quickNonText: false
            };
            root.__awzInlineSt = st;
            inlineEdit = st;
        }
        st.editing = true;
        st.control = 'input';
        st.mode = 'input';
        // снимаем возможные классы режима стилей при переоткрытии
        root.classList.remove('awz-editor-inline-wrap-styles', 'awz-editor-inline-wrap-multi');
        ph.style.display = 'none';
        el.style.display = 'none';
        st.fresh = false;

        // текст из разметки страницы: фолбэк, если значение из настроек/разметки пустое
        // (input/textarea - value, HTML-поле - textContent)
        var domValue = function(){
            if (!el) return '';
            if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') return String(el.value || '');
            return String(el.textContent || '').trim();
        };
        var nextValue = st.value;
        // поле TEXTAREA (простой текст в PARAMS) или поле-редактор TYPE=HTML (CONTENT в DETAIL_TEXT)
        var isContentType = function(){
            // только для самого поля CONTENT (см. closeInlineEdit) - иначе
            // TEXTAREA-тип контента блока ломает контролы других полей
            if (st.prop !== 'CONTENT') return false;
            var cfg = st.config || {};
            if (!Object.prototype.hasOwnProperty.call(cfg, 'CONTENT')) return false;
            var t = String((cfg.CONTENT && cfg.CONTENT.TYPE) || '').toUpperCase();
            return t === 'TEXTAREA' || t === 'HTML';
        };
        var controlFor = function(){
            if (st.quickControl === 'editor') return isContentType() ? 'editor' : 'textarea';
            return st.quickControl === 'textarea' ? 'textarea' : 'input';
        };
        // значение для textarea: реальное из propQuick, если его нет - текст с страницы
        var textareaValue = function(){
            var v = '';
            if (!st.changed) {
                v = st.quickValue !== '' ? st.quickValue : (nextValue !== '' ? nextValue : domValue());
                st.value = v;
            }
            return v;
        };

        var openTextarea = function(mode){
            var ta = document.createElement('textarea');
            ta.className = 'awz-editor-inline-input awz-editor-inline-textarea';
            ta.setAttribute('data-inline-prop', prop);
            ta.setAttribute('rows', '4');
            ta.spellcheck = false;
            ta.value = textareaValue();
            if (st.input && st.input.parentNode) st.input.parentNode.replaceChild(ta, st.input);
            else root.appendChild(ta);
            st.input = ta;
            // mode='editor' - DETAIL_TEXT (CONTENT), mode='textarea' - параметр PARAMS
            st.mode = mode;
            st.rawText = (mode === 'textarea');
            st.useContentField = (mode === 'editor');
            if (mode === 'editor') ta.classList.add('awz-editor-inline-html');
            st.control = 'textarea';
            root.classList.add('awz-editor-inline-wrap-multi');
            bindInlineControl(ta);
            try {
                if (inlineEdit === st) {
                    ta.focus();
                    ta.setSelectionRange(ta.value.length, ta.value.length);
                    if (ta.scrollHeight > ta.clientHeight) ta.style.height = Math.min(ta.scrollHeight + 2, 400) + 'px';
                }
            } catch(e){}
        };

        var applyData = function(d){
            if (inlineEdit !== st || !st.editing) return;
            if (!d) return;
            if (d.value != null) st.quickValue = String(d.value);
            if (d.control) st.quickControl = d.control;
            if (d.config && typeof d.config === 'object') st.config = d.config;
            if (d.editable !== undefined) st.editable = !!d.editable;
            if (!st.fresh && d.html_mode !== undefined) st.quickHtmlMode = (d.html_mode === 'Y');
            if (!st.input) return;
            if (!st.editable) return;
            // поле-редактор TYPE=HTML -> HTML-textarea (detail), поле TEXTAREA -> текстовая textarea
            if (st.quickControl === 'editor' && st.control === 'input') {
                openTextarea(controlFor() === 'editor' ? 'editor' : 'textarea');
                return;
            }
            if (st.quickControl === 'textarea' && st.control === 'input') {
                openTextarea('textarea');
                return;
            }
            if (st.quickControl === 'input' && st.control === 'textarea') {
                // ответ propQuick поменял тип на обычное поле ввода (или свежий ответ)
                var inp2 = document.createElement('input');
                inp2.type = 'text';
                inp2.className = 'awz-editor-inline-input';
                inp2.setAttribute('data-inline-prop', prop);
                inp2.value = (!st.changed && st.quickValue !== '') ? st.quickValue : st.value;
                if (st.input && st.input.parentNode) st.input.parentNode.replaceChild(inp2, st.input);
                st.input = inp2;
                st.control = 'input';
                st.mode = 'input';
                st.rawText = false;
                st.useContentField = false;
                root.classList.remove('awz-editor-inline-wrap-multi');
                bindInlineControl(inp2);
                return;
            }
            if (!st.changed) {
                // реальное значение из propQuick; если ответ пустой - текст из разметки страницы
                st.value = st.quickValue !== '' ? st.quickValue : (st.value !== '' ? st.value : domValue());
                if (st.input.value !== st.value) st.input.value = st.value;
                // textarea: если пустое значение пришло позже - подставляем текст с страницы
                if (!st.input.value && !st.quickValue) {
                    var fb = domValue();
                    if (fb) { st.value = fb; st.input.value = fb; }
                }
            }
        };

        var bindInlineControl = function(ctrl){
            ctrl.addEventListener('input', function(){
                st.value = ctrl.value;
                st.changed = true;
            });
            ctrl.addEventListener('keydown', function(e){
                // IME-ввод (китайский/японский и т.п.): Enter подтверждает только набор,
                // а не редактирование; Esc в этот момент тоже не закрывает редактор
                if (st.composing || e.isComposing || e.keyCode === 229) return;
                if (e.key === 'Enter') {
                    if (st.control === 'input' || e.ctrlKey || e.metaKey) {
                        e.preventDefault();
                        closeInlineEdit(true);
                    }
                } else if (e.key === 'Escape') { e.preventDefault(); closeInlineEdit(false); }
            });
            ctrl.addEventListener('compositionstart', function(){ st.composing = true; });
            ctrl.addEventListener('compositionend', function(){ st.composing = false; });
        };

        var inp = document.createElement('input');
        inp.type = 'text';
        inp.className = 'awz-editor-inline-input';
        inp.value = st.value;
        inp.setAttribute('data-inline-prop', prop);
        root.appendChild(inp);
        st.input = inp;
        bindInlineControl(inp);
        // иконка сохранения (как зелёная галочка в панели быстрых стилей):
        // клик - сохранить и закрыть (аналог Enter)
        if (!root.querySelector('.awz-editor-inline-save')) {
            var svBtn = document.createElement('button');
            svBtn.type = 'button';
            svBtn.className = 'awz-editor-inline-save';
            svBtn.title = 'Сохранить (Enter)';
            svBtn.innerHTML = '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M6.3 12.9 2.2 8.8l1.4-1.4 2.7 2.7 6.1-6.1 1.4 1.4z" fill="#2e9e44"/></svg>';
            svBtn.addEventListener('click', function(e){
                e.preventDefault();
                e.stopPropagation();
                closeInlineEdit(true);
            });
            root.appendChild(svBtn);
        }

        var fail = function(){
            if (inlineEdit === st) closeInlineEdit(false);
        };
        if (pre) {
            st.changed = !!pre.changed;
            st.value = pre.value != null ? String(pre.value) : '';
            st.quickControl = pre.control || 'input';
            st.quickValue = st.value;
            st.quickHtmlMode = !!pre.html_mode;
            st.quickResolved = true;
            st.fresh = true;
            inp.value = st.value;
            applyData({value: st.value, control: st.quickControl, html_mode: st.quickHtmlMode ? 'Y' : 'N'});
        } else if (st.quickResolved) {
            // propQuick уже загружен (первый клик): значение и тип контрола
            // применяем сразу, без перезапроса - ответ пришёл раньше, чем создан input
            applyData({value: st.quickValue, control: st.quickControl, html_mode: st.quickHtmlMode ? 'Y' : 'N'});
        } else {
            st.quickPromise = api('propQuick', {id: id, prop: prop}).then(function(res){
                var d = res && res.data ? res.data : (res || {});
                st.quickResolved = true;
                st.editable = !!(d && d.editable === true);
                st.config = (d && d.config && typeof d.config === 'object') ? d.config : {};
                st.quickNonText = !!(d && d.non_text === true);
                st.quickControl = (d && d.control) ? d.control : 'input';
                st.quickValue = (d && d.value != null) ? String(d.value) : '';
                st.quickHtmlMode = !!(d && d.html_mode === 'Y');
                return res;
            }).catch(function(){
                st.quickControl = 'input';
                return null;
            });
            st.quickPromise.then(function(res){
                if (inlineEdit !== st || !st.editing) return;
                if (!res) { fail(); return; }
                var d = res && res.data ? res.data : (res || {});
                applyData(d);
            }).catch(function(){ fail(); });
        }

        setTimeout(function(){
            try {
                if (inlineEdit === st && st.input && st.input.focus) {
                    st.input.focus();
                    if (st.input.select) st.input.select();
                }
            } catch(e){}
        }, 0);
    }

    /**
     * Панель быстрых действий над input: те же виджеты .awz-sb (их обрабатывает
     * panels.js: data-bp/+-/data-val/data-prop + input[data-field]). После любого
     * изменения значения - сразу itemPatch соответствующего параметра.
     */
    // есть ли в тексте HTML-разметка (теги/закрывающие теги/сущности)
    function htmlString(s){
        return /<\/?[a-z][^>]*>|&[a-z#0-9]+;/i.test(String(s == null ? '' : s));
    }

    /**
     * Панель быстрых стилей (первый клик по data-prop): виджеты меняют классы/стиль поля
     * на странице СРАЗУ (до сохранения - у обёртки поля, блок не перерисовывается); значения
     * копятся в st.quickRaw[data-field] и сохраняются одним itemPatch при закрытии (Esc -
     * отмена: классы/стиль и панель возвращаются к исходным значениям блока).
     * Виды параметров поля: FONT_SIZE/LH/WEIGHT/STYLE/TRANSFORM/ALIGN - классы awz-edt-*
     * (те же, что у sbTokenClass: font-{n}, font-lh-{n}, f-{fw}, fst-{val}, ftr-{val}, text-{al}),
     * COLOR - inline color. Префикс брейкпоинта - по выбранной ширине (awzEdtW).
     */
    var QUICK_FONT_CLS = {
        SIZE: function(v){ return (v !== '' && /^[0-9]+$/.test(v)) ? ['font', v] : null; },
        LH: function(v){ return (v !== '' && /^[0-9]+$/.test(v)) ? ['font-lh', v] : null; },
        WEIGHT: function(v){ return (v === 'fw-light' || v === 'fw-normal' || v === 'fw-medium' || v === 'fw-semibold' || v === 'fw-bold') ? ['f', v] : null; },
        STYLE: function(v){ return (v === 'italic' || v === 'oblique' || v === 'normal') ? ['fst', 'fs-' + v] : null; },
        TRANSFORM: function(v){ return (v === 'uppercase' || v === 'lowercase' || v === 'capitalize' || v === 'none') ? ['ftr', 'fs-' + v] : null; }
    };
    // порядок вывода классов: размер/интервал/жирность/стиль/регистр/выравнивание
    var QUICK_CLS_ORDER = ['SIZE', 'LH', 'WEIGHT', 'STYLE', 'TRANSFORM', 'ALIGN'];

    // исходные классы/стиль обёртки поля (для живого переключения и отмены)
    // классы шрифта/выравнивания на обёртке (с префиксом и без):
    // awz-edt-font-{n}, awz-edt-font-{bp-}lh-{n}, awz-edt-f-{bp-}fw-{w}, awz-edt-f-{bp-}fw-{w},
    // awz-edt-fst-{bp-}fs-{v}, awz-edt-ftr-{bp-}fs-{v},
    // awz-edt-text-{al}, awz-edt-text-{bp}-{al}; плюс снимаемые дефолты шаблона
    var QUICK_CLS_RE = /^awz-edt-(font-([a-z]+-)?(lh-)?[0-9]+|f-([a-z]+-)?(fw-)?(light|normal|medium|semibold|bold)|fst-([a-z]+-)?(fs-)?(italic|oblique|normal)|ftr-([a-z]+-)?(fs-)?(uppercase|lowercase|capitalize|none)|text-([a-z]+-)?(start|center|end|justify))$|^(fw-(light|normal|medium|semibold|bold)|fs-(italic|oblique|normal)|ftr-(uppercase|lowercase|capitalize|none))$/;

    function quickFieldBase(st){
        if (!st.quickBaseEl || !st.quickBaseEl.__awzQuickBase) {
            var wrap = st.el;
            var cls = [];
            var list = (wrap.getAttribute('class') || '').split(/\s+/);
            for (var i = 0; i < list.length; i++) {
                var c = list[i];
                if (c === '') continue;
                if (QUICK_CLS_RE.test(c)) continue;
                cls.push(c);
            }
            st.quickBaseEl = wrap;
            st.quickBaseCls = cls.join(' ');
            st.quickBaseStyle = wrap.getAttribute('style') || '';
            wrap.__awzQuickBase = st.quickBaseCls;
        }
    }

    function quickEdtPfx(){
        // префикс брейкпоинта по выбранной ширине (awzEdtW) - как в переключателе ширины
        var w = getWidthParam();
        if (!w) return '';
        if (w < 576) return '';
        if (w < 768) return 'sm-';
        if (w < 992) return 'md-';
        if (w < 1200) return 'lg-';
        return 'xl-';
    }

    // применить накопленные значения панели к обёртке поля: классы шрифта/выравнивания и цвет
    function applyQuickLive(st){
        if (!st || !st.el || !st.panel || st.quickBaseCls === undefined) return;
        var el = st.el;
        var pfx = quickEdtPfx();
        var raw = st.quickRaw || {};
        var cur = {};
        Object.keys(raw).forEach(function(f){
            var suf = quickFieldSuffix(f, st.prop);
            if (suf) cur[suf] = raw[f] == null ? '' : String(raw[f]);
        });
        var parts = st.quickBaseCls !== '' ? st.quickBaseCls.split(/\s+/) : [];
        QUICK_CLS_ORDER.forEach(function(suf){
            if (!Object.prototype.hasOwnProperty.call(cur, suf)) return;
            var v = cur[suf];
            var cls = '';
            if (suf === 'ALIGN') {
                if (v !== '') {
                    var al = {left: 'start', center: 'center', right: 'end', justify: 'justify'}[v] || v;
                    cls = 'awz-edt-text' + (pfx ? '-' + pfx.replace(/-$/, '') : '') + '-' + al;
                }
            } else if (QUICK_FONT_CLS[suf]) {
                var base = QUICK_FONT_CLS[suf](v);
                if (base) {
                    // как sbTokenClass: awz-edt-font-{bp-}{n}, awz-edt-font-{bp-}lh-{n},
                    // awz-edt-f{bp-}fw-{w}, awz-edt-fst{bp-}fs-{val}, awz-edt-ftr{bp-}fs-{val}
                    var bp = pfx.replace(/-$/, '');
                    if (base[0] === 'fst' || base[0] === 'ftr') {
                        cls = 'awz-edt-' + base[0] + (bp ? '-' + bp : '') + '-' + base[1];
                    } else {
                        cls = 'awz-edt-' + base[0] + (bp ? '-' + bp : '') + '-' + base[1];
                    }
                }
            }
            if (cls !== '' && parts.indexOf(cls) < 0) parts.push(cls);
        });
        el.setAttribute('class', parts.join(' '));
        if (Object.prototype.hasOwnProperty.call(cur, 'COLOR')) {
            var color = cur.COLOR;
            if (color !== '') el.style.color = color;
            else el.style.color = '';
            if (el.getAttribute('style') === '') el.removeAttribute('style');
        }
    }

    // снимок исходного состояния панели (до первого изменения) - для Esc/отмены
    function snapshotQuickState(panel, st){
        st.quickSaved = {};
        panel.querySelectorAll('[data-field]').forEach(function(w){
            var f = w.getAttribute('data-field') || '';
            if (!f) return;
            if (w.hasAttribute('data-raw') && !Object.prototype.hasOwnProperty.call(st.quickSaved, f)) {
                st.quickSaved[f] = w.getAttribute('data-raw') || '';
            }
        });
        panel.querySelectorAll('input.awz-editor-input[data-field]').forEach(function(inp){
            var f = inp.getAttribute('data-field') || '';
            if (!f || Object.prototype.hasOwnProperty.call(st.quickSaved, f)) return;
            st.quickSaved[f] = inp.getAttribute('data-raw') !== null ? inp.getAttribute('data-raw') : (inp.value || '');
        });
        st.quickRaw = {};
    }

    // вернуть панель и обёртку к значениям блока (отмена до сохранения)
    function resetQuickState(st){
        if (!st || !st.panel) return;
        var panel = st.panel;
        var saved = st.quickSaved || {};
        panel.querySelectorAll('[data-field]').forEach(function(w){
            var f = w.getAttribute('data-field') || '';
            if (!Object.prototype.hasOwnProperty.call(saved, f)) return;
            if (w.hasAttribute('data-raw') || w.getAttribute('data-kind') === 'seg-r' || w.getAttribute('data-kind') === 'size-r') {
                w.setAttribute('data-raw', saved[f]);
                w.removeAttribute('data-value');
                w.removeAttribute('data-changed');
                if (typeof w.awzReset === 'function') {
                    try { w.awzReset(); } catch (e) {}
                }
            }
        });
        panel.querySelectorAll('input.awz-editor-input[data-field]').forEach(function(inp){
            var f = inp.getAttribute('data-field') || '';
            if (Object.prototype.hasOwnProperty.call(saved, f)) {
                inp.value = saved[f];
                inp.setAttribute('data-raw', saved[f]);
            }
        });
        if (st.el) {
            if (st.quickBaseCls !== undefined) st.el.setAttribute('class', st.quickBaseCls);
            if (st.quickBaseStyle) st.el.setAttribute('style', st.quickBaseStyle);
            else st.el.removeAttribute('style');
        }
        st.quickRaw = {};
        if (st.root) st.root.removeAttribute('data-quick-changed');
        document.dispatchEvent(new CustomEvent('awz-sb-bp'));
    }

    // какой виджет/группа соответствует суффиксу code после префикса поля (TITLE_FONT_SIZE -> SIZE)
    function quickFieldSuffix(field, prop){
        var p = String(prop || '').toUpperCase();
        if (p !== '' && String(field).indexOf(p + '_') === 0) field = String(field).slice(p.length + 1);
        var m = String(field).match(/^FONT_(SIZE|LH|WEIGHT|STYLE|TRANSFORM)$/);
        if (m) return m[1];
        if (field === 'ALIGN') return 'ALIGN';
        if (/_COLOR$/.test(field) || field === 'COLOR') return 'COLOR';
        return '';
    }

    // подготовка панели до инициализации виджетов: data-raw (текущие значения блока),
    // живой apply и взаимоисключение групп-сегментов (жирность/стиль/регистр/выравнивание)
    function prepareInlineQuickState(panel, st){
        if (!panel || !st) return;
        quickFieldBase(st);
        snapshotQuickState(panel, st);
        panel.querySelectorAll('input.awz-editor-input[data-field]').forEach(function(inp){
            if (inp.getAttribute('data-raw') === null) inp.setAttribute('data-raw', inp.value || '');
        });
        panel.querySelectorAll('.awz-sb[data-raw]').forEach(function(w){
            w.awzLiveApply = function(value, field){
                if (!inlineEdit || st.panel !== panel) return;
                if (!field) {
                    var fi = w.querySelector ? w.querySelector('input.awz-editor-input[data-field]') : null;
                    field = fi ? (fi.getAttribute('data-field') || '') : '';
                }
                if (!field) return;
                st.quickRaw = st.quickRaw || {};
                st.quickRaw[field] = value == null ? '' : String(value);
                // группы-сегменты взаимоисключающие: у остальных групп с тем же суффиксом сбрасываем выбор
                var suffix = quickFieldSuffix(field, st.prop);
                if (/^(WEIGHT|STYLE|TRANSFORM|ALIGN)$/.test(suffix)) {
                    panel.querySelectorAll('.awz-sb[data-kind="seg-r"][data-raw]').forEach(function(sw){
                        if (sw === w) return;
                        if (quickFieldSuffix(sw.getAttribute('data-field') || '', st.prop) !== suffix) return;
                        // снять выбор с остальных групп того же аспекта (выбор - один)
                        var cur = String(value == null ? '' : value);
                        sw.setAttribute('data-value', cur);
                        sw.setAttribute('data-changed', '1');
                        sw.querySelectorAll('.awz-sb-seg button').forEach(function(b){ b.classList.remove('active'); });
                        var eb = sw.querySelector('.awz-sb-seg button[data-val=""]');
                        if (eb && cur === '') eb.classList.add('active');
                    });
                }
                applyQuickLive(st);
                if (st.root) st.root.setAttribute('data-quick-changed', '1');
            };
        });
    }

    function bindInlineQuickPanel(panel, st){
        if (!panel) return;
        panel.addEventListener('click', function(e){
            var b = e.target && e.target.closest ? e.target.closest('.awz-editor-quick-close') : null;
            if (b) { e.preventDefault(); closeInlineEdit(true); }
            var s = e.target && e.target.closest ? e.target.closest('[data-act="allstyles"]') : null;
            if (s) {
                e.preventDefault();
                e.stopPropagation();
                openPropPanelSlider(st.id, st.prop, false);
            }
            // виджеты .awz-sb (panels.js: w.sbAct) меняют значение без события change -
            // применяем сразу; результат берём на следующий tick (sbAct ещё не отработал)
            if (e.target && e.target.closest && e.target.closest('.awz-sb button, .awz-sb [data-minus], .awz-sb [data-plus], .awz-sb [data-val], .awz-sb [data-prop], .awz-sb [data-ctl-label], .awz-sb .awz-ctl-cur, .awz-sb [data-ctl-val], .awz-sb input')) {
                var sbTarget = e.target;
                setTimeout(function(){
                    if (!st.id || (inlineEdit !== st && st.panel !== panel)) return;
                    applyInlineQuickField(panel, st, sbTarget);
                }, 0);
            }
        });
        panel.addEventListener('change', function(e){
            applyInlineQuickField(panel, st, e.target);
        });
        panel.addEventListener('input', function(e){
            if (e.target && e.target.matches && e.target.matches('input.awz-editor-input[data-field]')) {
                applyInlineQuickField(panel, st, e.target);
            }
        });
        // делегированный клик panels.js ловит .awz-sb кнопки в capture-фазе и вызывает
        // w.sbAct - инициализируем виджеты панели (после вставки в DOM); панель вставлена
        // позже инициализации panels.js - awzSbInit доинициализирует новые виджеты
        if (panel.querySelectorAll('.awz-sb').length) {
            if (window.awzSbInit) {
                try { window.awzSbInit(); } catch (e) {}
            } else if (window.console) {
                console.warn('awz.editor: awzSbInit не найден (panels.js не загружен?)');
            }
        }
    }

    // живое применение изменения из панели: классы/цвет обёртки + накопление параметров
    // (itemPatch одним запросом при закрытии - closeInlineEdit)
    function applyInlineQuickField(scope, st, evTarget){
        if (!scope || !evTarget || !st || !st.id) return;
        var w = evTarget.closest ? evTarget.closest('.awz-sb') : null;
        var field = '';
        var value = '';
        if (w && w.hasAttribute('data-raw')) {
            // самодостаточный виджет панели (seg-r/size-r/control-r): выбранное - в data-value,
            // data-changed - изменён ли; значение по умолчанию - в data-raw
            if (!w.hasAttribute('data-changed')) return;
            field = w.getAttribute('data-field') || '';
            if (!field) {
                var fi = w.querySelector ? w.querySelector('input.awz-editor-input[data-field]') : null;
                field = fi ? (fi.getAttribute('data-field') || '') : '';
            }
            if (!field) return;
            value = w.hasAttribute('data-value') ? (w.getAttribute('data-value') || '') : (w.getAttribute('data-raw') || '');
            st.quickRaw = st.quickRaw || {};
            st.quickRaw[field] = value;
        } else {
            var inp = evTarget;
            if (!inp.getAttribute || !inp.getAttribute('data-field')) {
                inp = w ? w.querySelector('input.awz-editor-input[data-field]') : null;
            }
            if (!inp || !inp.getAttribute) return;
            field = inp.getAttribute('data-field') || '';
            if (!field) return;
            if (inp.closest && inp.closest('.awz-style-set')) return;
            value = String(inp.value || '');
            st.quickRaw = st.quickRaw || {};
            st.quickRaw[field] = value;
        }
        applyQuickLive(st);
        if (st.root) st.root.setAttribute('data-quick-changed', '1');
    }

    // значения для itemPatch: только изменённые параметры панели (каскадные - {def: v})
    function quickPatchParams(st){
        var params = {};
        var raw = st.quickRaw || {};
        Object.keys(raw).forEach(function(f){
            if (!f) return;
            var v = raw[f] == null ? '' : String(raw[f]);
            var suf = quickFieldSuffix(f, st.prop);
            if (/^(SIZE|LH|WEIGHT|STYLE|TRANSFORM|ALIGN|COLOR)$/.test(suf)) {
                // каскадный параметр по брейкпоинтам: {def: v, sm:"", md:"", lg:"", xl:""}
                params[f] = JSON.stringify({def: v, sm: '', md: '', lg: '', xl: ''});
            } else {
                params[f] = v;
            }
        });
        return params;
    }
    /**
     * Слайдер настроек стилей выбранного data-prop (тот же BX.SidePanel):
     * GET propPanel - HTML панели стилей поля (без остальных настроек блока) +
     * служебные скрипты формы. Сверху - сообщение и кнопка «Полные настройки».
     * При изменении стилей в панели перерисовываем блок (itemRender) без reload.
     */
    function openPropPanelSlider(id, prop, full){
        if (!BX.SidePanel || !BX.SidePanel.Instance) {
            if (window.console) console.error('awz.editor: BX.SidePanel не загружен (расширение ui.sidepanel-content)');
            return;
        }
        var w = getWidthParam();
        var url = '/bitrix/services/main/ajax.php?action=awz%3Aeditor.api.editor.propPanel'
            + '&id=' + encodeURIComponent(id)
            + '&prop=' + encodeURIComponent(prop)
            + '&full=' + (full ? 'Y' : 'N');
        if (w) url += '&awzEdtW=' + w;
        BX.SidePanel.Instance.open(url, {
            width: 1060,
            allowChangeHistory: false
        });
    }

    function initBlockControls(node){
        var id = node.getAttribute('data-block-id');
        if (!id) return;
        if (node.querySelector('.awz-editor-site-controls')) return;
        var editable = node.getAttribute('data-editable') === 'Y';
        var canSort = cfgFlag('canSort');
        var canDelete = cfgFlag('canDelete');
        var html = '';
        if (canSort) html += '<a data-act="up" title="Вверх">↑</a><a data-act="down" title="Вниз">↓</a>';
        if (editable) html += '<a data-act="edit" title="Настройки">✎</a>';
        if (canDelete) html += '<a data-act="del" title="Удалить">✕</a>';
        if (!html) return;
        var ctrl = document.createElement('div');
        ctrl.className = 'awz-editor-site-controls';
        ctrl.innerHTML = html;
        node.appendChild(ctrl);
        ctrl.addEventListener('click', function(e){
            var act = e.target.getAttribute('data-act');
            if (!act) return;
            e.preventDefault();
            if ((act === 'up' || act === 'down') && !canSort) return;
            if (act === 'del' && !canDelete) return;
            if (act === 'edit' && !editable) return;
            if (act === 'up' || act === 'down'){
                moveBlock(node, act);
            } else if (act === 'del'){
                if (!confirm('Удалить блок?')) return;
                api('itemDelete', {id: id, pageId: (window.awzEditorCfg || {}).elementId || 0}).then(function(){ node.remove(); saveOrder(); });
            } else if (act === 'edit'){
                // страница редактирования от контроллера - в слайдере по URL;
                // обновление блока после сохранения - по событию из iframe (без reload)
                openEditSlider(
                    '/bitrix/admin/awz_editor_block_edit.php?ID=' + id + '&lang=' + (BX.message.LANGUAGE_ID || 'ru')
                );
            }
        });
    }

    // точечное обновление блока без перезагрузки страницы
    function refreshBlock(id){
        api('itemRender', {id: id}).then(function(res){
            var html = res.data && res.data.html;
            if (!html) return;
            var tpl = document.createElement('div');
            tpl.innerHTML = html;
            var fresh = tpl.firstElementChild;
            if (!fresh) return;
            var old = document.querySelector('.awz-editor-block[data-block-id="' + parseInt(id, 10) + '"]');
            if (old && old.parentNode){
                old.parentNode.replaceChild(fresh, old);
            } else {
                var page = document.querySelector('.awz-editor-page');
                if (!page) return;
                var actions = page.querySelector('.awz-editor-page-actions');
                if (actions) page.insertBefore(fresh, actions); else page.appendChild(fresh);
            }
            initBlockControls(fresh);
        }).catch(function(e){
            // фолбэк: точечное обновление недоступно - перезагружаем страницу
            window.location.reload();
        });
    }

    // событие из iframe слайдера (editPage): блок сохранен - обновляем только его
    document.addEventListener('awz-editor:block-saved', function(e){
        var id = e.detail && parseInt(e.detail.id, 10);
        if (id) refreshBlock(id);
    });

    // режим просмотра (?awzEdtView=1) выводится сервером (страница как для посетителя):
    // awzEditorCfg не выводится - остаётся только панель с кнопкой возврата в редактор
    var viewBar = document.querySelector('.awz-editor-view-bar');
    if (viewBar) {
        var viewReturn = viewBar.querySelector('.awz-editor-view-return');
        if (viewReturn) {
            viewReturn.addEventListener('click', function(){
                window.location.href = buildModeUrl(VIEW_MODE_PARAM, false);
            });
        }
        return;
    }

    // режим предпросмотра отката (?awzEdtRollback=<versionId>) выводится сервером
    // (editor.page): страница версии - только просмотр, контролы/панель редактора не нужны
    var rollbackPage = document.querySelector('.awz-editor-rollback-page');
    if (rollbackPage) {
        initRollbackPage(rollbackPage);
        return;
    }

    var blocks = document.querySelectorAll('.awz-editor-block[data-block-id]');
    blocks.forEach(function(node){
        initBlockControls(node);
    });

    // нижняя панель страницы: переключатель ширины (разрешения) + иконки действий справа;
    // внутри iframe предпросмотра панель не дублируется (она уже есть в родителе)
    var page = document.querySelector('.awz-editor-page');
    if (page && window.awzEditorCfg && window.awzEditorCfg.elementId && !isFrameMode()) {
        var toolbar = document.createElement('div');
        toolbar.className = 'awz-editor-page-toolbar';
        // верхняя строка: лого редактора + кнопки действий
        var top = document.createElement('div');
        top.className = 'awz-editor-toolbar-top';
        var logo = document.createElement('div');
        logo.className = 'awz-editor-logo';
        logo.title = 'AWZ редактор';
        top.appendChild(logo);
        toolbar.appendChild(top);

        var actions = document.createElement('div');
        actions.className = 'awz-editor-page-actions';
        if (cfgFlag('canAdd')) {
            var addBtn = document.createElement('button');
            addBtn.type = 'button';
            addBtn.className = 'awz-editor-add-btn awz-editor-icon-btn awz-editor-page-add-btn';
            addBtn.title = 'Добавить блок';
            addBtn.setAttribute('aria-label', 'Добавить блок');
            addBtn.innerHTML = pageIcon('add');
            actions.appendChild(addBtn);
            addBtn.addEventListener('click', function(){
                api('sectionList', {}).then(function(res){
                    var sections = (res.data && res.data.sections) || [];
                    var render = function(list){ window.showPicker(list); };
                    // системные категории: группы блоков из реестра/шаблоны/разделы
                    // системного ИБ блоков
                    var sys = sections.filter(function(s){ return !s || !s.iblock; });
                    if (sys.length){
                        render(sys);
                    } else {
                        // нет ни одной группы/шаблона — палитра из типов блоков
                        api('itemTypes', {}).then(function(res2){
                            var items = (res2.data.types || []).map(function(t){
                                return {
                                    id: 0,
                                    type: t.code,
                                    name: t.title,
                                    description: t.description,
                                    svg: t.svg || ''
                                };
                            });
                            render([{ id: 'types', name: 'Новые блоки', items: items }]);
                        });
                    }
                });
            });
        }
        if (cfgFlag('canRollback')) {
            var verBtn = document.createElement('button');
            verBtn.type = 'button';
            verBtn.className = 'awz-editor-add-btn awz-editor-icon-btn awz-editor-page-versions-btn';
            verBtn.title = 'Версии страницы';
            verBtn.setAttribute('aria-label', 'Версии страницы');
            verBtn.innerHTML = pageIcon('versions');
            actions.appendChild(verBtn);
            verBtn.addEventListener('click', function(){ openPageVersions(); });
        }
        if (cfgFlag('canRights')) {
            var rightsBtn = document.createElement('button');
            rightsBtn.type = 'button';
            rightsBtn.className = 'awz-editor-add-btn awz-editor-icon-btn awz-editor-page-rights-btn';
            rightsBtn.title = 'Права на страницу';
            rightsBtn.setAttribute('aria-label', 'Права на страницу');
            rightsBtn.innerHTML = pageIcon('rights');
            actions.appendChild(rightsBtn);
            rightsBtn.addEventListener('click', function(){ openPageRights(); });
        }
        if (cfgFlag('canSort')) {
            var gridBtn = document.createElement('button');
            gridBtn.type = 'button';
            gridBtn.className = 'awz-editor-add-btn awz-editor-icon-btn awz-editor-page-grid-btn';
            gridBtn.title = 'Сетка страницы (HTML)';
            gridBtn.setAttribute('aria-label', 'Сетка страницы (HTML)');
            gridBtn.innerHTML = pageIcon('grid');
            actions.appendChild(gridBtn);
            gridBtn.addEventListener('click', function(){ openPageLayout(); });
        }
        // режим просмотра: скрывает все контролы редактирования, показывает страницу как посетитель
        var viewBtn = document.createElement('button');
        viewBtn.type = 'button';
        viewBtn.className = 'awz-editor-add-btn awz-editor-icon-btn awz-editor-page-view-btn';
        viewBtn.title = 'Режим просмотра';
        viewBtn.setAttribute('aria-label', 'Режим просмотра');
        viewBtn.setAttribute('aria-pressed', 'false');
        viewBtn.innerHTML = pageIcon('view');
        actions.appendChild(viewBtn);
        viewBtn.addEventListener('click', function(){
            toggleViewMode(viewBtn);
        });
        if (actions.childNodes.length) {
            top.appendChild(actions);
        }
        // список разрешений — в той же строке, справа от кнопок действий
        top.appendChild(buildWidthBar());
        // страница выключена для гостя: красная ссылка-предупреждение,
        // клик открывает попап прав страницы
        if (!cfgFlag('guestView')) {
            var guestOff = document.createElement('a');
            guestOff.href = '#';
            guestOff.className = 'awz-editor-page-guest-off';
            guestOff.textContent = 'Показ отключен';
            guestOff.title = 'Страница не включена для гостей — нажмите, чтобы открыть права доступа';
            guestOff.addEventListener('click', function(e){
                e.preventDefault();
                openPageRights();
            });
            top.appendChild(guestOff);
        }
        page.appendChild(toolbar);
        // ширина сохранена в урле - сразу открываем предпросмотр устройства
        if (!isAdminPage() && getWidthParam()) applyDeviceFrame(getWidthParam());
    }

    // Режим предпросмотра отката страницы (?awzEdtRollback=<versionId>): вид версии
    // (только просмотр), кнопка «Подтвердить откат» - только при праве отката.
    function initRollbackPage(root){
        if (!root || root.__awzRollbackInit) return;
        root.__awzRollbackInit = true;
        var confirmBtn = root.querySelector('.awz-editor-rollback-pageconfirm');
        if (!confirmBtn) return;
        var versionId = parseInt(confirmBtn.getAttribute('data-version-id') || root.getAttribute('data-version-id') || '0', 10) || 0;
        if (!versionId) return;
        confirmBtn.addEventListener('click', function(){
            if (confirmBtn.disabled) return;
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Откат…';
            api('versionRestore', {versionId: versionId}).then(function(){
                var url;
                try {
                    url = new URL(window.location.href);
                    url.searchParams.delete('awzEdtRollback');
                    url.searchParams.delete('awzEdtFrame');
                    window.location.href = url.toString();
                } catch (e) {
                    window.location.href = window.location.pathname;
                }
            }).catch(function(res){
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Подтвердить откат';
                alert(apiErrorText(res, 'Ошибка отката'));
            });
        });
    }

    // модалка «Версии страницы»: список снимков, откат (право canRollback)
    function openPageVersions(){
        var pageId = getPageId();
        api('versionsGet', {id: pageId}).then(function(res){
            var data = res.data || {};
            var canRollback = data.canRollback !== 'N';
            var versions = data.versions || [];
            var overlay = document.createElement('div');
            overlay.className = 'awz-editor-modal-overlay';
            var html = '<div class="awz-editor-modal awz-editor-page-versions-modal">';
            html += '<div class="awz-editor-modal-head"><b>Версии страницы</b><span class="awz-editor-modal-close">×</span></div>';
            html += '<div class="awz-editor-page-rights-body awz-editor-versions-body">';
            if (!versions.length) {
                html += '<div class="awz-editor-page-rights-empty">Версий пока нет — они появятся после изменений страницы.</div>';
            } else {
                if (!canRollback) html += '<div class="awz-editor-page-rights-empty">Право отката не выдано (настройте роль или права страницы)</div>';
                html += '<div class="awz-editor-versions-list">';
                versions.forEach(function(v){
                    html += '<div class="awz-editor-versions-row" data-version-id="' + parseInt(v.id, 10) + '">'
                        + '<span class="awz-editor-versions-num">#' + parseInt(v.num, 10) + '</span>'
                        + '<span class="awz-editor-versions-date">' + escHtml((v.date || '').replace('T', ' ')) + '</span>'
                        + '<span class="awz-editor-versions-user">' + escHtml(v.user || '') + '</span>'
                        + (v.comment ? '<span class="awz-editor-versions-comment">' + escHtml(v.comment) + '</span>' : '')
                        + (canRollback ? '<button type="button" class="awz-editor-versions-restore" data-version-id="' + parseInt(v.id, 10) + '">Откатить</button>' : '')
                        + '</div>';
                });
                html += '</div>';
            }
            html += '</div>';
            html += '<div class="awz-editor-page-rights-foot"><button type="button" class="awz-editor-page-rights-cancel">Закрыть</button></div></div>';
            overlay.innerHTML = html;
            document.body.appendChild(overlay);
            var remove = function(){ overlay.remove(); };
            overlay.querySelector('.awz-editor-modal-close').addEventListener('click', remove);
            overlay.querySelector('.awz-editor-page-rights-cancel').addEventListener('click', remove);
            overlay.addEventListener('click', function(e){ if (e.target === overlay) remove(); });
            overlay.addEventListener('click', function(e){
                var b = e.target && e.target.closest ? e.target.closest('.awz-editor-versions-restore') : null;
                if (!b) return;
                e.preventDefault();
                // откат: страница открывается с параметром awzEdtRollback=<versionId> -
                // сервер выводит страницу в виде версии (только просмотр), на странице
                // кнопка «Подтвердить откат» (право отката проверяется на предпросмотре)
                var versionId = parseInt(b.getAttribute('data-version-id'), 10) || 0;
                if (!versionId) return;
                window.location.href = buildRollbackPageUrl(versionId);
            });
        }).catch(function(res){
            alert(apiErrorText(res, 'Не удалось загрузить версии страницы') + (pageId ? ' (id ' + pageId + ')' : ''));
        });
    }

    // URL страницы в режиме предпросмотра отката к версии: текущий адрес + awzEdtRollback=<versionId>
    function buildRollbackPageUrl(versionId){
        try {
            var url = new URL(window.location.href);
            url.searchParams.delete(EDITOR_WIDTH_PARAM);
            url.searchParams.delete('awzEdtFrame');
            url.searchParams.set('awzEdtRollback', String(versionId));
            url.hash = '';
            return url.toString();
        } catch (e) {
            return window.location.pathname + '?awzEdtRollback=' + encodeURIComponent(versionId);
        }
    }


    // модалка «Сетка страницы»: HTML с макросами {BLOCK_N} / {BLOCKS} -
    // раскладка блоков по своей разметке; лишние блоки выводятся после сетки
    function openPageLayout(){
        var pageId = getPageId();
        api('pageLayoutGet', {id: pageId}).then(function(res){
            var layout = (res.data && res.data.layout) || '';
            var overlay = document.createElement('div');
            overlay.className = 'awz-editor-modal-overlay';
            var html = '<div class="awz-editor-modal awz-editor-page-grid-modal">';
            html += '<div class="awz-editor-modal-head"><b>Сетка страницы (HTML)</b><span class="awz-editor-modal-close">×</span></div>';
            html += '<div class="awz-editor-page-rights-body">';
            html += '<div style="margin-bottom:8px;">HTML разметки страницы. Блоки вставляются по макросам:</div>';
            html += '<div style="margin-bottom:8px;"><code>{BLOCK_1}</code>, <code>{BLOCK_2}</code>… — HTML блока №N в порядке страницы; <code>{BLOCKS}</code> — все блоки, не попавшие в макросы. Блоков больше, чем макросов, — остаток выводится после сетки (новой строкой снизу). Пустое поле — обычный вывод блоков подряд.</div>';
            html += '<textarea class="awz-editor-grid-html" style="width:100%;min-height:220px;font-family:monospace;font-size:12px;white-space:pre;" spellcheck="false"></textarea>';
            html += '</div>';
            html += '<div class="awz-editor-page-rights-foot"><button type="button" class="awz-editor-page-grid-save">Сохранить</button><button type="button" class="awz-editor-page-rights-cancel">Отмена</button></div></div>';
            overlay.innerHTML = html;
            document.body.appendChild(overlay);
            var ta = overlay.querySelector('.awz-editor-grid-html');
            ta.value = layout;
            var remove = function(){ overlay.remove(); };
            overlay.querySelector('.awz-editor-modal-close').addEventListener('click', remove);
            overlay.querySelector('.awz-editor-page-rights-cancel').addEventListener('click', remove);
            overlay.addEventListener('click', function(e){ if (e.target === overlay) remove(); });
            overlay.querySelector('.awz-editor-page-grid-save').addEventListener('click', function(){
                var btn = overlay.querySelector('.awz-editor-page-grid-save');
                btn.disabled = true;
                api('pageLayoutSave', {id: pageId, layout: ta.value}).then(function(){
                    remove();
                    window.location.reload();
                }).catch(function(){
                    btn.disabled = false;
                });
            });
        }).catch(function(res){
            alert(apiErrorText(res, 'Не удалось загрузить сетку страницы') + (pageId ? ' (id ' + pageId + ')' : ''));
        });
    }

    function openPageRights(){
        var pageId = getPageId();
        api('pageRightsGet', {id: pageId}).then(function(res){
            var data = res.data || {};
            var roles = data.roles || [];
            var canEdit = data.canEditRight !== 'N';
            var labels = data.rights || {};
            var shortLabels = {view: 'просмотр', delete: 'удаление', add: 'добавление', sort: 'сортировка', rollback: 'откат'};
            var order = ['view', 'delete', 'add', 'sort', 'rollback'];
            var overlay = document.createElement('div');
            overlay.className = 'awz-editor-modal-overlay';
            var html = '<div class="awz-editor-modal awz-editor-page-rights-modal">';
            html += '<div class="awz-editor-modal-head"><b>Права на страницу</b><span class="awz-editor-modal-close">×</span></div>';
            html += '<div class="awz-editor-page-rights-body"><div class="awz-rights">';
            if (!roles.length) {
                html += '<div class="awz-editor-page-rights-empty">Роли не настроены</div>';
            } else {
                html += '<b>Права по ролям</b>';
                if (!canEdit) html += ' <span class="awz-rights-ro">(только просмотр)</span>';
                html += '<div class="awz-rights-table awz-rights-table-page"><div class="awz-rights-head">';
                html += '<span class="awz-rights-role">Роль</span>';
                order.forEach(function(right){
                    html += '<span class="awz-rights-col">' + escHtml(shortLabels[right] || labels[right] || right) + '</span>';
                });
                html += '</div>';
                roles.forEach(function(r, idx){
                    var isGuest = String(r.role || '').toLowerCase() === 'гость';
                    var ro = r.obsolete === 'Y' ? ' <span class="awz-editor-page-rights-obsolete">(устарела)</span>' : '';
                    html += '<div class="awz-rights-row awz-page-rights-row' + (isGuest ? ' awz-page-rights-row-guest' : '') + '" data-role="' + escHtml(r.role) + '">';
                    html += '<span class="awz-rights-role">' + escHtml(r.role) + ro + '</span>';
                    order.forEach(function(right){
                        var id = 'awz-page-right-' + idx + '-' + right;
                        var isGlobal = !!(r.global && r.global[right]);
                        if (isGuest) {
                            // роль «Гость»: редактируется только «просмотр»,
                            // остальные права заблокированы всегда
                            var guestChecked = right === 'view' && (!r.access || r.access[right] !== 'N') ? ' checked' : '';
                            var guestDisabled = (canEdit && right === 'view') ? '' : ' disabled';
                            var guestTitle = right === 'view' ? '' : ' title="Роль «Гость»: доступен только просмотр"';
                            html += '<div class="form-check form-switch awz-rights-switch">'
                                + '<input class="form-check-input awz-page-right" type="checkbox" role="switch" data-right="' + right + '" id="' + id + '"' + guestChecked + guestDisabled + guestTitle + '>'
                                + '<label class="form-check-label" for="' + id + '">' + escHtml(shortLabels[right] || labels[right] || right) + '</label>'
                                + '</div>';
                            return;
                        }
                        // право, заданное роли глобально, заблокировано для правки,
                        // локальное значение страницы переопределяет остальные
                        var checked = (isGlobal || (r.access && r.access[right] === 'Y')) ? ' checked' : '';
                        var disabled = (canEdit && !isGlobal) ? '' : ' disabled';
                        var title = isGlobal ? ' title="Право задано глобально для роли"' : '';
                        html += '<div class="form-check form-switch awz-rights-switch">'
                            + '<input class="form-check-input awz-page-right" type="checkbox" role="switch" data-right="' + right + '" id="' + id + '"' + checked + disabled + title + '>'
                            + '<label class="form-check-label" for="' + id + '">' + escHtml(shortLabels[right] || labels[right] || right) + '</label>'
                            + '</div>';
                    });
                    html += '</div>';
                });
                html += '</div>';
            }
            html += '</div></div>';
            html += '<div class="awz-editor-page-rights-foot">';
            if (canEdit) html += '<button type="button" class="awz-editor-page-rights-save">Сохранить</button>';
            html += '<button type="button" class="awz-editor-page-rights-cancel">Отмена</button>';
            html += '</div></div>';
            overlay.innerHTML = html;
            document.body.appendChild(overlay);
            var remove = function(){ overlay.remove(); };
            overlay.querySelector('.awz-editor-modal-close').addEventListener('click', remove);
            overlay.querySelector('.awz-editor-page-rights-cancel').addEventListener('click', remove);
            overlay.addEventListener('click', function(e){ if (e.target === overlay) remove(); });
            var saveBtn = overlay.querySelector('.awz-editor-page-rights-save');
            if (saveBtn) {
                saveBtn.addEventListener('click', function(){
                    var access = {};
                    overlay.querySelectorAll('.awz-page-rights-row[data-role]').forEach(function(row){
                        var role = row.getAttribute('data-role');
                        var isGuest = row.classList.contains('awz-page-rights-row-guest');
                        access[role] = {};
                        if (isGuest) {
                            // роль «Гость»: только просмотр; выключенный просмотр
                            // сохраняем как явное "N" (иначе сработал бы дефолт гостя)
                            var v = row.querySelector('.awz-page-right[data-right="view"]');
                            access[role]['view'] = (v && v.checked) ? 'Y' : 'N';
                            return;
                        }
                        row.querySelectorAll('.awz-page-right').forEach(function(chk){
                            access[role][chk.getAttribute('data-right')] = chk.checked ? 'Y' : 'N';
                        });
                    });
                    saveBtn.disabled = true;
                    api('pageRightsSave', {id: pageId, access: access}).then(function(){
                        remove();
                        window.location.reload();
                    }).catch(function(){
                        saveBtn.disabled = false;
                    });
                });
            }
        }).catch(function(res){
            alert(apiErrorText(res, 'Не удалось загрузить права страницы') + (pageId ? ' (id ' + pageId + ')' : ''));
        });
    }

/**
 * Слайдер BX.SidePanel со страницей редактирования блока (контроллер editPage).
 * Сохранение и обновление блока - на странице слайдера (событие в родителя);
 * после закрытия фиксируем состав страницы без перезагрузки.
 */
function openEditSlider(url, onClose){
    if (!BX.SidePanel || !BX.SidePanel.Instance) {
        if (window.console) console.error('awz.editor: BX.SidePanel не загружен (расширение ui.sidepanel-content)');
        return;
    }
    // выбранная ширина передается в слайдер: настройки блока откроются на нужном брейкпоинте
    var w = getWidthParam();
    if (w) url += (url.indexOf('?') >= 0 ? '&' : '?') + 'awzEdtW=' + w;
    BX.SidePanel.Instance.open(url, {
        width: 1060,
        // не подменяем адрес основной страницы (иначе по F5 слайдер открывается заново)
        allowChangeHistory: false,
        events: {
            onClose: function(){
                if (onClose) onClose();
            }
        }
    });
}

function pickBlock(itemId, type, copy, config){
    var data = {parentId: window.awzEditorCfg.elementId, copy: itemId > 0 ? (copy === 0 ? 0 : 1) : 1};
    if (itemId > 0) data.itemId = itemId;
    if (type) data.type = type;
    if (config && typeof config === 'object') {
        Object.keys(config).forEach(function(k){ data[k] = config[k]; });
    }
    api('itemAdd', data).then(function(res){
        close();
        var data = res.data;
        // страница настроек от контроллера; после закрытия - фиксация состава и обновление блока
        openEditSlider(
            '/bitrix/admin/awz_editor_block_edit.php?ID=' + data.id + '&lang=' + (BX.message.LANGUAGE_ID || 'ru'),
            function(){ saveOrderAndRefresh(data.id); }
        );
    });
}

function saveOrderAndRefresh(newId){
    var ids = Array.prototype.map.call(
        document.querySelectorAll('.awz-editor-page .awz-editor-block[data-block-id]'),
        function(n){ return parseInt(n.getAttribute('data-block-id'), 10); }
    );
    if (newId && ids.indexOf(newId) < 0) ids.push(newId);
    syncIds(ids);
    api('itemsSave', {
        iblockId: window.awzEditorCfg.iblockId,
        elementId: window.awzEditorCfg.elementId,
        propertyId: window.awzEditorCfg.propertyId,
        items: JSON.stringify(ids)
    }).then(function(){
        if (newId) refreshBlock(newId);
    });
}

function close(){
    var o = document.querySelector('.awz-editor-modal-overlay');
    if (o) o.remove();
}

window.showPicker = function(sections){
    close();
    var overlay = document.createElement('div');
    overlay.className = 'awz-editor-modal-overlay';
    var html = '<div class="awz-editor-modal">';
    html += '<div class="awz-editor-modal-head"><b>Добавить блок</b><span class="awz-editor-modal-close">×</span></div>';
    html += '<div class="awz-editor-modal-body"><div class="awz-editor-modal-sections"></div><div class="awz-editor-modal-cards"></div></div>';
    html += '</div>';
    overlay.innerHTML = html;
    document.body.appendChild(overlay);
    var cardsEl = overlay.querySelector('.awz-editor-modal-cards');
    var secsEl = overlay.querySelector('.awz-editor-modal-sections');
    overlay.querySelector('.awz-editor-modal-close').addEventListener('click', close);
    sections = Array.isArray(sections) ? sections : [];
    var secNodes = [];
    var renderSec = function(s){
        cardsEl.innerHTML = '';
        if (s.broken || s.note) {
            var note = document.createElement('div');
            note.className = 'awz-editor-modal-note' + (s.broken ? ' awz-editor-modal-note-broken' : '');
            note.textContent = s.note || 'Блоки с повреждёнными идентификаторами: их тип не найден в реестре блоков. Такие блоки следует удалить.';
            cardsEl.appendChild(note);
        }
        (s.items || []).forEach(function(it){
            var card = document.createElement('div');
            card.className = 'awz-editor-modal-card';
            var h = '';
            if (it.id > 0){
                // готовый блок: клик по карточке - копия (кнопки «переиспользовать/копировать» не выводим)
                h += it.preview || it.svg || '';
                h += '<div class="awz-editor-modal-card-name">' + it.name + '</div>';
                h += '<div class="awz-editor-modal-card-desc">' + (it.description || '') + '</div>';
            } else {
                h += it.preview || it.svg || '';
                h += '<div class="awz-editor-modal-card-name">+ ' + it.name + '</div>';
                h += '<div class="awz-editor-modal-card-desc">' + (it.description || '') + '</div>';
            }
            if (s.broken && it.id > 0) {
                h += '<div class="awz-editor-modal-card-btns"><button type="button" class="awz-editor-modal-btn awz-editor-modal-btn-del">Удалить</button></div>';
            }
            card.innerHTML = h;
            if (s.broken) {
                // блок с повреждённым типом: только копирование не работает, карточка - с кнопкой «Удалить»
                card.setAttribute('data-type', it.type || '');
                var delBtn = card.querySelector('.awz-editor-modal-btn-del');
                if (delBtn) {
                    delBtn.addEventListener('click', function(e){
                        e.stopPropagation();
                        if (!confirm('Удалить блок «' + it.name + '» без возможности восстановления?')) return;
                        delBtn.disabled = true;
                        api('itemDeleteTemplate', {id: it.id}).then(function(){
                            s.items = (s.items || []).filter(function(x){ return x.id !== it.id; });
                            if (s.items.length) {
                                renderSec(s);
                            } else {
                                var idx = sections.indexOf(s);
                                if (idx >= 0) {
                                    sections.splice(idx, 1);
                                    if (secNodes[idx]) {
                                        secNodes[idx].parentNode.removeChild(secNodes[idx]);
                                        secNodes.splice(idx, 1);
                                    }
                                    if (sections.length) renderSec(sections[Math.min(idx, sections.length - 1)]);
                                    else cardsEl.innerHTML = '';
                                }
                            }
                        }).catch(function(res){
                            delBtn.disabled = false;
                            alert(apiErrorText(res, 'Не удалось удалить блок') + ' (id ' + it.id + ')');
                        });
                    });
                }
                cardsEl.appendChild(card);
                return;
            }
            if (it.iblockId) {
                // элемент инфоблока: блок-«Компонент» с привязкой к элементу и ИБ
                card.addEventListener('click', function(){
                    pickBlock(0, 'component', 1, {iblockId: parseInt(it.iblockId, 10) || 0, sourceItemId: parseInt(it.id, 10) || 0});
                });
            } else if (it.id > 0){
                card.addEventListener('click', function(){ pickBlock(it.id, it.type, 1); });
            } else {
                card.addEventListener('click', function(){ pickBlock(it.id, it.type); });
            }
            cardsEl.appendChild(card);
        });
        secsEl.querySelectorAll('.awz-editor-modal-sec').forEach(function(b){ b.classList.remove('active'); });
        var b = secsEl.querySelector('.awz-editor-modal-sec[data-id="' + s.id + '"]');
        if (b) b.classList.add('active');
    };
    sections.forEach(function(s){
        var b = document.createElement('div');
        b.className = 'awz-editor-modal-sec';
        b.setAttribute('data-id', s.id);
        b.textContent = s.name || 'Без названия';
        b.addEventListener('click', function(){ renderSec(s); });
        secsEl.appendChild(b);
        secNodes.push(b);
    });
    if (sections.length) renderSec(sections[0]);
};

    // восстановление ширины из урла (?awzEdtW=...) — до первого рендера блоков не критично
    applyEditorWidth(getWidthParam());

    });
})();

