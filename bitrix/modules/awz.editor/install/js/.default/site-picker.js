(function(){
'use strict';
var api = function(action, data){
    return BX.ajax.runAction('awz:editor.api.editor.' + action, {data: data || {}});
};

function pickBlock(itemId){
    api('itemAdd', {parentId: window.awzEditorCfg.elementId, itemId: itemId}).then(function(res){
        close();
        var data = res.data;
        var dlg = new BX.UI.Dialogs.MessageBox({
            title: 'Настройки блока',
            message: '<div class="awz-editor-edit-form" data-id="' + data.id + '">' + data.editHtml + '</div>',
            buttons: BX.UI.Dialogs.MessageBoxButtons.OK_CANCEL,
            onOk: function(msgBox){
                var content = msgBox.GetMessageBox().GetContent();
                var params = {};
                content.querySelectorAll('.awz-editor-input').forEach(function(inp){
                    params[inp.getAttribute('data-field')] = inp.value;
                });
                api('itemSave', {id: data.id, params: params, name: data.name});
                saveOrderAndReload(data.id);
            },
            onCancel: function(){ saveOrderAndReload(data.id); }
        });
        dlg.Show();
    });
}

function saveOrderAndReload(newId){
    var ids = Array.prototype.map.call(
        document.querySelectorAll('.awz-editor-page .awz-editor-block[data-block-id]'),
        function(n){ return parseInt(n.getAttribute('data-block-id'), 10); }
    );
    if (newId && ids.indexOf(newId) < 0) ids.push(newId);
    api('itemsSave', {
        iblockId: window.awzEditorCfg.iblockId,
        elementId: window.awzEditorCfg.elementId,
        propertyId: window.awzEditorCfg.propertyId,
        items: JSON.stringify(ids)
    }).then(function(){ window.location.reload(); });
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
            h += it.preview || it.svg || '';
            h += '<div class="awz-editor-modal-card-name">+ ' + it.name + '</div>';
            h += '<div class="awz-editor-modal-card-desc">' + (it.description || '') + '</div>';
            card.innerHTML = h;
            card.addEventListener('click', function(){ pickBlock(it.id); });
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
        b.textContent = s.name;
        b.addEventListener('click', function(){ renderSec(s); });
        secsEl.appendChild(b);
    });
    if (sections.length) renderSec(sections[0]);
};
})();
