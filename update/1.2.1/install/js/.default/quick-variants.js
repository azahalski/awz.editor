/* Быстрые варианты значений полей в форме блока: компактная иконка у заголовка поля, варианты - всплывающим списком с добавлением и удалением */
(function(){
'use strict';

if (window.awzQuickInit && window.awzQuickBound) {
    return;
}
window.awzQuickBound = true;

// варианты сквозные: кеш по коду параметра (общий для всех блоков)
var cache = {};

function ctxId(el){
    if (window.awzQuickId) return parseInt(window.awzQuickId, 10) || 0;
    if (window.awzId) return parseInt(window.awzId, 10) || 0;
    var c = el && el.closest ? el.closest('[data-id]') : null;
    if (c) return parseInt(c.getAttribute('data-id'), 10) || 0;
    return 0;
}

function blockType(el){
    if (window.awzQuickType) return String(window.awzQuickType);
    var c = el && el.closest ? el.closest('[data-awz-type]') : null;
    return c ? (c.getAttribute('data-awz-type') || '') : '';
}

function post(action, data, cb){
    var fd = new FormData();
    Object.keys(data || {}).forEach(function(k){ fd.append(k, data[k]); });
    fetch('/bitrix/services/main/ajax.php?action=awz:editor.api.editor.' + action, {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
    }).then(function(r){ return r.json(); }).then(function(res){
        cb(null, res);
    }).catch(function(err){
        cb(err || new Error('Network error'));
    });
}

function sessid(){
    if (window.awzSessid) return window.awzSessid;
    if (window.BX && typeof BX.bitrix_sessid === 'function') {
        try { return BX.bitrix_sessid(); } catch (e) {}
    }
    return '';
}

function isEligible(inp){
    if (!inp || !inp.getAttribute) return false;
    if (inp.getAttribute('data-awz-quick') === '1') return false;
    if (inp.getAttribute('data-no-quick') === '1') return false;
    if (inp.closest && inp.closest('[data-no-quick]')) return false;
    var tag = inp.tagName ? inp.tagName.toLowerCase() : '';
    if (tag !== 'input' && tag !== 'textarea' && tag !== 'select') return false;
    if (tag === 'input') {
        var type = (inp.getAttribute('type') || 'text').toLowerCase();
        if (['hidden','checkbox','radio','file','submit','button','image'].indexOf(type) !== -1) return false;
    }
    if (inp.disabled || inp.readOnly) return false;
    if (inp.closest && (inp.closest('.awz-sp-wrap') || inp.closest('.awz-cp-wrap') || inp.closest('.awz-quick-panel'))) return false;
    if (!inp.classList || !inp.classList.contains('awz-editor-input')) return false;
    var field = inp.getAttribute('data-field') || '';
    if (!/^[A-Z][A-Z0-9_]*$/.test(field)) return false;
    return true;
}

function findLabel(inp){
    // подпись поля: сначала метка виджета (.awz-sb-label) того же .awz-sb,
    // затем заголовок поля (.awz-field-head label / label внутри .awz-field)
    var sb = inp.closest ? inp.closest('.awz-sb') : null;
    if (sb) {
        var sbLbl = sb.querySelector('.awz-sb-label');
        if (sbLbl) return sbLbl;
    }
    var box = inp.closest ? inp.closest('.awz-field, .awz-editor-field, .awz-field-wrap') : null;
    if (!box) return null;
    var inpStyles = inp.closest('.awz-field-styles');
    var lbls = box.querySelectorAll('.awz-field-head label, .awz-sb-label, .awz-editor-field > label, .awz-field > label, label');
    for (var i = 0; i < lbls.length; i++) {
        var inStyles = lbls[i].closest ? lbls[i].closest('.awz-field-styles') : null;
        if (inpStyles ? inStyles === inpStyles : !inStyles) return lbls[i];
    }
    return null;
}

function inject(inp){
    if (!isEligible(inp)) return;
    var field = inp.getAttribute('data-field');
    inp.setAttribute('data-awz-quick', '1');

    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'awz-quick-btn';
    btn.title = 'Быстрые варианты — самые используемые значения';
    var bolt = document.createElement('span');
    bolt.className = 'awz-quick-bolt';
    bolt.textContent = '⚡';
    var count = document.createElement('span');
    count.className = 'awz-quick-count';
    btn.appendChild(bolt);
    btn.appendChild(count);

    var panel = document.createElement('div');
    panel.className = 'awz-quick-panel';

    var ctx = {
        inp: inp,
        btn: btn,
        panel: panel,
        field: field,
        id: ctxId(inp),
        type: blockType(inp)
    };
    btn._awzQuick = ctx;
    panel._awzQuick = ctx;

    // каждый инпут получает свои кнопку и панель: в одном .awz-field может быть
    // несколько полей (например, TITLE и TITLE_CLASS)
    var sbBox = inp.closest ? inp.closest('.awz-sb') : null;
    var fieldBox = inp.closest ? inp.closest('.awz-field') : null;
    var edBox = inp.closest ? inp.closest('.awz-editor-field') : null;
    var target = sbBox || fieldBox || edBox;
    var lbl = findLabel(inp);

    if (target) {
        target.classList.add('awz-quick');
        if (lbl) {
            // кнопка всегда внутри label поля (awz-sb-label / awz-field-head label)
            lbl.insertBefore(btn, lbl.firstChild);
        } else {
            target.insertBefore(btn, target.firstChild);
        }
        target.appendChild(panel);
    } else {
        var wrap = document.createElement('span');
        wrap.className = 'awz-quick awz-quick-inline';
        wrap.appendChild(btn);
        wrap.appendChild(panel);
        if (inp.nextSibling) inp.parentNode.insertBefore(wrap, inp.nextSibling);
        else inp.parentNode.appendChild(wrap);
    }
}

function scan(){
    try {
        var list = document.querySelectorAll('input.awz-editor-input[data-field], textarea.awz-editor-input[data-field], select.awz-editor-input[data-field]');
        list.forEach(function(inp){ inject(inp); });
    } catch (e) {}
}

function setPanel(ctx, html, show){
    if (html !== null) ctx.panel.innerHTML = html;
    ctx.panel.style.display = show ? 'flex' : 'none';
}

function renderVariants(ctx, variants){
    var panel = ctx.panel;
    panel.innerHTML = '';
    if (!variants.length) {
        var empty = document.createElement('span');
        empty.className = 'awz-quick-empty';
        empty.textContent = 'Пока нет вариантов — заполните поле и нажмите «добавить»';
        panel.appendChild(empty);
    } else {
        variants.forEach(function(v){
            var row = document.createElement('span');
            row.className = 'awz-quick-row';
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'awz-quick-item' + (v.type === 'manual' ? ' awz-quick-manual' : '');
            b.setAttribute('data-value', v.value);
            b.title = (v.type === 'manual' ? 'Свой вариант: ' : 'Подставить: ') + v.value;
            b.textContent = v.value.length > 70 ? v.value.slice(0, 67) + '…' : v.value;
            row.appendChild(b);
            var del = document.createElement('button');
            del.type = 'button';
            del.className = 'awz-quick-del';
            del.setAttribute('data-id', v.id);
            del.title = 'Удалить вариант' + (v.type === 'manual' ? '' : ' (авто)');
            del.textContent = '×';
            row.appendChild(del);
            panel.appendChild(row);
        });
    }
    var add = document.createElement('button');
    add.type = 'button';
    add.className = 'awz-quick-add';
    add.title = 'Запомнить текущее значение поля как свой вариант';
    add.textContent = '＋ добавить';
    panel.appendChild(add);
    panel.style.display = 'flex';
    var cnt = ctx.btn.querySelector('.awz-quick-count');
    if (cnt) cnt.textContent = variants.length ? '(' + variants.length + ')' : '';
}

function loadVariants(ctx, cb){
    var field = ctx.field;
    var key = field;
    if (cache[key]) { cb(null, cache[key]); return; }
    var id = ctx.id || ctxId(ctx.inp);
    var type = ctx.type || blockType(ctx.inp);
    if (!id && !type) { cb(new Error('No block context')); return; }
    post('quickVariantList', {id: id, blockType: type, field: field}, function(err, res){
        if (err || !res || res.status !== 'success') {
            var msg = (res && res.errors && res.errors.length) ? res.errors[0].message : 'Ошибка загрузки вариантов';
            cb(err || new Error(msg));
            return;
        }
        var variants = (res.data && res.data.variants) || [];
        cache[key] = variants;
        cb(null, variants);
    });
}

function applyValue(ctx, value){
    var inp = ctx.inp;
    if (!inp) return;
    if (inp.tagName && inp.tagName.toLowerCase() === 'select') {
        var ok = false;
        Array.prototype.forEach.call(inp.options || [], function(opt){
            if (String(opt.value) === String(value)) ok = true;
        });
        if (!ok) return;
        inp.value = value;
    } else {
        inp.value = value;
    }
    try {
        inp.dispatchEvent(new Event('input', {bubbles: true}));
        inp.dispatchEvent(new Event('change', {bubbles: true}));
    } catch (e) {}
    setPanel(ctx, null, false);
}

document.addEventListener('click', function(e){
    var t = e.target && e.target.closest ? e.target.closest('.awz-quick-btn, .awz-quick-item, .awz-quick-add, .awz-quick-del') : null;
    if (!t) return;
    var ctx = t._awzQuick;
    if (!ctx) {
        var p = t.closest ? t.closest('.awz-quick-panel') : null;
        ctx = p ? p._awzQuick : null;
    }
    if (!ctx) return;
    e.preventDefault();
    if (t.classList.contains('awz-quick-btn')) {
        if (ctx.panel.style.display === 'flex') {
            ctx.panel.style.display = 'none';
            return;
        }
        t.disabled = true;
        loadVariants(ctx, function(err, variants){
            t.disabled = false;
            if (err) {
                setPanel(ctx, '', true);
                var er = document.createElement('span');
                er.className = 'awz-quick-empty awz-quick-error';
                er.textContent = err.message || 'Ошибка';
                ctx.panel.appendChild(er);
                return;
            }
            renderVariants(ctx, variants);
        });
        return;
    }
    if (t.classList.contains('awz-quick-item')) {
        applyValue(ctx, t.getAttribute('data-value') || '');
        return;
    }
    if (t.classList.contains('awz-quick-del')) {
        t.disabled = true;
        post('quickVariantDelete', {id: t.getAttribute('data-id') || 0, sessid: sessid()}, function(err, res){
            if (err || !res || res.status !== 'success') {
                t.disabled = false;
                var dmsg = (res && res.errors && res.errors.length) ? res.errors[0].message : 'Не удалось удалить вариант';
                t.title = dmsg;
                return;
            }
            delete cache[ctx.field];
            loadVariants(ctx, function(err2, variants){
                if (!err2) renderVariants(ctx, variants);
            });
        });
        return;
    }
    if (t.classList.contains('awz-quick-add')) {
        var inp = ctx.inp;
        var value = inp ? String(inp.value || '').trim() : '';
        if (value === '') {
            if (inp && inp.focus) inp.focus();
            return;
        }
        t.disabled = true;
        post('quickVariantSave', {
            id: ctx.id || ctxId(ctx.inp),
            blockType: ctx.type || blockType(ctx.inp),
            field: ctx.field,
            value: value,
            sessid: sessid()
        }, function(err, res){
            t.disabled = false;
            if (err || !res || res.status !== 'success') {
                var msg = (res && res.errors && res.errors.length) ? res.errors[0].message : 'Не удалось сохранить вариант';
                t.textContent = msg;
                return;
            }
            delete cache[ctx.field];
            loadVariants(ctx, function(err2, variants){
                if (!err2) renderVariants(ctx, variants);
            });
        });
    }
}, true);

// клик вне виджета - закрыть открытые списки вариантов
document.addEventListener('click', function(e){
    if (e.target && e.target.closest && e.target.closest('.awz-quick-btn, .awz-quick-panel')) return;
    document.querySelectorAll('.awz-quick-panel').forEach(function(p){ p.style.display = 'none'; });
});

function initQuick(){
    scan();
}

window.awzQuickInit = initQuick;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function(){ initQuick(); });
} else {
    window.setTimeout(initQuick, 0);
}
window.addEventListener('load', function(){ initQuick(); });

// формы могут подгружаться ajax-ом (всплывашка конструктора) — лёгкий наблюдатель
if (window.MutationObserver && document.documentElement) {
    var timer = null;
    try {
        var mo = new MutationObserver(function(){
            if (timer) return;
            timer = window.setTimeout(function(){ timer = null; scan(); }, 150);
        });
        mo.observe(document.documentElement, {childList: true, subtree: true});
    } catch (e) {}
}
})();
