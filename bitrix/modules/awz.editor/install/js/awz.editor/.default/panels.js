/* JS панелей «Стили» (перенесено из ItemBase::sbAssets) */
(function(){
'use strict';
function sbJson(s){ try{ var v=JSON.parse(s||"{}"); return (v && typeof v==="object")?v:{}; }catch(e){ return {}; } }
var SB_BPS = ["def","sm","md","lg","xl"];
// брейкпоинт по умолчанию из урла (?awzEdtW=...) - синхронно с переключателем
// ширины редактора: настройки блока открываются на табе выбранной ширины
function sbDefaultBp(){
  var m = /(?:\?|&)awzEdtW=(\d+)/.exec(window.location.search);
  var w = m ? parseInt(m[1], 10) : 0;
  if (!w) return "";
  if (w < 576) return "def";
  if (w < 768) return "sm";
  if (w < 992) return "md";
  if (w < 1200) return "lg";
  return "xl";
}
function applyDefaultBp(){
  var bp = sbDefaultBp();
  if (!bp) return;
  document.querySelectorAll('.awz-sb[data-kind="tabs"]').forEach(function(tabs){
    var btn = tabs.querySelector('button[data-bp="' + bp + '"]');
    if (!btn || btn.classList.contains("active")) return;
    var w = btn.closest(".awz-sb");
    if (w && typeof w.sbAct === "function"){
      w.sbAct(btn);
    } else {
      tabs.querySelectorAll("button[data-bp]").forEach(function(n){ n.classList.remove("active"); });
      btn.classList.add("active");
    }
  });
  // перерисовать зависимые виджеты под активный брейкпоинт
  document.dispatchEvent(new CustomEvent("awz-sb-bp"));
}
// активный брейкпоинт для виджета: ближайший таб-виджет ПЕРЕД ним по документу
// (табы каждой панели управляют только виджетами своей панели)
function curBp(w){
  // табы своей панели: ближайший контейнер панели, в нем таб-виджет;
  // фолбэк — ближайший таб-виджет ПЕРЕД виджетом по документу
  var scope = w.closest(".awz-field-styles, .awz-sb-panel");
  var tabs = scope ? scope.querySelector('.awz-sb[data-kind="tabs"]') : null;
  if (!tabs){
    document.querySelectorAll('.awz-sb[data-kind="tabs"]').forEach(function(t){
      if (t !== w && (w.compareDocumentPosition(t) & Node.DOCUMENT_POSITION_PRECEDING)) tabs = t;
    });
  }
  if (!tabs) return "def";
  var act = tabs.querySelector("button.active");
  return act ? act.getAttribute("data-bp") : "def";
}
function sbInit(){
  // делегированный клик вешается ДО инициализации виджетов: даже если sbInit
  // упадет на каком-то виджете, кнопки уже не останутся мертвыми;
  // capture-фаза + stopPropagation перекрывают слушатели старых версий скрипта,
  // работает и для панелей, вставленных в DOM динамически (модалки, ajax, слайдер)
  if (!window.awzSbClickBound){
    window.awzSbClickBound = true;
    document.addEventListener("click", function(e){
      var b = e.target && e.target.closest
        ? e.target.closest('.awz-sb button[data-bp], .awz-sb [data-minus], .awz-sb [data-plus], .awz-sb [data-val], .awz-sb [data-prop]')
        : null;
      if (!b) return;
      var w = b.closest(".awz-sb");
      if (!w) return;
      // старые версии скрипта вешали слушатели на сами кнопки - не даем им отработать
      e.preventDefault();
      e.stopPropagation();
      if (typeof w.sbAct !== "function") return;
      w.sbAct(b);
      // после любого изменения - перерисовать зависимые виджеты (сетки/расположения)
      document.dispatchEvent(new CustomEvent("awz-sb-bp"));
    }, true);
  }
  // панели стилей без ссылок копирования (кастомные головы, напр. блоковые) - дополнить;
  // отдельная ссылка «стили» переносится в общий ряд ссылок (стили | скопировать | вставить)
  document.querySelectorAll(".awz-field-styles").forEach(function(box){
    var wrap = box.closest(".awz-field-wrap") || box.closest(".awz-field");
    if (!wrap) return;
    var head = wrap.querySelector(".awz-field-head");
    if (!head) return;
    var sp = head.querySelector(".awz-field-styles-links");
    if (!sp){
      sp = document.createElement("span");
      sp.className = "awz-field-styles-links";
      sp.innerHTML = '<a href="#" class="awz-field-styles-copy">скопировать стили</a>'
          +'<a href="#" class="awz-field-styles-paste">вставить стили</a>';
      head.appendChild(sp);
    }
    var link = head.querySelector(".awz-field-styles-link");
    if (link && !sp.contains(link)) sp.insertBefore(link, sp.firstChild);
  });
  // ссылка «стили» у полей: показать/скрыть слайдеры отступов и расположения
  document.addEventListener("click", function(e){
    var link = e.target && e.target.closest ? e.target.closest(".awz-field-styles-link") : null;
    if (!link) return;
    e.preventDefault();
    var wrap = link.closest(".awz-field-wrap");
    if (!wrap) return;
    var box = wrap.querySelector(".awz-field-styles");
    if (!box) return;
    var show = box.style.display === "none";
    box.style.display = show ? "" : "none";
    link.classList.toggle("active", show);
  });
  // копирование/вставка значений панели стилей (JSON {FIELD: value}) между полями и блоками
  document.addEventListener("click", function(e){
    var copy = e.target && e.target.closest ? e.target.closest(".awz-field-styles-copy") : null;
    var paste = e.target && e.target.closest ? e.target.closest(".awz-field-styles-paste") : null;
    if (!copy && !paste) return;
    e.preventDefault();
    var wrap = (copy || paste).closest(".awz-field-wrap");
    if (!wrap) return;
    var box = wrap.querySelector(".awz-field-styles");
    if (!box) return;
    var inputs = box.querySelectorAll("input.awz-editor-input[data-field]");
    if (copy){
      var data = {};
      inputs.forEach(function(inp){ data[inp.getAttribute("data-field")] = inp.value; });
      var json = JSON.stringify(data);
      try { window.awzSbStylesClipboard = json; } catch(err){}
      if (navigator.clipboard && navigator.clipboard.writeText){
        navigator.clipboard.writeText(json).then(function(){
          copy.textContent = "скопировано";
          setTimeout(function(){ copy.textContent = "скопировать стили"; }, 1200);
        }).catch(function(){ window.prompt("Скопируйте стили (JSON):", json); });
      } else {
        window.prompt("Скопируйте стили (JSON):", json);
      }
      return;
    }
    // вставка: буфер обмена или ручной ввод JSON
    var apply = function(text){
      if (!text) return;
      var vals;
      try { vals = JSON.parse(text); } catch(err){ window.alert("Некорректный JSON стилей"); return; }
      var n = 0;
      inputs.forEach(function(inp){
        var f = inp.getAttribute("data-field");
        if (Object.prototype.hasOwnProperty.call(vals, f)){ inp.value = String(vals[f]); n++; }
      });
      // перерисовать все виджеты панели (степперы/сегменты/зависимости)
      document.dispatchEvent(new CustomEvent("awz-sb-bp"));
      paste.textContent = "вставлено: " + n;
      setTimeout(function(){ paste.textContent = "вставить стили"; }, 1200);
    };
    if (navigator.clipboard && navigator.clipboard.readText){
      navigator.clipboard.readText().then(apply).catch(function(){
        apply(window.prompt("Вставьте JSON стилей:", window.awzSbStylesClipboard || ""));
      });
    } else {
      apply(window.prompt("Вставьте JSON стилей:", window.awzSbStylesClipboard || ""));
    }
  });
  document.querySelectorAll(".awz-sb").forEach(function(w){
    // сбой одного виджета не должен убивать инициализацию остальных
    try { sbInitWidget(w); } catch(err) { if (window.console) console.error("awz-sb init", err); }
  });
  // первичный sync зависимостей для динамически вставленных панелей
  syncBorderDep();
  syncGridDep();
  // иконка настроек у виджета: показать/скрыть целевой виджет (по коду поля)
  document.addEventListener("click", function(e){
    var ic = e.target && e.target.closest ? e.target.closest(".awz-sb-ic") : null;
    if (!ic) return;
    e.preventDefault();
    var input = document.querySelector('input[data-field="' + ic.getAttribute("data-tgl") + '"]');
    var t = input ? input.closest(".awz-sb") : null;
    if (!t) return;
    t.style.display = t.style.display === "none" ? "" : "none";
  });
}
/** Инициализация одного виджета .awz-sb (вешает sbAct и первичную отрисовку) */
function sbInitWidget(w){
  var kind = w.getAttribute("data-kind");
  var input = w.querySelector("input.awz-editor-input");
  // виджет, доступный только на табе «все» (напр. тег заголовка)
  if (w.getAttribute("data-bplock") === "def"){
    var updVis = function(){ w.style.display = curBp(w) === "def" ? "" : "none"; };
    document.addEventListener("awz-sb-bp", updVis);
    updVis();
  }
  if (kind === "tabs"){
    // свой переключатель устройств для своей панели: действие вызывается делегированно (см. ниже)
    w.sbAct = function(b){
      w.querySelectorAll("[data-bp]").forEach(function(x){ x.classList.toggle("active", x === b); });
      document.dispatchEvent(new CustomEvent("awz-sb-bp"));
    };
    return;
  }
  if (!input) return;
  if (kind === "seg"){
      w.sbAct = function(b){
        // повторный клик по активной кнопке - отмена выбора (пустое значение = вариант по умолчанию)
        input.value = (b.classList.contains("active") && b.getAttribute("data-val") !== "") ? "" : b.getAttribute("data-val");
      };
      var sync = function(){
        w.querySelectorAll("[data-val]").forEach(function(b){
          b.classList.toggle("active", b.getAttribute("data-val") === input.value);
        });
      };
      document.addEventListener("awz-sb-bp", sync);
      sync();
    } else if (kind === "stepper"){
      var items = [];
      try { items = JSON.parse(w.getAttribute("data-items") || "[]"); } catch(e) {}
      var label = w.querySelector(".awz-sb-cur");
      var idx = function(){
        for (var i = 0; i < items.length; i++){ if (String(items[i].v) === input.value) return i; }
        return 0;
      };
      var show = function(){ label.textContent = items[idx()] ? items[idx()].n : ""; };
      w.sbAct = function(b){
        if (b.hasAttribute("data-minus")){
          // ниже минимума - отмена выбора (пустое значение = не задано)
          input.value = idx() === 0 ? "" : items[idx()-1].v;
        } else {
          input.value = items[Math.min(items.length-1, idx()+1)].v;
        }
        show();
      };
      show();
    } else if (kind === "stepper-r"){
      // степпер со значением на активном брейкпоинте (глобальные табы).
      // data-empty - подпись пустого значения ("—" или "по умолч."):
      // если атрибут задан, пустое значение считается позицией 0 (сброс ниже минимума - обратно в дефолт)
      var ritems = [];
      try { ritems = JSON.parse(w.getAttribute("data-items") || "[]"); } catch(e) {}
      var rlabel = w.querySelector(".awz-sb-cur");
      var rempty = w.getAttribute("data-empty");
      var idxOf = function(v){
        if (v === "") return (rempty || (ritems[0] && ritems[0].v === "")) ? 0 : -1;
        for (var i = 0; i < ritems.length; i++){ if (String(ritems[i].v) === v) return i; }
        return rempty ? 0 : -1;
      };
      var rdraw = function(){
        var s = sbJson(input.value);
        var bp = curBp(w);
        var v = typeof s[bp] === "string" ? s[bp] : "";
        if (v === "") { rlabel.textContent = rempty || ""; return; }
        var i = idxOf(v);
        rlabel.textContent = (i >= 0 && ritems[i]) ? ritems[i].n : "";
      };
      document.addEventListener("awz-sb-bp", rdraw);
      var rset = function(delta){
        var bp = curBp(w);
        var s = sbJson(input.value);
        var v = typeof s[bp] === "string" ? s[bp] : "";
        var i = idxOf(v);
        if (i < 0){
          // нет пустого слота: + выбирает первый, − ничего не делает
          if (delta > 0){ s[bp] = String(ritems[0].v); }
          input.value = JSON.stringify(s);
          rdraw();
          document.dispatchEvent(new CustomEvent("awz-sb-bp"));
          return;
        }
        if (v === "" && rempty){
          // пусто (по умолчанию): + выбирает первый элемент, − ничего не делает
          if (delta > 0){ s[bp] = String(ritems[0].v); }
          input.value = JSON.stringify(s);
          rdraw();
          document.dispatchEvent(new CustomEvent("awz-sb-bp"));
          return;
        }
        if (delta < 0 && i === 0 && rempty){
          // ниже минимума - сброс к пустому (по умолчанию)
          s[bp] = "";
        } else {
          var ni = Math.min(ritems.length-1, Math.max(0, i + delta));
          s[bp] = String(ritems[ni].v);
        }
        input.value = JSON.stringify(s);
        rdraw();
        document.dispatchEvent(new CustomEvent("awz-sb-bp"));
      };
      w.sbAct = function(b){ rset(b.hasAttribute("data-minus") ? -1 : 1); };
      rdraw();
    } else if (kind === "size-r"){
      // размер 100% (h-100/w-100) - тогглы по активному брейкпоинту
      var sizeDraw = function(){
        var s = sbJson(input.value);
        var bp = curBp(w);
        w.querySelectorAll("[data-key]").forEach(function(b){
          var v = typeof s[bp] === "object" && s[bp] ? (typeof s[bp][b.getAttribute("data-key")] === "string" ? s[bp][b.getAttribute("data-key")] : "") : "";
          b.classList.toggle("active", v === b.getAttribute("data-val"));
        });
      };
      document.addEventListener("awz-sb-bp", sizeDraw);
      w.sbAct = function(b){
        var key = b.getAttribute("data-key");
        if (!key) return;
        var bp = curBp(w);
        var s = sbJson(input.value);
        if (!s[bp] || typeof s[bp] !== "object" || Array.isArray(s[bp])) s[bp] = {};
        s[bp][key] = (s[bp][key] === b.getAttribute("data-val")) ? "" : b.getAttribute("data-val");
        input.value = JSON.stringify(s);
        sizeDraw();
      };
      sizeDraw();
    } else if (kind === "seg-r" || kind === "cards-r"){
      // значение на активном брейкпоинте (глобальные табы)
      var syncR = function(){
        var s = sbJson(input.value);
        var bp = curBp(w);
        var v = typeof s[bp] === "string" ? s[bp] : "";
        w.querySelectorAll("[data-val]").forEach(function(b){
          b.classList.toggle("active", b.getAttribute("data-val") === v);
        });
        // flex-виджеты блока видны только при display flex/inline-flex (каскад от def до активного таба)
        if (w.getAttribute("data-laydep") === "1"){
          var scope = w.closest(".awz-field-styles");
          var dep = scope ? scope.querySelector('input[data-field="LAY_D"]') : null;
          var flex = true;
          if (dep){
            var ds = sbJson(dep.value);
            var d = "";
            for (var i = 0; i < SB_BPS.length; i++){
              var dv = typeof ds[SB_BPS[i]] === "string" ? ds[SB_BPS[i]] : "";
              if (dv !== "") d = dv;
              if (SB_BPS[i] === bp) break;
            }
            flex = d === "flex" || d === "inline-flex";
          }
          w.style.display = flex ? "" : "none";
        }
      };
      document.addEventListener("awz-sb-bp", syncR);
      w.sbAct = function(b){
        var bp = curBp(w);
        var s = sbJson(input.value);
        var v = typeof s[bp] === "string" ? s[bp] : "";
        // повторный клик по активной кнопке - отмена выбора (пустое значение = наследовать)
        s[bp] = (v !== "" && v === b.getAttribute("data-val")) ? "" : b.getAttribute("data-val");
        input.value = JSON.stringify(s);
        syncR();
      };
      syncR();
    } else if (kind === "box-r"){
      var sides = ["t","r","b","l","all"];
      var load = function(){
        var s = sbJson(input.value);
        SB_BPS.forEach(function(bp){
          if (!s[bp] || typeof s[bp] !== "object" || Array.isArray(s[bp])) s[bp] = {};
          sides.forEach(function(k){ if (!(k in s[bp]) || s[bp][k] === null) s[bp][k] = ""; });
        });
        return s;
      };
      var draw = function(){
        var s = load()[curBp(w)];
        w.querySelectorAll(".awz-st").forEach(function(el){
          var v = s[el.getAttribute("data-side")];
          el.querySelector(".awz-st-val").textContent = v === "" ? "\u2014" : v;
        });
      };
      document.addEventListener("awz-sb-bp", draw);
      var set = function(side, delta){
        var bp = curBp(w);
        var s = load();
        var v = s[bp][side];
        var vals = ["", "0", "1", "2", "3", "4", "5"];
        var i = vals.indexOf(v === "" ? "" : String(parseInt(v, 10)));
        if (i < 0) i = 0;
        var ni = Math.min(vals.length - 1, Math.max(0, i + delta));
        s[bp][side] = vals[ni];
        input.value = JSON.stringify(s);
        draw();
      };
      w.sbAct = function(b){
        var el = b.closest(".awz-st");
        if (!el) return;
        set(el.getAttribute("data-side"), b.hasAttribute("data-minus") ? -1 : 1);
      };
      draw();
    } else if (kind === "layout-r"){
      // расположение поля: d/flex-direction/wrap/justify-content/align-items на активном брейкпоинте
      var lprops = ["d","dir","wrap","jc","ai"];
      var loadL = function(){
        var s = sbJson(input.value);
        SB_BPS.forEach(function(bp){
          // массив-стейт (легаси "[]") нормализуем в объект - иначе записанные
          // значения пропадут при JSON.stringify
          if (!s[bp] || typeof s[bp] !== "object" || Array.isArray(s[bp])) s[bp] = {};
          lprops.forEach(function(k){ if (!(k in s[bp]) || s[bp][k] === null) s[bp][k] = ""; });
        });
        return s;
      };
      var drawL = function(){
        var bp = curBp(w);
        var all = loadL();
        // flex-строки видны только при display flex/inline-flex (каскад от def до активного таба)
        var d = "";
        for (var i = 0; i < SB_BPS.length; i++){
          var dv = typeof all[SB_BPS[i]].d === "string" ? all[SB_BPS[i]].d : "";
          if (dv !== "") d = dv;
          if (SB_BPS[i] === bp) break;
        }
        var flex = d === "flex" || d === "inline-flex";
        w.querySelectorAll(".awz-lay-flexrow").forEach(function(r){
          r.style.display = flex ? "" : "none";
        });
        var s = all[bp];
        w.querySelectorAll("[data-prop]").forEach(function(b){
          b.classList.toggle("active", s[b.getAttribute("data-prop")] === b.getAttribute("data-val"));
        });
      };
      document.addEventListener("awz-sb-bp", drawL);
      w.sbAct = function(b){
        if (!b.hasAttribute("data-prop")) return;
        var bp = curBp(w);
        var s = loadL();
        var prop = b.getAttribute("data-prop");
        var val = b.getAttribute("data-val");
        // повторный клик по активной кнопке - отмена выбора (пустое значение = авто)
        s[bp][prop] = (val !== "" && s[bp][prop] === val) ? "" : val;
        input.value = JSON.stringify(s);
        drawL();
      };
      drawL();
    } else if (kind === "gridw"){
      // индивидуальная ширина колонок по устройствам (все брейкпоинты сразу)
      var loadG = function(){
        var s = sbJson(input.value);
        SB_BPS.forEach(function(bp){ if (typeof s[bp] !== "string") s[bp] = ""; });
        return s;
      };
      var drawG = function(){
        var s = loadG();
        w.querySelectorAll("select[data-bp]").forEach(function(sel){
          sel.value = s[sel.getAttribute("data-bp")] || "";
        });
      };
      w.querySelectorAll("select[data-bp]").forEach(function(sel){
        sel.addEventListener("change", function(){
          var s = loadG();
          s[sel.getAttribute("data-bp")] = sel.value;
          input.value = JSON.stringify(s);
        });
      });
      drawG();
    }
}
  // иконка настроек у виджета: показать/скрыть целевой виджет (по коду поля)
  document.addEventListener("click", function(e){
    var ic = e.target && e.target.closest ? e.target.closest(".awz-sb-ic") : null;
    if (!ic) return;
    e.preventDefault();
    var input = document.querySelector('input[data-field="' + ic.getAttribute("data-tgl") + '"]');
    var t = input ? input.closest(".awz-sb") : null;
    if (!t) return;
    t.style.display = t.style.display === "none" ? "" : "none";
  });
  // блоки стиля/цвета рамки видны только когда установлена рамка (в своей панели)
  var syncBorderDep = function(){
    document.querySelectorAll('[data-borderdep="1"]').forEach(function(w){
      var scope = w.closest(".awz-field-styles");
      var dep = null;
      if (scope){
        scope.querySelectorAll('input[data-field]').forEach(function(i){
          var f = i.getAttribute("data-field");
          if (f === "BORDER" || /_BORDER$/.test(f)) dep = i;
        });
      }
      var has = false;
      if (dep){
        var s = sbJson(dep.value);
        SB_BPS.forEach(function(bp){
          var v = typeof s[bp] === "string" ? s[bp] : "";
          if (v !== "" && v !== "border-0") has = true;
        });
      }
      w.style.display = has ? "" : "none";
    });
  };
  document.addEventListener("awz-sb-bp", syncBorderDep);
  syncBorderDep();
  // строка «своя сетка» видна при любой выбранной карточке сетки (каскад по табам)
  var syncGridDep = function(){
    document.querySelectorAll('[data-griddep]').forEach(function(w){
      var scope = w.closest(".awz-field-styles, .awz-sb-panel");
      var dep = scope ? scope.querySelector('input[data-field="GRID"]') : null;
      var show = false;
      if (dep){
        var s = sbJson(dep.value);
        for (var i = 0; i < SB_BPS.length; i++){
          var v = typeof s[SB_BPS[i]] === "string" ? s[SB_BPS[i]] : "";
          if (v !== ""){ show = true; break; }
        }
      }
      w.style.display = show ? "" : "none";
    });
  };
  document.addEventListener("awz-sb-bp", syncGridDep);
  syncGridDep();
  // таб устройств по умолчанию - по выбранной ширине из урла
  applyDefaultBp();
  if (document.readyState === "loading"){ document.addEventListener("DOMContentLoaded", sbInit); } else { sbInit(); }
  window.awzSbInit = sbInit;
})();

