/**
 * Генерация install/css/utilities.css из полного bootstrap.css 5.0.2 (с reboot):
 *  - каждый класс получает префикс awz-edt- (переписываются только селекторы,
 *    значения/URL в декларациях не трогаются);
 *  - кастомные свойства --bs-* -> --awz-edt-*;
 *  - все правила (reboot, :root -> .awz-editor-page, утилиты, @media/@supports)
 *    скоупятся на .awz-editor-page - глобальных селекторов в файле нет;
 *  - добавляются алиасы BS4 (me/ms/pe/ps -> mr/ml/pr/pl), offset-0,
 *    кастомные утилиты из utilities-legacy.css, которых нет в Bootstrap 5.0.2,
 *    и row-правила для gap-* (на .awz-edt-row gap превращается в гаттеры,
 *    чтобы процентные колонки не переносились на новую строку).
 *
 * Использование: node tools/make-utilities.js
 */
const fs = require('fs');
const path = require('path');

// Префикс области видимости: все правила utilities.css должны действовать только
// внутри страницы-конструктора, без глобальных селекторов (body, a, h1, [role=button] и т.д.).
const SCOPE = '.awz-editor-page';
const CLASS_PREFIX = 'awz-edt-';

function stripComments(text) {
  let out = '';
  let i = 0;
  let quote = null;
  while (i < text.length) {
    const ch = text[i];
    if (quote) {
      out += ch;
      if (ch === '\\' && i + 1 < text.length) {
        out += text[++i];
      } else if (ch === quote) {
        quote = null;
      }
      i++;
    } else if (ch === '"' || ch === "'") {
      quote = ch;
      out += ch;
      i++;
    } else if (ch === '/' && text[i + 1] === '*') {
      i += 2;
      while (i < text.length && !(text[i] === '*' && text[i + 1] === '/')) i++;
      i += 2;
    } else {
      out += ch;
      i++;
    }
  }
  return out;
}

function splitSelectorList(sel) {
  const parts = [];
  let cur = '';
  let quote = null;
  let paren = 0;
  let bracket = 0;
  for (let i = 0; i < sel.length; i++) {
    const ch = sel[i];
    if (quote) {
      cur += ch;
      if (ch === '\\' && i + 1 < sel.length) {
        cur += sel[++i];
      } else if (ch === quote) {
        quote = null;
      }
      continue;
    }
    if (ch === '"' || ch === "'") {
      quote = ch;
      cur += ch;
    } else if (ch === '(') {
      paren++;
      cur += ch;
    } else if (ch === ')') {
      paren--;
      cur += ch;
    } else if (ch === '[') {
      bracket++;
      cur += ch;
    } else if (ch === ']') {
      bracket--;
      cur += ch;
    } else if (ch === ',' && paren === 0 && bracket === 0) {
      parts.push(cur);
      cur = '';
    } else {
      cur += ch;
    }
  }
  parts.push(cur);
  return parts;
}

// Разбор CSS на узлы верхнего уровня: { prelude, isAt, body } (body === null для @charset и т.п.)
function parseNodes(text) {
  const nodes = [];
  let i = 0;
  const n = text.length;
  while (i < n) {
    while (i < n && /\s/.test(text[i])) i++;
    if (i >= n) break;
    let j = i;
    let quote = null;
    let paren = 0;
    while (j < n) {
      const ch = text[j];
      if (quote) {
        if (ch === '\\') j++;
        else if (ch === quote) quote = null;
      } else if (ch === '"' || ch === "'") {
        quote = ch;
      } else if (ch === '(') {
        paren++;
      } else if (ch === ')') {
        paren--;
      } else if (paren === 0 && (ch === '{' || ch === ';')) {
        break;
      }
      j++;
    }
    if (j >= n) break;
    const prelude = text.slice(i, j).trim();
    if (text[j] === ';') {
      nodes.push({ prelude, isAt: prelude.charAt(0) === '@', body: null });
      i = j + 1;
      continue;
    }
    let depth = 0;
    let k = j;
    quote = null;
    for (; k < n; k++) {
      const ch = text[k];
      if (quote) {
        if (ch === '\\') k++;
        else if (ch === quote) quote = null;
      } else if (ch === '"' || ch === "'") {
        quote = ch;
      } else if (ch === '{') {
        depth++;
      } else if (ch === '}') {
        depth--;
        if (depth === 0) break;
      }
    }
    nodes.push({
      prelude,
      isAt: prelude.charAt(0) === '@',
      body: text.slice(j + 1, k),
    });
    i = k + 1;
  }
  return nodes;
}

