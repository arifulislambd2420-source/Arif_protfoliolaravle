// Visual editor: live preview (iframe) on one side, properties panel on the other.
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var token = $('meta[name=csrf-token]').content;
  var VE = window.VE;
  var frame = $('#ve-frame'), stage = $('#ve-stage'), P = $('#ve-props');
  var doc, win, sel = null, selKey = '', scope = 'page';
  var obj = function (x) { return (x && !Array.isArray(x)) ? x : {}; };
  var BP = VE.breakpoints || {tablet: 900, mobile: 600};
  var DEVNAME = {desktop: 'Desktop', tablet: 'Tablet', mobile: 'Mobile'};
  var state = {
    rules: {page: obj(VE.page.rules), global: obj(VE.global.rules)},          // desktop (applies everywhere)
    rulesT: {page: obj(VE.page.tablet), global: obj(VE.global.tablet)},       // screens up to BP.tablet
    rulesM: {page: obj(VE.page.mobile), global: obj(VE.global.mobile)},       // screens up to BP.mobile
    css: VE.page.css || '', texts: {}, theme: {}
  };
  var dev = 'desktop';
  function R() { return dev === 'tablet' ? state.rulesT : dev === 'mobile' ? state.rulesM : state.rules; }
  var orig = {}, history = [], hi = -1, dirty = false, ct;
  var UNITLESS = /^(font-weight|opacity|line-height|z-index|flex-grow|flex-shrink|order)$/;

  // ---------- helpers ----------
  function h(tag, attrs) {
    var e = document.createElement(tag), k, kids = Array.prototype.slice.call(arguments, 2);
    for (k in (attrs || {})) {
      if (k === 'class') e.className = attrs[k];
      else if (k.slice(0, 2) === 'on') e.addEventListener(k.slice(2), attrs[k]);
      else e.setAttribute(k, attrs[k]);
    }
    kids.forEach(function (c) { if (c == null) return; (Array.isArray(c) ? c : [c]).forEach(function (x) { e.append(x instanceof Node ? x : document.createTextNode(x)); }); });
    return e;
  }
  function rgbToHex(c) {
    var m = /rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)/.exec(c || '');
    if (!m) return /^#[0-9a-f]{6}$/i.test(c || '') ? c : '#000000';
    return '#' + [m[1], m[2], m[3]].map(function (n) { return ('0' + (+n).toString(16)).slice(-2); }).join('');
  }
  function norm(prop, v) {
    v = String(v).trim();
    if (/^-?\d+(\.\d+)?$/.test(v) && v !== '0' && !UNITLESS.test(prop)) return v + 'px';
    return v;
  }
  function label(el) {
    var s = el.tagName.toLowerCase(), c;
    if (el.id) s += '#' + el.id;
    c = Array.prototype.slice.call(el.classList).slice(0, 2).join('.');
    return c ? s + '.' + c : s;
  }
  function snippet(el) { return el.childElementCount ? '' : (el.textContent || '').trim().slice(0, 28); }

  // ---------- selector for an element (stable attribute, else a structural path) ----------
  function selFor(el) {
    var a, attrs = ['data-edit', 'data-edit-img', 'data-edit-link'], i, s, parts = [], n = el, idx;
    for (i = 0; i < attrs.length; i++) {
      if (el.hasAttribute(attrs[i])) {
        s = '[' + attrs[i] + '="' + el.getAttribute(attrs[i]).replace(/"/g, '\\"') + '"]';
        try { if (doc.querySelectorAll(s).length === 1) return s; } catch (e) {}
      }
    }
    while (n && n.nodeType === 1 && n !== doc.body && n !== doc.documentElement) {
      if (n.id) { parts.unshift('#' + win.CSS.escape(n.id)); break; }
      idx = Array.prototype.indexOf.call(n.parentNode.children, n) + 1;
      parts.unshift(n.tagName.toLowerCase() + ':nth-child(' + idx + ')');
      n = n.parentNode;
    }
    if (parts[0] && parts[0].charAt(0) !== '#') parts.unshift('body');
    return parts.join('>');
  }
  function scopeOf(el) { return el.closest('header,footer') ? 'global' : 'page'; }

  // ---------- applying changes to the preview ----------
  function gen(rs) {
    return Object.keys(rs).map(function (s) {
      var d = Object.keys(rs[s]).filter(function (k) { return rs[s][k] !== '' && rs[s][k] != null; })
        .map(function (k) { return k + ':' + rs[s][k] + ' !important'; }).join(';');
      return d ? s + '{' + d + '}' : '';
    }).join('\n');
  }
  function mq(name, r) {
    var c = (gen(r.global) + '\n' + gen(r.page)).trim();
    return c ? '@media (max-width:' + BP[name] + 'px){\n' + c + '\n}\n' : '';
  }
  function apply() {
    var st = doc && doc.getElementById('page-styles');
    // same order as the live site: desktop, then tablet, then mobile (smaller screens win), then custom CSS
    if (st) st.textContent = gen(state.rules.global) + '\n' + gen(state.rules.page) + '\n' + mq('tablet', state.rulesT) + mq('mobile', state.rulesM) + state.css;
    renderChanges();
  }
  function applyTheme() {
    if (!doc) return;
    VE.themeVars.forEach(function (v) {
      if (state.theme[v]) doc.documentElement.style.setProperty('--' + v, state.theme[v]);
      else doc.documentElement.style.removeProperty('--' + v);
    });
  }
  function setProp(prop, val) {
    if (!sel) return;
    var r = R()[scope], s = selKey;
    val = (val === '' || val == null) ? '' : norm(prop, val);
    r[s] = r[s] || {};
    if (val === '') delete r[s][prop]; else r[s][prop] = val;
    if (!Object.keys(r[s]).length) delete r[s];
    apply(); commit(); moveSel();
  }
  function getOverride(prop) {
    var r = R()[scope][selKey];
    return r && r[prop] !== undefined ? r[prop] : null;
  }

  // ---------- history ----------
  function snap() { return JSON.stringify({rules: state.rules, rulesT: state.rulesT, rulesM: state.rulesM, css: state.css, texts: state.texts, theme: state.theme}); }
  function markDirty() { dirty = true; var s = $('#ve-status'); s.textContent = 'Unsaved changes'; s.className = 'dirty'; }
  function updUndo() { $('#ve-undo').disabled = hi <= 0; $('#ve-redo').disabled = hi >= history.length - 1; }
  function pushHistory() {
    var s = snap();
    if (s === history[hi]) return;
    history = history.slice(0, hi + 1); history.push(s);
    if (history.length > 100) history.shift();
    hi = history.length - 1; updUndo();
  }
  function commit() { markDirty(); clearTimeout(ct); ct = setTimeout(pushHistory, 350); }
  function flush() { clearTimeout(ct); pushHistory(); }
  function setContent(key, v) {
    var el = doc.querySelector('[data-edit="' + key + '"]');
    if (el) { el.innerHTML = v; return; }
    el = doc.querySelector('[data-edit-img="' + key + '"]'); if (el) { el.src = v; return; }
    el = doc.querySelector('[data-edit-link="' + key + '"]'); if (el) el.setAttribute('href', v);
  }
  function restore(s) {
    var o = JSON.parse(s), keys = {};
    Object.keys(state.texts).concat(Object.keys(o.texts)).forEach(function (k) { keys[k] = 1; });
    Object.keys(keys).forEach(function (k) { setContent(k, k in o.texts ? o.texts[k] : orig[k]); });
    state.rules = o.rules; state.rulesT = o.rulesT; state.rulesM = o.rulesM; state.css = o.css; state.texts = o.texts; state.theme = o.theme;
    $('#ve-css').value = state.css; apply(); applyTheme(); renderTheme(); renderProps(); markDirty();
  }
  function undo() { flush(); if (hi > 0) { hi--; restore(history[hi]); updUndo(); } }
  function redo() { flush(); if (hi < history.length - 1) { hi++; restore(history[hi]); updUndo(); } }

  // ---------- text / image / link content ----------
  function setText(key, el, v) {
    if (!(key in orig)) orig[key] = el.innerHTML;
    state.texts[key] = v.trim(); commit();
  }
  function setAsset(kind, key, el, v) {
    if (!(key in orig)) orig[key] = kind === 'img' ? el.getAttribute('src') : el.getAttribute('href');
    state.texts[key] = v; setContent(key, v); commit();
  }

  // ---------- overlay inside the preview ----------
  var hov, selBox;
  function placeBox(box, el) {
    if (!el || !el.isConnected) { box.style.display = 'none'; return; }
    var r = el.getBoundingClientRect();
    box.style.cssText = 'display:block;left:' + r.left + 'px;top:' + r.top + 'px;width:' + r.width + 'px;height:' + r.height + 'px';
    if (box === selBox) { box.dataset.l = label(el) + '  ' + Math.round(r.width) + '×' + Math.round(r.height); box.classList.toggle('low', r.top < 22); }
  }
  function moveSel() { placeBox(selBox, sel); }
  function tick() { if (sel) moveSel(); requestAnimationFrame(tick); }

  function setupFrame() {
    doc = frame.contentDocument; win = frame.contentWindow;
    var st = doc.createElement('style');
    st.textContent = '#ve-hover,#ve-sel{position:fixed;z-index:2147483647;pointer-events:none;display:none;box-sizing:border-box}' +
      '#ve-hover{outline:1px dashed #60a5fa;background:rgba(96,165,250,.08)}' +
      '#ve-sel{outline:2px solid #2563eb}' +
      '#ve-sel::before{content:attr(data-l);position:absolute;left:-2px;bottom:100%;background:#2563eb;color:#fff;font:600 11px/1 system-ui,sans-serif;padding:4px 7px;border-radius:5px 5px 5px 0;white-space:nowrap;margin-bottom:0}' +
      '#ve-sel.low::before{bottom:auto;top:100%;border-radius:0 5px 5px 5px}' +
      '[contenteditable=true]{outline:2px solid #2563eb!important;cursor:text!important;user-select:text!important;-webkit-user-select:text!important}' +
      'body{cursor:default}';
    doc.head.appendChild(st);
    hov = doc.createElement('div'); hov.id = 've-hover'; selBox = doc.createElement('div'); selBox.id = 've-sel';
    doc.body.appendChild(hov); doc.body.appendChild(selBox);
    sel = null;
    doc.addEventListener('mouseover', function (e) { if (isUi(e.target)) return; placeBox(hov, e.target === sel ? null : e.target); }, true);
    doc.addEventListener('mouseleave', function () { hov.style.display = 'none'; });
    doc.addEventListener('click', onClick, true);
    doc.addEventListener('dblclick', onDbl, true);
    doc.addEventListener('submit', function (e) { e.preventDefault(); }, true);
    doc.addEventListener('keydown', onKey, true);
    win.addEventListener('scroll', function () { hov.style.display = 'none'; moveSel(); }, true);
    win.addEventListener('resize', moveSel);
    doc.addEventListener('input', function (e) {
      var el = e.target.closest && e.target.closest('[data-edit]');
      if (el && el.isContentEditable) { setText(el.getAttribute('data-edit'), el, el.innerHTML); var t = $('#ve-text'); if (t && sel === el) t.value = el.innerHTML; }
    });
    applyTheme(); apply(); renderProps(); renderTheme();
    if (hi < 0) { history = [snap()]; hi = 0; updUndo(); }
  }
  function isUi(el) { return el === hov || el === selBox; }

  function onClick(e) {
    var el = e.target;
    if (isUi(el)) return;
    e.preventDefault(); e.stopPropagation();
    if (el.isContentEditable && el === sel) return; // caret movement while typing
    select(el);
  }
  function onDbl(e) {
    var el = e.target.closest('[data-edit]');
    if (!el) return;
    e.preventDefault(); select(el);
    el.contentEditable = 'true'; el.focus();
    el.addEventListener('blur', function f() { el.removeAttribute('contenteditable'); el.removeEventListener('blur', f); });
    el.addEventListener('keydown', function k(ev) { if (ev.key === 'Escape') el.blur(); });
  }
  function onKey(e) {
    var typing = e.target.isContentEditable;
    if ((e.ctrlKey || e.metaKey) && !typing) {
      if (e.key === 'z') { e.preventDefault(); e.shiftKey ? redo() : undo(); }
      else if (e.key === 'y') { e.preventDefault(); redo(); }
      else if (e.key === 's') { e.preventDefault(); save(); }
    } else if (e.key === 'Escape' && !typing) { deselect(); }
  }

  function select(el) {
    if (el === doc.documentElement) el = doc.body;
    sel = el; selKey = selFor(el); scope = scopeOf(el);
    $$('#ve-tabs button').forEach(function (b) { if (b.dataset.tab === 'props') b.click(); });
    moveSel(); renderProps();
  }
  function deselect() { sel = null; selBox.style.display = 'none'; renderProps(); }

  // ---------- properties panel ----------
  function field(label_, control) { return h('div', {class:  've-row'}, h('label', {}, label_), control); }
  function inputText(prop, ph) {
    var cs = win.getComputedStyle(sel), o = getOverride(prop);
    var i = h('input', {type: 'text', placeholder: ph || ''}); i.value = o !== null ? o : cs.getPropertyValue(prop).replace(/(\d+\.\d)\d+px/g, '$1px');
    i.addEventListener('change', function () { setProp(prop, i.value); });
    i.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { setProp(prop, i.value); i.blur(); }
      if ((e.key === 'ArrowUp' || e.key === 'ArrowDown') && /^-?\d+(\.\d+)?(px|em|rem|%)?$/.test(i.value)) {
        e.preventDefault(); var m = /^(-?[\d.]+)(.*)$/.exec(i.value), step = e.shiftKey ? 10 : 1;
        i.value = (+m[1] + (e.key === 'ArrowUp' ? step : -step)) + (m[2] || (UNITLESS.test(prop) ? '' : 'px')); setProp(prop, i.value);
      }
    });
    return i;
  }
  function inputSelect(prop, opts) {
    var cs = win.getComputedStyle(sel), o = getOverride(prop), cur = o !== null ? o : cs.getPropertyValue(prop), s = h('select'), found = false;
    opts.forEach(function (x) {
      var v = Array.isArray(x) ? x[0] : x, l = Array.isArray(x) ? x[1] : x;
      var op = h('option', {value: v}, l); s.append(op);
      if (v === cur || (prop === 'font-family' && cur.split(',')[0].replace(/['"\s]/g, '') === v.split(',')[0].replace(/['"\s]/g, ''))) { op.selected = true; found = true; }
    });
    if (!found) { var extra = h('option', {value: cur}, cur.length > 26 ? cur.slice(0, 26) + '…' : cur); extra.selected = true; s.prepend(extra); }
    s.addEventListener('change', function () { setProp(prop, s.value); });
    return s;
  }
  function inputColor(prop) {
    var cs = win.getComputedStyle(sel), o = getOverride(prop), cur = o !== null ? o : cs.getPropertyValue(prop);
    var pick = h('input', {type: 'color'}), txt = h('input', {type: 'text'});
    pick.value = rgbToHex(cur); txt.value = cur;
    pick.addEventListener('input', function () { txt.value = pick.value; setProp(prop, pick.value); });
    txt.addEventListener('change', function () { setProp(prop, txt.value); if (/^#[0-9a-f]{6}$/i.test(txt.value)) pick.value = txt.value; });
    return h('div', {class: 've-color'}, pick, txt);
  }
  function inputSeg(prop, opts) {
    var cs = win.getComputedStyle(sel), o = getOverride(prop), cur = o !== null ? o : cs.getPropertyValue(prop), box = h('div', {class: 've-seg'});
    opts.forEach(function (x) {
      var b = h('button', {type: 'button', title: x[0]}, x[1]); if (cur === x[0] || (cur === 'start' && x[0] === 'left')) b.className = 'on';
      b.addEventListener('click', function () { setProp(prop, x[0]); $$('button', box).forEach(function (y) { y.className = ''; }); b.className = 'on'; });
      box.append(b);
    });
    return box;
  }
  function inputRange(prop) {
    var cs = win.getComputedStyle(sel), o = getOverride(prop), r = h('input', {type: 'range', min: 0, max: 1, step: 0.05});
    r.value = o !== null ? o : cs.getPropertyValue(prop);
    r.addEventListener('input', function () { setProp(prop, r.value); });
    return r;
  }
  function box4(title, base, sides) {
    var cs = win.getComputedStyle(sel), g = h('div', {class: 've-box'});
    sides.forEach(function (s) {
      var prop = base + '-' + s, o = getOverride(prop), i = h('input', {type: 'text'});
      i.value = o !== null ? o : cs.getPropertyValue(prop);
      i.addEventListener('change', function () { setProp(prop, i.value); });
      g.append(h('div', {}, h('label', {}, s.slice(0, 1).toUpperCase() + (s.length > 4 ? '' : '')), i));
    });
    return h('div', {}, h('div', {class: 've-cap'}, title), g);
  }
  function section(title, kids, open) {
    var d = h('details', {class: 've-sec'}, h('summary', {}, title), kids);
    if (open !== false) d.open = true; return d;
  }

  var FONTS = [['inherit', 'Inherit'], ["'Plus Jakarta Sans',sans-serif", 'Plus Jakarta Sans'], ["'Playfair Display',serif", 'Playfair Display'], ["'Hind Siliguri',sans-serif", 'Hind Siliguri'], ['system-ui,sans-serif', 'System UI'], ['Georgia,serif', 'Georgia'], ['monospace', 'Monospace']];
  var WEIGHTS = [['400', 'Regular'], ['500', 'Medium'], ['600', 'Semibold'], ['700', 'Bold'], ['800', 'Extra bold']];

  function renderProps() {
    P.innerHTML = '';
    if (!sel) {
      P.append(h('div', {class: 've-empty'}, h('b', {}, 'Nothing selected'), 'Click any element in the preview to edit it. Double-click text to type directly on the page.'));
      return;
    }
    var cs = win.getComputedStyle(sel), key = sel.getAttribute('data-edit'), imgKey = sel.getAttribute('data-edit-img'), linkKey = sel.getAttribute('data-edit-link');
    var isImg = sel.tagName === 'IMG' && imgKey;

    // layers
    var chain = [], n = sel;
    while (n && n !== doc.documentElement) { chain.unshift(n); n = n.parentElement; }
    var layers = h('div', {class: 've-layers'});
    chain.slice(-7).forEach(function (a, i, arr) {
      var last = a === sel, b = h('button', {class: 've-layer' + (last ? ' cur' : ''), type: 'button', style: 'padding-left:' + (6 + i * 10) + 'px'}, label(a), h('i', {}, last ? '' : ''));
      b.addEventListener('click', function () { select(a); });
      b.addEventListener('mouseenter', function () { placeBox(hov, a); });
      layers.append(b);
    });
    Array.prototype.slice.call(sel.children).filter(function (c) { return !isUi(c); }).slice(0, 25).forEach(function (c) {
      var b = h('button', {class: 've-layer', type: 'button', style: 'padding-left:' + (6 + Math.min(chain.length, 7) * 10) + 'px'}, label(c), h('i', {}, snippet(c)));
      b.addEventListener('click', function () { select(c); });
      b.addEventListener('mouseenter', function () { placeBox(hov, c); });
      layers.append(b);
    });
    P.append(layers);

    P.append(h('div', {class: 've-tools'},
      h('button', {type: 'button', onclick: function () { if (sel.parentElement && sel.parentElement !== doc.body) select(sel.parentElement); }}, '↑ Parent'),
      h('button', {type: 'button', onclick: function () { delete R().page[selKey]; delete R().global[selKey]; apply(); commit(); renderProps(); moveSel(); }}, dev === 'desktop' ? 'Reset element' : 'Reset on ' + DEVNAME[dev].toLowerCase()),
      h('button', {type: 'button', class: 'danger', onclick: function () { setProp('display', getOverride('display') === 'none' ? '' : 'none'); renderProps(); }}, getOverride('display') === 'none' ? 'Show' : 'Hide')
    ));

    if (scope === 'global') P.append(h('div', {class: 've-sec'}, h('div', {class: 've-note'}, 'Header/footer: style changes here apply to every page.')));

    // content
    if (key || isImg || linkKey) {
      var c = [];
      if (key) {
        var ta = h('textarea', {id: 've-text', spellcheck: 'false'}); ta.value = sel.innerHTML.trim();
        ta.addEventListener('input', function () { sel.innerHTML = ta.value; setText(key, sel, ta.value); moveSel(); });
        c.push(h('div', {class: 've-row', style: 'grid-template-columns:1fr'}, ta), h('div', {class: 've-note'}, 'HTML allowed (e.g. <b>bold</b>).'));
      }
      if (isImg) {
        c.push(h('img', {class: 've-img', src: sel.getAttribute('src')}));
        var iu = h('input', {type: 'text'}); iu.value = sel.getAttribute('src') || '';
        iu.addEventListener('change', function () { setAsset('img', imgKey, sel, iu.value); });
        c.push(field('Image URL', iu), h('div', {class: 've-row', style: 'grid-template-columns:1fr 1fr'},
          h('button', {class: 've-btn', type: 'button', onclick: function () {
            MediaPicker.open({type: 'image', onSelect: function (m) { setAsset('img', imgKey, sel, m.url); renderProps(); }});
          }}, '🖼 Library'),
          h('button', {class: 've-btn', type: 'button', onclick: function () { $('#ve-file').click(); }}, '⬆ Upload')));
      }
      if (linkKey) {
        var lu = h('input', {type: 'text'}); lu.value = sel.getAttribute('href') || '';
        lu.addEventListener('change', function () { setAsset('link', linkKey, sel, lu.value); });
        c.push(field('Link URL', lu));
      }
      P.append(section('Content', c));
    }

    // text
    P.append(section('Text', [
      field('Font', inputSelect('font-family', FONTS)),
      field('Weight', inputSelect('font-weight', WEIGHTS)),
      field('Size', inputText('font-size', '16px')),
      field('Line height', inputText('line-height', '1.5')),
      field('Spacing', inputText('letter-spacing', 'normal')),
      field('Color', inputColor('color')),
      field('Align', inputSeg('text-align', [['left', '⇤'], ['center', '↔'], ['right', '⇥'], ['justify', '☰']])),
      field('Case', inputSelect('text-transform', ['none', 'uppercase', 'lowercase', 'capitalize'])),
      field('Style', inputSelect('font-style', ['normal', 'italic'])),
      field('Decoration', inputSelect('text-decoration-line', ['none', 'underline', 'line-through']))
    ]));
    // background
    P.append(section('Background', [
      field('Color', inputColor('background-color')),
      field('Image / gradient', inputText('background-image', 'url(...) or linear-gradient(...)')),
      field('Size', inputSelect('background-size', ['auto', 'cover', 'contain'])),
      field('Position', inputText('background-position', 'center'))
    ]));
    // size
    P.append(section('Size', [
      field('Width', inputText('width', 'auto')), field('Height', inputText('height', 'auto')),
      field('Min width', inputText('min-width')), field('Max width', inputText('max-width')),
      field('Min height', inputText('min-height')), field('Max height', inputText('max-height')),
      field('Fit', inputSelect('object-fit', ['fill', 'cover', 'contain', 'none']))
    ], false));
    // spacing
    P.append(section('Spacing', [box4('Padding (top · right · bottom · left)', 'padding', ['top', 'right', 'bottom', 'left']), box4('Margin (top · right · bottom · left)', 'margin', ['top', 'right', 'bottom', 'left'])], false));
    // border
    P.append(section('Border', [
      field('Radius', inputText('border-radius', '0px')),
      field('Width', inputText('border-top-width', '0px')),
      field('Style', inputSelect('border-top-style', ['none', 'solid', 'dashed', 'dotted'])),
      field('Color', inputColor('border-top-color'))
    ], false));
    // layout
    P.append(section('Layout', [
      field('Display', inputSelect('display', ['block', 'flex', 'inline-flex', 'grid', 'inline-block', 'inline', 'none'])),
      field('Direction', inputSelect('flex-direction', ['row', 'column', 'row-reverse', 'column-reverse'])),
      field('Justify', inputSelect('justify-content', ['flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly'])),
      field('Align items', inputSelect('align-items', ['normal', 'flex-start', 'center', 'flex-end', 'stretch', 'baseline'])),
      field('Wrap', inputSelect('flex-wrap', ['nowrap', 'wrap'])),
      field('Gap', inputText('gap', '0px')),
      field('Position', inputSelect('position', ['static', 'relative', 'absolute', 'fixed', 'sticky'])),
      field('Overflow', inputSelect('overflow', ['visible', 'hidden', 'auto', 'scroll'])),
      field('Z-index', inputText('z-index', 'auto'))
    ], false));
    // effects
    P.append(section('Effects', [
      field('Opacity', inputRange('opacity')),
      field('Shadow', inputText('box-shadow', '0 8px 24px rgba(0,0,0,.2)')),
      field('Transform', inputText('transform', 'rotate(2deg)')),
      field('Filter', inputText('filter', 'blur(2px)'))
    ], false));
  }

  // ---------- Code tab: changed elements ----------
  function renderChanges() {
    var box = $('#ve-changes'), count = 0;
    if (!box) return;
    box.innerHTML = '';
    [['desktop', state.rules], ['tablet', state.rulesT], ['mobile', state.rulesM]].forEach(function (dv) {
      ['global', 'page'].forEach(function (sc) {
        var map = dv[1][sc];
        Object.keys(map).forEach(function (s) {
          count++;
          var props = Object.keys(map[s]).map(function (k) { return k + ': ' + map[s][k]; }).join('; ');
          var del = h('button', {type: 'button', title: 'Reset'}, '✕ reset');
          del.addEventListener('click', function () { delete map[s]; apply(); commit(); renderProps(); moveSel(); });
          var b = h('b', {}, s.length > 70 ? '…' + s.slice(-70) : s);
          b.addEventListener('click', function () { try { var el = doc.querySelector(s); if (el) { el.scrollIntoView({block: 'center'}); select(el); } } catch (e) {} });
          box.append(h('div', {class: 've-chg'}, del, b, h('span', {}, (dv[0] !== 'desktop' ? '[' + DEVNAME[dv[0]].toLowerCase() + '] ' : '') + (sc === 'global' ? '[all pages] ' : '') + props)));
        });
      });
    });
    $('#ve-count').textContent = count ? '(' + count + ')' : '';
    if (!count) box.append(h('div', {class: 've-note'}, 'No style changes yet.'));
  }

  // ---------- Tweaks tab: theme colors ----------
  function renderTheme() {
    var box = $('#ve-theme'); if (!box || !doc) return;
    box.innerHTML = '';
    var names = {p: 'Primary', pd: 'Primary dark', soft: 'Soft background', amber: 'Accent', ink: 'Text', muted: 'Muted text', line: 'Lines', bg: 'Page background', dark: 'Dark sections'};
    VE.themeVars.forEach(function (v) {
      var cur = state.theme[v] || win.getComputedStyle(doc.documentElement).getPropertyValue('--' + v).trim();
      var pick = h('input', {type: 'color'}); pick.value = rgbToHex(/^#/.test(cur) ? hexToRgb(cur) : cur);
      var txt = h('input', {type: 'text'}); txt.value = cur;
      var set = function (val) { if (val) state.theme[v] = val; else delete state.theme[v]; applyTheme(); commit(); };
      pick.addEventListener('input', function () { txt.value = pick.value; set(pick.value); });
      txt.addEventListener('change', function () { if (/^#[0-9a-f]{3,8}$/i.test(txt.value)) { set(txt.value); if (txt.value.length === 7) pick.value = txt.value; } });
      box.append(field(names[v] || v, h('div', {class: 've-color'}, pick, txt)));
    });
    box.append(h('div', {class: 've-note'}, 'Applies to the whole site (all pages) when you save.'));
  }
  function hexToRgb(hex) {
    hex = hex.replace('#', ''); if (hex.length === 3) hex = hex.replace(/(.)/g, '$1$1');
    return 'rgb(' + parseInt(hex.slice(0, 2), 16) + ',' + parseInt(hex.slice(2, 4), 16) + ',' + parseInt(hex.slice(4, 6), 16) + ')';
  }

  // ---------- save ----------
  function save() {
    flush();
    var btn = $('#ve-save'), st = $('#ve-status'); btn.disabled = true; st.textContent = 'Saving…'; st.className = '';
    return fetch('/admin/editor/save', {
      method: 'POST', headers: {'X-CSRF-TOKEN': token, 'Content-Type': 'application/json', 'Accept': 'application/json'},
      body: JSON.stringify({path: VE.path,
        page: {rules: state.rules.page, tablet: state.rulesT.page, mobile: state.rulesM.page, css: state.css},
        global: {rules: state.rules.global, tablet: state.rulesT.global, mobile: state.rulesM.global},
        texts: state.texts, theme: state.theme})
    }).then(function (r) { if (!r.ok) throw r; return r.json(); })
      .then(function (j) { dirty = false; st.textContent = j.changed === false ? 'Nothing to save' : 'Saved ✓'; st.className = 'ok'; if (j.changed !== false) loadHistory(); })
      .catch(function () { st.textContent = 'Save failed ✗'; st.className = 'dirty'; })
      .then(function () { btn.disabled = false; });
  }

  // ---------- wiring ----------
  $$('#ve-tabs button').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('#ve-tabs button').forEach(function (x) { x.classList.toggle('on', x === b); });
      $$('.ve-tab').forEach(function (t) { t.classList.toggle('on', t.id === 'tab-' + b.dataset.tab); });
    });
  });
  function devBar() {
    var bar = $('#ve-dev'); if (!bar) return;
    bar.hidden = dev === 'desktop';
    bar.textContent = dev === 'desktop' ? '' : 'Editing for ' + DEVNAME[dev].toLowerCase() + ' — style changes apply only to screens up to ' + BP[dev] + 'px wide. Text and image changes are the same on every screen.';
  }
  $$('#ve-views button').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('#ve-views button').forEach(function (x) { x.classList.toggle('on', x === b); });
      frame.style.width = b.dataset.w; stage.classList.toggle('sized', b.dataset.w !== '100%');
      dev = b.dataset.dev || 'desktop'; devBar();
      setTimeout(function () { renderProps(); moveSel(); }, 250); // the page re-flows first, so measured values are right
    });
  });

  // ---------- History tab: earlier saves of this page ----------
  function loadHistory() {
    var box = $('#ve-versions'); if (!box) return;
    fetch('/admin/editor/versions?path=' + encodeURIComponent(VE.path), {headers: {'Accept': 'application/json'}})
      .then(function (r) { return r.json(); })
      .then(function (list) {
        box.innerHTML = '';
        if (!list.length) { box.append(h('div', {class: 've-note'}, 'Nothing yet. Every time you save, the page as it was just before is kept here, so you can go back.')); return; }
        list.forEach(function (v) {
          var btn = h('button', {type: 'button', class: 've-btn'}, 'Restore');
          btn.addEventListener('click', function () {
            var msg = 'Put this page back to how it was before this save?' + (dirty ? '\n\nYour unsaved changes will be lost.' : '') + '\n\nThe current version is kept in this list, so you can undo this too.';
            if (!confirm(msg)) return;
            btn.disabled = true;
            fetch('/admin/editor/restore/' + v.id, {method: 'POST', headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json'}})
              .then(function (r) { if (!r.ok) throw r; dirty = false; location.reload(); })
              .catch(function () { btn.disabled = false; $('#ve-status').textContent = 'Restore failed ✗'; });
          });
          box.append(h('div', {class: 've-ver'}, h('div', {}, h('b', {}, v.ago), h('span', {class: 've-note', title: v.at}, ' · ' + (v.by || 'someone'))), h('div', {class: 've-note'}, v.summary || ''), btn));
        });
      }).catch(function () { box.textContent = 'Could not load the history.'; });
  }
  var resetPage = $('#ve-reset-page');
  if (resetPage) resetPage.addEventListener('click', function () {
    if (!confirm('Remove all style changes made on this page (desktop, tablet and mobile)? Header/footer styles and texts are not touched. You can still undo with Ctrl+Z before saving.')) return;
    state.rules.page = {}; state.rulesT.page = {}; state.rulesM.page = {}; state.css = ''; $('#ve-css').value = '';
    apply(); commit(); renderProps(); moveSel();
  });
  $('#ve-css').value = state.css;
  $('#ve-css').addEventListener('input', function () { state.css = this.value; apply(); commit(); });
  $('#ve-undo').onclick = undo; $('#ve-redo').onclick = redo; $('#ve-save').onclick = save;
  $('#ve-page').addEventListener('change', function () {
    var to = this.value;
    if (dirty && !confirm('You have unsaved changes. Leave this page without saving?')) { this.value = VE.path; return; }
    dirty = false; location.href = '/admin/editor?path=' + encodeURIComponent(to);
  });
  $('#ve-file').addEventListener('change', function () {
    var f = this.files[0], key = sel && sel.getAttribute('data-edit-img'); this.value = '';
    if (!f || !key) return;
    var fd = new FormData(); fd.append('key', key); fd.append('file', f);
    $('#ve-status').textContent = 'Uploading…';
    fetch('/admin/inline/image', {method: 'POST', headers: {'X-CSRF-TOKEN': token, 'Accept': 'application/json'}, body: fd})
      .then(function (r) { if (!r.ok) throw r; return r.json(); })
      .then(function (j) { setAsset('img', key, sel, j.url); renderProps(); $('#ve-status').textContent = 'Image uploaded'; })
      .catch(function () { $('#ve-status').textContent = 'Upload failed ✗'; });
  });
  document.addEventListener('keydown', function (e) {
    var t = e.target.tagName;
    if ((e.ctrlKey || e.metaKey) && (e.key === 's')) { e.preventDefault(); save(); }
    else if ((e.ctrlKey || e.metaKey) && !/INPUT|TEXTAREA|SELECT/.test(t)) {
      if (e.key === 'z') { e.preventDefault(); e.shiftKey ? redo() : undo(); } else if (e.key === 'y') { e.preventDefault(); redo(); }
    } else if (e.key === 'Escape' && !/INPUT|TEXTAREA|SELECT/.test(t)) deselect();
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

  loadHistory();
  frame.addEventListener('load', setupFrame);
  frame.src = VE.path + (VE.path.indexOf('?') < 0 ? '?' : '&') + '_editor=1';
  requestAnimationFrame(tick);
})();
