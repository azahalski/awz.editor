(function(){
'use strict';
var api = function(action, data){
    return BX.ajax.runAction('awz:editor.api.editor.' + action, {data: data || {}});
};
window.AwzEditorConstructor = {api: api};

function closest(node, selector){
    while (node && node !== document) {
        if (node.matches(selector)) return node;
        node = node.parentNode;
    }
    return null;
}

function refreshInput(root){
    var ids = Array.prototype.map.call(
        root.querySelectorAll('.awz-editor-block-row'),
        function(n){ return parseInt(n.getAttribute('data-id'), 10); }
    );
    var input = root.querySelector('.awz-editor-value');
    if (input) input.value = JSON.stringify(ids);
}

function rootOf(node){ return closest(node, '.awz-editor-constructor'); }

document.addEventListener('click', function(e){
    var up = closest(e.target, '.awz-editor-constructor .awz-editor-up');
    if (up) {
        e.preventDefault();
        var row = closest(up, '.awz-editor-block-row');
        row.parentNode.insertBefore(row, row.previousSibling);
        refreshInput(rootOf(row));
        return;
    }

    var down = closest(e.target, '.awz-editor-constructor .awz-editor-down');
    if (down) {
        e.preventDefault();
        var row = closest(down, '.awz-editor-block-row');
        if (row.nextSibling) { row.parentNode.insertBefore(row.nextSibling, row); }
        else { row.parentNode.appendChild(row); }
        refreshInput(rootOf(row));
        return;
    }

    var remove = closest(e.target, '.awz-editor-constructor .awz-editor-remove');
    if (remove) {
        e.preventDefault();
        if (!confirm('Удалить блок?')) return;
        var row = closest(remove, '.awz-editor-block-row');
        var root = rootOf(row);
        api('itemDelete', {id: row.getAttribute('data-id')}).then(function(){
            row.remove();
            refreshInput(root);
        });
        return;
    }

    var add = closest(e.target, '.awz-editor-constructor .awz-editor-add-block');
    if (add) {
        e.preventDefault();
        api('itemCreate', {sectionId: add.getAttribute('data-section'), type: add.getAttribute('data-type')}).then(function(res){
            var item = res.data;
            var root = rootOf(add);
            var list = root.querySelector('.awz-editor-blocks-list');
            var div = document.createElement('div');
            div.className = 'awz-editor-block-row';
            div.setAttribute('data-id', item.id);
            div.innerHTML =
                '<span class="awz-editor-block-title">' + item.name + ' [' + item.type + ']</span>' +
                '<span class="awz-editor-block-actions">' +
                '<a href="#" class="awz-editor-up">↑</a> ' +
                '<a href="#" class="awz-editor-down">↓</a> ' +
                '<a href="#" class="awz-editor-edit">изменить</a> ' +
                '<a href="#" class="awz-editor-remove">удалить</a>' +
                '</span>';
            list.appendChild(div);
            refreshInput(root);
        });
        return;
    }

    var edit = closest(e.target, '.awz-editor-constructor .awz-editor-edit');
    if (edit) {
        e.preventDefault();
        var id = closest(edit, '.awz-editor-block-row').getAttribute('data-id');
        api('itemLoad', {id: id}).then(function(res){
            var data = res.data;
            window.awzQuickId = data.id;
            var dlg = new BX.UI.Dialogs.MessageBox({
                title: data.title + ': ' + data.name,
                message: '<div class="awz-editor-edit-form" data-id="' + data.id + '">' + data.editHtml + data.rightsHtml + '</div>',
                buttons: BX.UI.Dialogs.MessageBoxButtons.OK_CANCEL,
                onOk: function(msgBox){
                    var content = msgBox.GetMessageBox().GetContent();
                    var params = {};
                    content.querySelectorAll('.awz-editor-input').forEach(function(inp){
                        params[inp.getAttribute('data-field')] = (inp.type === 'checkbox') ? (inp.checked ? 'Y' : '') : inp.value;
                    });
                    // стандартные параметры компонента SP[<code>] - сворачиваем в JSON
                    if (content.querySelector('.awz-sp-wrap')) {
                        var sp = {};
                        Object.keys(params).forEach(function(k){
                            var m = k.match(/^SP\[([^\]]+)\]$/);
                            if (!m) return;
                            sp[m[1]] = params[k];
                            delete params[k];
                        });
                        params.SP = JSON.stringify(sp);
                    }
                    // свои параметры (строки .awz-cp-row) - сворачиваем в JSON
                    if (content.querySelector('.awz-cp-wrap')) {
                        var cps = [];
                        content.querySelectorAll('.awz-cp-row').forEach(function(r){
                            var nI = r.querySelector('.awz-cp-name'), vI = r.querySelector('.awz-cp-val');
                            if (!nI || !vI) return;
                            var n = nI.value.trim();
                            if (n === '') return;
                            cps.push({NAME: n, VALUE: vI.value});
                        });
                        params.CUSTOM_PARAMS = JSON.stringify(cps);
                    }
                    api('itemSave', {id: data.id, params: params, name: data.name});
                    var access = {};
                    content.querySelectorAll('.awz-editor-rights-row').forEach(function(row){
                        var role = row.getAttribute('data-role');
                        access[role] = {};
                        row.querySelectorAll('.awz-editor-right').forEach(function(chk){
                            access[role][chk.getAttribute('data-right')] = chk.checked ? 'Y' : 'N';
                        });
                    });
                    api('rightsSave', {id: data.id, access: access});
                }
            });
            // обработчики виджетов панелей «Стили» живут в panels.js (window.awzSbInit).
            // Форма приходит ajax-ом со <script src=panels.js> внутри - через innerHTML
            // такие скрипты не выполняются, поэтому грузим файл явно и
            // инициализируем виджеты уже после вставки контента в DOM
            var showDlg = function(){
                dlg.Show();
                if (window.awzSbInit) window.awzSbInit();
                if (window.awzQuickInit) window.awzQuickInit();
            };
            var loadQuick = function(){
                if (window.awzQuickInit) { showDlg(); return; }
                var q = document.createElement('script');
                q.src = '/bitrix/js/awz.editor/.default/quick-variants.js';
                q.onload = showDlg;
                q.onerror = showDlg;
                document.head.appendChild(q);
            };
            if (window.awzSbInit) { loadQuick(); return; }
            var s = document.createElement('script');
            s.src = '/bitrix/js/awz.editor/.default/panels.js';
            s.onload = loadQuick;
            s.onerror = loadQuick;
            document.head.appendChild(s);
        });
        return;
    }

    // свои параметры компонента: добавление/удаление строк «код / значение»
    var cpBtn = closest(e.target, '.awz-cp-add');
    if (cpBtn) {
        e.preventDefault();
        var cpWrap = closest(cpBtn, '.awz-cp-wrap');
        if (cpWrap) {
            var d = document.createElement('div');
            d.className = 'awz-cp-row awz-edt-d-flex awz-edt-gap-2 awz-edt-align-items-center awz-edt-mb-2';
            d.innerHTML = '<input type="text" class="awz-cp-name awz-editor-input" placeholder="Код параметра" style="flex:0 0 40%">' +
                '<input type="text" class="awz-cp-val awz-editor-input" placeholder="Значение" style="flex:1">' +
                '<button type="button" class="awz-edt-btn awz-edt-btn-sm awz-edt-btn-outline-danger awz-cp-del" title="Удалить">&times;</button>';
            cpWrap.insertBefore(d, cpWrap.querySelector('.awz-cp-actions'));
        }
        return;
    }
    var cpDel = closest(e.target, '.awz-cp-del');
    if (cpDel) {
        e.preventDefault();
        var cWrap = closest(cpDel, '.awz-cp-wrap');
        var cRow = closest(cpDel, '.awz-cp-row');
        if (cWrap && cRow) {
            if (cWrap.querySelectorAll('.awz-cp-row').length > 1) { cRow.remove(); }
            else { cRow.querySelectorAll('input').forEach(function(i){ i.value = ''; }); }
        }
        return;
    }
});
})();