// Префикс классов только в селекторе (значения, строки и атрибуты не трогаем)
function prefixSelectorClasses(sel) {
  let out = '';
  let i = 0;
  let quote = null;
  let bracket = 0;
  while (i < sel.length) {
    const ch = sel[i];
    if (quote) {
      out += ch;
      if (ch === '\\' && i + 1 < sel.length) out += sel[++i];
      else if (ch === quote) quote = null;
      i++;
      continue;
    }
    if (ch === '"' || ch === "'") {
      quote = ch;
      out += ch;
      i++;
      continue;
    }
    if (ch === '[') {
      bracket++;
      out += ch;
      i++;
      continue;
    }
    if (ch === ']') {
      bracket--;
      out += ch;
      i++;
      continue;
    }
    if (ch === '\\') {
      out += ch;
      if (i + 1 < sel.length) out += sel[++i];
      i++;
      continue;
    }
    if (ch === '.' && bracket === 0) {
      const m = /^[A-Za-z_][A-Za-z0-9_-]*/.exec(sel.slice(i + 1));
      if (m) {
        out += '.' + CLASS_PREFIX + m[0];
        i += 1 + m[0].length;
        continue;
      }
    }
    out += ch;
    i++;
  }
  return out;
}

function scopeOne(sel) {
  if (sel === ':root' || sel === 'body' || sel === 'html') return SCOPE;
  if (sel === '*') return SCOPE + ',' + SCOPE + ' *';
  if (sel.charAt(0) === '*') return SCOPE + sel.slice(1) + ',' + SCOPE + ' ' + sel;
  if (sel === SCOPE || sel.indexOf(SCOPE + ' ') === 0 || sel.indexOf(SCOPE + ':') === 0
      || sel.indexOf(SCOPE + '.') === 0 || sel.indexOf(SCOPE + '[') === 0) {
    return sel;
  }
  return SCOPE + ' ' + sel;
}

function bs4Alias(sel) {
  return sel
    .replace(/\.awz-edt-me-/g, '.awz-edt-mr-')
    .replace(/\.awz-edt-ms-/g, '.awz-edt-ml-')
    .replace(/\.awz-edt-pe-/g, '.awz-edt-pr-')
    .replace(/\.awz-edt-ps-/g, '.awz-edt-pl-');
}

function renameVars(decls) {
  return decls.replace(/--bs-/g, '--awz-edt-');
}

// Рекурсивная трансформация bootstrap.css: префикс классов + скоуп + алиасы BS4
function transformCss(text) {
  const nodes = parseNodes(text);
  let out = '';
  for (const node of nodes) {
    if (node.isAt) {
      if (node.body === null) {
        out += node.prelude + ';';
        continue;
      }
      const at = node.prelude.split(/\s+/)[0].toLowerCase();
      if (at === '@media' || at === '@supports') {
        out += node.prelude + '{' + transformCss(node.body) + '}';
      } else {
        // @keyframes, @font-face и т.п. - внутренние селекторы не классовые
        out += node.prelude + '{' + renameVars(node.body) + '}';
      }
      continue;
    }
    // стилизация заголовков h1-h6/.h1-.h6 (reboot) удаляется -
    // тег заголовка задаёт стили сайта, редактор их не переопределяет
    const rawSels = splitSelectorList(node.prelude).map((s) => s.trim()).filter(Boolean);
    if (rawSels.length && rawSels.every((s) => /^h[1-6]$/.test(s) || /^\.h[1-6]$/.test(s))) continue;
    const selectors = [];
    for (const raw of splitSelectorList(node.prelude)) {
      const prefixed = prefixSelectorClasses(raw.trim());
      if (!prefixed) continue;
      const scoped = scopeOne(prefixed);
      if (selectors.indexOf(scoped) < 0) selectors.push(scoped);
      const alias = bs4Alias(prefixed);
      if (alias !== prefixed) {
        const scopedAlias = scopeOne(alias);
        if (selectors.indexOf(scopedAlias) < 0) selectors.push(scopedAlias);
      }
    }
    out += selectors.join(',') + '{' + renameVars(node.body.trim()) + '}';
  }
  return out;
}

