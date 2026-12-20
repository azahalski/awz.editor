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
        rights: '<svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M8 1.5 2.5 3.7v3.8c0 3.1 2.1 5.6 5.5 7 3.4-1.4 5.5-3.9 5.5-7V3.7L8 1.5zm0 1.6 4 1.6v2.8c0 2.4-1.5 4.4-4 5.6-2.5-1.2-4-3.2-4-5.6V4.7l4-1.6z"/><path d="M7.2 9.9 5.4 8.1l1.1-1.1.7.7 2.3-2.3 1.1 1.1-3.4 3.4z"/></svg>'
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
                    var sections = res.data.sections || [];
                    var render = function(list){ window.showPicker(list); };
                    if (sections.length){
                        render(sections);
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
        if (actions.childNodes.length) {
            top.appendChild(actions);
        }
        // список разрешений — в той же строке, справа от кнопок действий
        top.appendChild(buildWidthBar());
        page.appendChild(toolbar);
        // фиксация панели у нижнего края, когда она не видна в окне (настройка модуля)
        if (cfgFlag('toolbarFixed')) initToolbarFixed(toolbar);
        // ширина сохранена в урле - сразу открываем предпросмотр устройства
        if (!isAdminPage() && getWidthParam()) applyDeviceFrame(getWidthParam());
    }

    // фиксация панели редактора у нижнего края: пока панель видна в окне — она на своём месте
    // (position:relative), как только уезжает за пределы видимой области — position:fixed
    // у нижнего края окна; класс awz-editor-page-toolbar-fixed переключается по положению.
    function initToolbarFixed(toolbar){
        if (!toolbar || toolbar.__awzFixedInit) return;
        toolbar.__awzFixedInit = true;
        var fixedCls = 'awz-editor-page-toolbar-fixed';
        var marker = document.createElement('div');
        marker.className = 'awz-editor-page-toolbar-marker';
        marker.style.cssText = 'height:0;margin:0;padding:0;border:0';
        // маркер ставится перед панелью — в фиксированном состоянии он занимает её место в потоке
        toolbar.parentNode.insertBefore(marker, toolbar);
        var update = function(){
            var rect = marker.getBoundingClientRect();
            var vh = window.innerHeight || document.documentElement.clientHeight || 0;
            var fixed = rect.bottom <= 0 || rect.top >= vh;
            if (fixed ? !toolbar.classList.contains(fixedCls) : toolbar.classList.contains(fixedCls)) {
                toolbar.classList.toggle(fixedCls, fixed);
            }
            if (fixed) {
                toolbar.style.bottom = '0';
                toolbar.style.left = '50%';
                toolbar.style.right = 'auto';
                toolbar.style.transform = 'translateX(-50%)';
                toolbar.style.margin = '0';
                toolbar.style.top = 'auto';
            } else {
                toolbar.style.bottom = '';
                toolbar.style.left = '';
                toolbar.style.right = '';
                toolbar.style.transform = '';
                toolbar.style.margin = '';
                toolbar.style.top = '';
            }
        };
        var raf = 0;
        var onScroll = function(){
            if (raf) return;
            raf = (window.requestAnimationFrame || window.setTimeout)(function(){
                raf = 0;
                update();
            }, 50);
        };
        window.addEventListener('scroll', onScroll, {passive: true});
        window.addEventListener('resize', onScroll, {passive: true});
        update();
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
                if (!confirm('Откатить страницу к этой версии? Состав и порядок блоков будут восстановлены, удалённые блоки пересозданы. Текущее состояние сохранится как новая версия.')) return;
                b.disabled = true;
                api('versionRestore', {versionId: b.getAttribute('data-version-id')}).then(function(){
                    remove();
                    window.location.reload();
                }).catch(function(res){
                    b.disabled = false;
                    var msg = (res && res.errors && res.errors[0] && res.errors[0].message) || 'Ошибка отката';
                    alert(msg);
                });
            });
        }).catch(function(res){
            alert(apiErrorText(res, 'Не удалось загрузить версии страницы') + (pageId ? ' (id ' + pageId + ')' : ''));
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
                    var ro = r.obsolete === 'Y' ? ' <span class="awz-editor-page-rights-obsolete">(устарела)</span>' : '';
                    html += '<div class="awz-rights-row awz-page-rights-row" data-role="' + escHtml(r.role) + '">';
                    html += '<span class="awz-rights-role">' + escHtml(r.role) + ro + '</span>';
                    order.forEach(function(right){
                        var id = 'awz-page-right-' + idx + '-' + right;
                        var isGlobal = !!(r.global && r.global[right]);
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
                        access[role] = {};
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

function pickBlock(itemId, type, copy){
    var data = {parentId: window.awzEditorCfg.elementId, copy: itemId > 0 ? (copy === 0 ? 0 : 1) : 1};
    if (itemId > 0) data.itemId = itemId;
    if (type) data.type = type;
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
    var renderSec = function(s){
        cardsEl.innerHTML = '';
        (s.items || []).forEach(function(it){
            var card = document.createElement('div');
            card.className = 'awz-editor-modal-card';
            var h = '';
            if (it.id > 0){
                // готовый блок: клик по карточке - копия; кнопки под описанием:
                // «Переиспользовать» - добавить тот же блок, «Копировать» - создать копию
                h += it.preview || it.svg || '';
                h += '<div class="awz-editor-modal-card-name">' + it.name + '</div>';
                h += '<div class="awz-editor-modal-card-desc">' + (it.description || '') + '</div>';
                h += '<div class="awz-editor-modal-card-btns">'
                    + '<button type="button" class="awz-editor-modal-btn" data-act="reuse" title="Добавить на страницу этот же блок">⟳ Переиспользовать</button>'
                    + '<button type="button" class="awz-editor-modal-btn" data-act="copy" title="Создать копию блока и добавить на страницу">⧉ Копировать</button>'
                    + '</div>';
            } else {
                h += it.preview || it.svg || '';
                h += '<div class="awz-editor-modal-card-name">+ ' + it.name + '</div>';
                h += '<div class="awz-editor-modal-card-desc">' + (it.description || '') + '</div>';
            }
            card.innerHTML = h;
            if (it.id > 0){
                card.querySelector('[data-act="reuse"]').addEventListener('click', function(e){
                    e.stopPropagation();
                    pickBlock(it.id, it.type, 0);
                });
                card.querySelector('[data-act="copy"]').addEventListener('click', function(e){
                    e.stopPropagation();
                    pickBlock(it.id, it.type, 1);
                });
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
    });
    if (sections.length) renderSec(sections[0]);
};

    // восстановление ширины из урла (?awzEdtW=...) — до первого рендера блоков не критично
    applyEditorWidth(getWidthParam());

    });
})();