/* ===== Наборы стилей (awz_editor_style_set) ===== */
(function(){
  var api = function(action, data){
    return window.BX && window.BX.ajax
      ? BX.ajax.runAction("awz:editor.api.editor." + action, {data: data || {}})
      : null;
  };
  var cache = null;
  var load = function(cb){
    if (cache){ cb(cache); return; }
    var r = api("styleSetList");
    if (!r){ cb([]); return; }
    r.then(function(res){
      cache = (res.data && res.data.sets) || [];
      cb(cache);
    }, function(){ cb([]); });
  };
  // панель, значения которой собирает виджет набора: ближайший контейнер
  // панели стилей (сам виджет содержит только hidden STYLE_SET - коллекция с него пустая)
  var scopeOf = function(box){
    return box.closest(".awz-field-styles") || box.closest(".awz-sb-panel") || box.parentElement;
  };
  var collect = function(box, base){
    var scope = scopeOf(box);
    if (!scope) return {};
    var data = {}, prefix = base ? base + "_" : "";
    scope.querySelectorAll("input.awz-editor-input[data-field]").forEach(function(inp){
      var f = inp.getAttribute("data-field");
      if (f === prefix + "STYLE_SET") return;
      if (prefix && f.indexOf(prefix) !== 0) return;
      data[f.slice(prefix.length)] = inp.value;
    });
    return data;
  };
  var applyData = function(box, base, data){
    var scope = scopeOf(box);
    if (!scope) return;
    var prefix = base ? base + "_" : "";
    scope.querySelectorAll("input.awz-editor-input[data-field]").forEach(function(inp){
      var f = inp.getAttribute("data-field");
      if (f === prefix + "STYLE_SET") return;
      if (Object.prototype.hasOwnProperty.call(data, f.slice(prefix.length))){
        inp.value = String(data[f.slice(prefix.length)]);
      }
    });
    document.dispatchEvent(new CustomEvent("awz-sb-bp"));
  };
  var fillSelect = function(sel, sets, cur){
    sel.innerHTML = '<option value="">— не задан —</option>';
    sets.forEach(function(s){
      var o = document.createElement("option");
      o.value = String(s.id); o.textContent = s.name;
      sel.appendChild(o);
    });
    sel.value = cur || "";
    if (sel.value !== (cur || "")) sel.value = "";
  };
  document.addEventListener("click", function(e){
    var btn = e.target && e.target.closest ? e.target.closest(".awz-ss-btn") : null;
    if (!btn) return;
    var box = btn.closest(".awz-style-set");
    if (!box) return;
    var base = box.getAttribute("data-base") || "";
    var prefix = base ? base + "_" : "";
    var hidden = box.querySelector("input.awz-editor-input[data-field='" + (prefix ? prefix : "") + "STYLE_SET']");
    var sel = box.querySelector(".awz-ss-select");
    if (!hidden || !sel) return;
    var done = function(msg){
      btn.textContent = msg;
      setTimeout(function(){ btn.textContent = btn.getAttribute("data-label") || btn.textContent; }, 1200);
    };
    if (btn.classList.contains("awz-ss-unlink")){
      hidden.value = "";
      sel.value = "";
      return;
    }
    var data = collect(box, base);
    if (!Object.keys(data).length){ window.alert("Нет значений для сохранения в наборе"); return; }
    var save = function(id){
      var action = id > 0 ? "styleSetSave" : "styleSetSave";
      var name = id > 0 ? (sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].textContent : "") : "";
      if (id <= 0){
        name = window.prompt("Название набора:", "");
        if (!name) return;
      }
      var r = api(action, {id: id, name: name, data: JSON.stringify(data)});
      if (!r) return;
      r.then(function(res){
        cache = null;
        load(function(sets){
          fillSelect(sel, sets, String(res.data.id));
        });
        hidden.value = String(res.data.id);
        done(id > 0 ? "обновлено" : "сохранён");
      }, function(res){
        var m = res && res.messages && res.messages[0] ? res.messages[0].message : "Ошибка";
        window.alert(m);
      });
    };
    if (btn.classList.contains("awz-ss-update")){
      var cur = parseInt(hidden.value, 10) || 0;
      if (!cur){ window.alert("Набор не выбран"); return; }
      save(cur);
    } else {
      save(0);
    }
  });
  document.addEventListener("change", function(e){
    var sel = e.target && e.target.closest ? e.target.closest(".awz-style-set .awz-ss-select") : null;
    if (!sel) return;
    var box = sel.closest(".awz-style-set");
    var base = box.getAttribute("data-base") || "";
    var prefix = base ? base + "_" : "";
    var hidden = box.querySelector("input.awz-editor-input[data-field='" + prefix + "STYLE_SET']");
    if (!hidden) return;
    var id = parseInt(sel.value, 10) || 0;
    hidden.value = id > 0 ? String(id) : "";
    if (!id) return;
    load(function(sets){
      var set = sets.filter(function(s){ return String(s.id) === String(id); })[0];
      if (set && set.data) applyData(box, base, set.data);
    });
  });
  // ручное изменение параметра панели при выбранном наборе - отвязать набор
  document.addEventListener("input", function(e){
    var inp = e.target;
    if (!inp || !inp.matches || !inp.matches(".awz-field-styles input.awz-editor-input[data-field]")) return;
    var box = inp.closest(".awz-field-styles");
    var ss = box ? box.querySelector(".awz-style-set") : null;
    if (!ss) return;
    var base = ss.getAttribute("data-base") || "";
    var prefix = base ? base + "_" : "";
    if (inp.getAttribute("data-field") === prefix + "STYLE_SET") return;
    var hidden = ss.querySelector("input.awz-editor-input[data-field='" + prefix + "STYLE_SET']");
    var sel = ss.querySelector(".awz-ss-select");
    if (hidden && hidden.value !== ""){
      hidden.value = "";
      if (sel) sel.value = "";
    }
  });
  // наполнение селектов после отрисовки панелей
  var initSets = function(){
    document.querySelectorAll(".awz-style-set").forEach(function(box){
      var sel = box.querySelector(".awz-ss-select");
      var base = box.getAttribute("data-base") || "";
      var prefix = base ? base + "_" : "";
      var hidden = box.querySelector("input.awz-editor-input[data-field='" + prefix + "STYLE_SET']");
      if (!sel || !hidden || sel.options.length > 1) return;
      load(function(sets){
        var cur = hidden.value;
        // текущее значение может прийти применённым набором на рендере - уже в hidden
        fillSelect(sel, sets, cur);
      });
    });
  };
  if (document.readyState === "loading"){ document.addEventListener("DOMContentLoaded", initSets); } else { initSets(); }
})();