// Только скоуп (для уже префиксованных правил из legacy/добавок)
function scopeCss(text) {
  const nodes = parseNodes(text);
  let out = '';
  for (const node of nodes) {
    if (node.isAt) {
      if (node.body === null) {
        out += node.prelude + ';';
        continue;
      }
      const at = node.prelude.split(/\s+/)[0].toLowerCase();
      if (at === '@media' || at === '@supports') {
        out += node.prelude + '{' + scopeCss(node.body) + '}';
      } else {
        out += node.prelude + '{' + node.body + '}';
      }
      continue;
    }
    const selectors = [];
    for (const raw of splitSelectorList(node.prelude)) {
      const sel = raw.trim();
      if (!sel) continue;
      const scoped = scopeOne(sel);
      if (selectors.indexOf(scoped) < 0) selectors.push(scoped);
    }
    out += selectors.join(',') + '{' + node.body.trim() + '}';
  }
  return out;
}

function collectLegacyRules(text, media, out) {
  const nodes = parseNodes(text);
  for (const node of nodes) {
    if (node.isAt) {
      if (node.body === null) continue;
      const at = node.prelude.split(/\s+/)[0].toLowerCase();
      if (at === '@media' || at === '@supports') {
        collectLegacyRules(node.body, media.concat([node.prelude]), out);
      }
      continue;
    }
    const decls = node.body.trim();
    if (!decls) continue;
    out.push({ media: media.slice(), sel: node.prelude.trim(), decls });
  }
}

const root = path.resolve(__dirname, '..');
const src = path.join(root, '..', '..', '..', 'local', 'templates', 'tmpl', 'bootstrap-5.0.2-dist', 'css', 'bootstrap.css');
const dest = path.join(root, 'install', 'css', 'utilities.css');
const installed = path.join(root, '..', '..', '..', 'bitrix', 'css', 'awz.editor', 'utilities.css');
const legacyPath = path.join(__dirname, 'utilities-legacy.css');
const prevRaw = fs.existsSync(dest) ? fs.readFileSync(dest, 'utf8') : '';

const bootstrap = stripComments(fs.readFileSync(src, 'utf8'));
let out = transformCss(bootstrap);

// классы, уже определенные из bootstrap (с префиксом)
const bsClasses = new Set();
for (const m of out.matchAll(/\.(awz-edt-[A-Za-z0-9_-]+)/g)) bsClasses.add(m[1]);

// ---------- добавки, которых нет в Bootstrap 5.0.2 ----------

// offset-0 (в Bootstrap 5 его нет) - def + брейкпоинты
const offset0 = [
  '.awz-edt-offset-0{margin-left:0}',
  '@media (min-width:576px){.awz-edt-offset-sm-0{margin-left:0}}',
  '@media (min-width:768px){.awz-edt-offset-md-0{margin-left:0}}',
  '@media (min-width:992px){.awz-edt-offset-lg-0{margin-left:0}}',
  '@media (min-width:1200px){.awz-edt-offset-xl-0{margin-left:0}}',
  '@media (min-width:1400px){.awz-edt-offset-xxl-0{margin-left:0}}',
].join('\n');

