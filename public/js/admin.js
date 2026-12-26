// Admin shell: sidebar, theme, toasts, command palette (Ctrl+K), image picker buttons.
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var A = window.ADMIN || {};
  var store = {
    get: function (k) { try { return JSON.parse(localStorage.getItem(k)); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
  };
  window.csrf = function () { return $('meta[name=csrf-token]').content; };

  // ---------- toasts ----------
  window.toast = function (msg, type) {
    var t = document.createElement('div');
    t.className = 'toast ' + (type || '');
    t.textContent = msg; $('#toasts').appendChild(t);
    setTimeout(function () { t.style.transition = 'opacity .3s'; t.style.opacity = 0; setTimeout(function () { t.remove(); }, 300); }, type === 'err' ? 6500 : 3200);
  };
  if (A.flash) { if (A.flash.ok) toast(A.flash.ok); if (A.flash.err) toast(A.flash.err, 'err'); }

  // ---------- theme ----------
  function themeIcon() {
    var dark = document.documentElement.dataset.theme === 'dark';
    $('#themebtn').innerHTML = dark
      ? '<svg class="ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>'
      : '<svg class="ico" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';
  }
  function setTheme(t) { document.documentElement.dataset.theme = t; try { localStorage.adminTheme = t; } catch (e) {} themeIcon(); }
  $('#themebtn').onclick = function () { setTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark'); };
  themeIcon();

  // ---------- sidebar ----------
  $('#burger').onclick = function () { document.body.classList.toggle('nav-open'); };
  $('#scrim').onclick = function () { document.body.classList.remove('nav-open'); };
  var shut = store.get('adminShut') || {};
  $$('.grp').forEach(function (g) {
    var k = g.dataset.g;
    if (g.dataset.open !== '1' && shut[k]) g.classList.add('shut');
    $('button', g).onclick = function () { g.classList.toggle('shut'); shut[k] = g.classList.contains('shut'); store.set('adminShut', shut); };
  });

  // ---------- command palette ----------
  var pal = $('#pal'), pin = $('#pin'), pres = $('#pres'), items = [], cur = 0, timer, reqId = 0;
  function icon(n) { return (A.icons && A.icons[n]) || ''; }
  function render(list) {
    items = list; cur = 0; pres.innerHTML = '';
    if (!list.length) { pres.innerHTML = '<div class="none">No results</div>'; return; }
    var last = null;
    list.forEach(function (it, i) {
      if (it.group !== last) { var gh = document.createElement('div'); gh.className = 'gh'; gh.textContent = it.group; pres.appendChild(gh); last = it.group; }
      var a = document.createElement('a'); a.href = it.href; a.dataset.i = i;
      a.innerHTML = icon(it.icon) + '<span></span>'; $('span', a).textContent = it.title;
      if (i === 0) a.className = 'on';
      a.onmousemove = function () { setCur(i); };
      pres.appendChild(a);
    });
  }
  function setCur(i) {
    cur = i; $$('a', pres).forEach(function (a) { a.classList.toggle('on', +a.dataset.i === i); });
    var el = $('a.on', pres); if (el) el.scrollIntoView({block: 'nearest'});
  }
  function local(q) {
    q = q.toLowerCase();
    return (A.commands || []).filter(function (c) { return !q || c[0].toLowerCase().indexOf(q) > -1 || c[3].toLowerCase().indexOf(q) > -1; })
      .map(function (c) { return {group: c[3] === 'Action' ? 'Actions' : 'Go to', title: c[0], href: c[1], icon: c[2]}; });
  }
  function search() {
    var q = pin.value.trim(), base = local(q);
    render(base);
    clearTimeout(timer);
    if (q.length < 2) return;
    var id = ++reqId;
    timer = setTimeout(function () {
      fetch('/admin/search?q=' + encodeURIComponent(q), {headers: {Accept: 'application/json'}}).then(function (r) { return r.json(); }).then(function (rows) {
        if (id !== reqId || !rows.length) return;
        render(base.concat(rows.map(function (r) { return {group: r.group, title: r.title, href: r.href, icon: 'file'}; })));
      }).catch(function () {});
    }, 180);
  }
  function openPal() { pal.classList.add('open'); pal.setAttribute('aria-hidden', 'false'); pin.value = ''; search(); setTimeout(function () { pin.focus(); }, 20); }
  function closePal() { pal.classList.remove('open'); pal.setAttribute('aria-hidden', 'true'); }
  $('#palbtn').onclick = openPal;
  pal.addEventListener('mousedown', function (e) { if (e.target === pal) closePal(); });
  pin.addEventListener('input', search);
  pin.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); setCur(Math.min(items.length - 1, cur + 1)); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); setCur(Math.max(0, cur - 1)); }
    else if (e.key === 'Enter' && items[cur]) { e.preventDefault(); location.href = items[cur].href; }
  });
  document.addEventListener('keydown', function (e) {
    var typing = /INPUT|TEXTAREA|SELECT/.test((e.target.tagName || '')) || e.target.isContentEditable;
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); pal.classList.contains('open') ? closePal() : openPal(); }
    else if (e.key === 'Escape') { closePal(); document.body.classList.remove('nav-open'); }
    else if (e.key === '/' && !typing) { e.preventDefault(); openPal(); }
  });

  // ---------- image fields with the media picker ----------
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-pick]'); if (!b) return;
    e.preventDefault();
    var input = document.getElementById(b.dataset.pick), prev = document.getElementById(b.dataset.pick + '_prev');
    if (!window.MediaPicker) return;
    MediaPicker.open({type: 'image', onSelect: function (m) {
      input.value = m.url;
      var remove = document.getElementById(b.dataset.pick + '_remove'); if (remove) remove.checked = false;
      if (prev) { prev.src = m.url; prev.style.display = ''; }
    }});
  });

  // a pasted image address shows its preview straight away
  document.addEventListener('change', function (e) {
    if (!e.target.matches('[data-image-url]')) return;
    var prev = document.getElementById(e.target.id + '_prev'), url = e.target.value.trim();
    if (prev) { prev.src = url; prev.style.display = url ? '' : 'none'; }
  });

  // ---------- notification bell (new leads + follow-ups) ----------
  var bell = $('#bellwrap');
  if (bell) {
    var bbtn = $('#bellbtn'), bmenu = $('#bellmenu'), bdot = $('#bdot'), lastSeen = +(sessionStorage.getItem('leadMax') || 0);
    var esc = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; };
    var poll = function (first) {
      fetch('/admin/notifications', {headers: {Accept: 'application/json'}}).then(function (r) { return r.json(); }).then(function (d) {
        var n = d.count + d.due;
        bdot.textContent = n > 9 ? '9+' : n; bdot.style.display = n ? '' : 'none';
        var html = '';
        if (d.due) html += '<a class="bi due" href="/admin/leads?due=1"><b>' + d.due + ' follow-up' + (d.due > 1 ? 's' : '') + ' due</b><small>Time to get back to them</small></a>';
        (d.items || []).forEach(function (it) { html += '<a class="bi" href="/admin/leads/' + it.id + '"><b>' + esc(it.title) + '</b><small>' + esc(it.sub) + ' · ' + esc(it.when) + '</small></a>'; });
        if (!html) html = '<div class="bnone">You are all caught up 🎉</div>';
        $('#bellitems').innerHTML = html;
        if (d.latest && d.latest > lastSeen) {
          if (!first && lastSeen) toast('New lead: ' + (d.items[0] ? d.items[0].title : 'someone just wrote to you'), 'info');
          lastSeen = d.latest; sessionStorage.setItem('leadMax', lastSeen);
        }
      }).catch(function () {});
    };
    bbtn.onclick = function (e) { e.stopPropagation(); bmenu.classList.toggle('open'); };
    document.addEventListener('click', function (e) { if (!bell.contains(e.target)) bmenu.classList.remove('open'); });
    poll(true); setInterval(function () { if (!document.hidden) poll(false); }, 60000);
  }

  // data-confirm on forms / buttons
  document.addEventListener('submit', function (e) {
    var m = e.target.getAttribute('data-confirm'); if (m && !confirm(m)) e.preventDefault();
  });
})();