// кастомные утилиты + row-правила gap-* из legacy-копии
let legacyExtra = '';
if (fs.existsSync(legacyPath)) {
  const legacy = stripComments(fs.readFileSync(legacyPath, 'utf8'));
  const rules = [];
  collectLegacyRules(legacy, [], rules);

  const picked = [];
  for (const r of rules) {
    const classes = [...r.sel.matchAll(/\.(awz-edt-[A-Za-z0-9_-]+)/g)].map((x) => x[1]);
    const isCustom = classes.some((c) => !bsClasses.has(c));
    const isGapRow = /\.awz-edt-row\.awz-edt-gap-/.test(r.sel);
    const isGapCol = /\.awz-edt-gap-[A-Za-z0-9-]+\[class\]\s+\.awz-edt-col/.test(r.sel);
    if (!isCustom && !isGapRow && !isGapCol) continue;

    let decls = r.decls.replace(/--bs-/g, '--awz-edt-');
    if (isGapRow) {
      // bootstrap .gap-N задает gap:N!important; на строке сетки gap не нужен -
      // гаттеры (отступы колонок) идут через --awz-edt-gutter-x/y
      decls = 'gap:0 !important;' + decls.replace(
        /(^|;)\s*(column-gap|row-gap)\s*:\s*([^;]+)/g,
        (m, semi, prop, val) => semi + prop + ':' + val.trim().replace(/\s*!important\s*$/, '') + ' !important'
      );
    }
    picked.push({ media: r.media, sel: r.sel, decls });
  }

  // дедупликация
  const seen = new Set();
  const byMedia = new Map();
  for (const r of picked) {
    const key = r.media.join('|') + '||' + r.sel + '{' + r.decls + '}';
    if (seen.has(key)) continue;
    seen.add(key);
    const mk = r.media.join('|');
    if (!byMedia.has(mk)) byMedia.set(mk, { media: r.media, rules: [] });
    byMedia.get(mk).rules.push(r.sel + '{' + r.decls + '}');
  }
  legacyExtra = [...byMedia.values()]
    .map((g) => {
      let body = g.rules.join('\n');
      for (let i = g.media.length - 1; i >= 0; i--) {
        body = g.media[i] + '{' + body + '}';
      }
      return body;
    })
    .join('\n');
  console.log('legacy custom/gap rules:', picked.length);
}

out += '\n' + scopeCss(offset0) + '\n' + (legacyExtra ? scopeCss(legacyExtra) + '\n' : '');

fs.writeFileSync(dest, out);
if (installed && path.dirname(installed) !== path.dirname(dest)) {
  fs.mkdirSync(path.dirname(installed), { recursive: true });
  fs.writeFileSync(installed, out);
  console.log('synced:', installed);
}

// ---------- проверки ----------

const unprefixed = new Set();
for (const m of out.matchAll(/\.([A-Za-z_][A-Za-z0-9_-]*)/g)) {
  if (m[1].indexOf(CLASS_PREFIX) !== 0) unprefixed.add(m[1]);
}
console.log('unprefixed classes:', unprefixed.size, [...unprefixed].slice(0, 20).join(', '));

// все селекторы (кроме @keyframes/@font-face) начинаются с .awz-editor-page
const unscoped = [];
(function check(text) {
  for (const node of parseNodes(text)) {
    if (node.isAt) {
      if (node.body === null) continue;
      const at = node.prelude.split(/\s+/)[0].toLowerCase();
      if (at === '@media' || at === '@supports') check(node.body);
      continue;
    }
    for (const raw of splitSelectorList(node.prelude)) {
      const s = raw.trim();
      if (s && s.indexOf(SCOPE) !== 0) unscoped.push(s);
    }
  }
})(out);
console.log('unscoped selectors:', unscoped.length, unscoped.slice(0, 10).join(' | '));

const brokenUrls = (out.match(/awz-edt-w3|awz-edt-org/g) || []).length;
console.log('broken svg urls:', brokenUrls, '| w3.org urls:', (out.match(/http:\/\/www\.w3\.org\/2000\/svg/g) || []).length);

// сравнение набора классов со старой копией: все прежние имена должны остаться
const classNames = (text) => {
  const set = new Set();
  for (const m of text.matchAll(/\.(awz-edt-[A-Za-z0-9_-]+)/g)) set.add(m[1]);
  return set;
};
const prevSet = classNames(prevRaw);
const nextSet = classNames(out);
const missingNames = [...prevSet].filter((n) => !nextSet.has(n));
console.log('prev classes:', prevSet.size, 'next classes:', nextSet.size);
console.log('missing from prev set:', missingNames.length, missingNames.slice(0, 30).join(', '));
