// Media picker modal: MediaPicker.open({type: 'image' | 'video' | 'all', onSelect: function (media) {}})
(function () {
  'use strict';
  var root, grid, body, search, state = {type: 'image', tab: 'image', q: '', page: 1, next: null, cb: null, loading: false}, timer;
  function token() { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; }
  function el(tag, cls, html) { var e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }

  function build() {
    root = el('div', 'mp'); root.setAttribute('role', 'dialog'); root.setAttribute('aria-modal', 'true');
    root.innerHTML =
      '<div class="mp-box">' +
      '<div class="mp-head"><b>Media library</b><div class="mp-tabs"></div><input type="search" placeholder="Search…" aria-label="Search media">' +
      '<button type="button" class="mp-btn p" data-up>⬆ Upload</button><button type="button" class="mp-btn" data-url>🔗 Add URL</button><button type="button" class="mp-btn mp-x" data-x aria-label="Close">✕</button></div>' +
      '<div class="mp-body"><div class="mp-over">Drop files to upload</div><div class="mp-grid"></div></div>' +
      '<div class="mp-foot"><span data-msg>Click a file to select it.</span></div>' +
      '<input type="file" multiple accept="image/*,video/mp4,video/webm" hidden>' +
      '</div>';
    document.body.appendChild(root);
    grid = root.querySelector('.mp-grid'); body = root.querySelector('.mp-body'); search = root.querySelector('input[type=search]');
    var file = root.querySelector('input[type=file]');
    root.addEventListener('mousedown', function (e) { if (e.target === root) close(); });
    root.querySelector('[data-x]').onclick = close;
    root.querySelector('[data-up]').onclick = function () { file.click(); };
    root.querySelector('[data-url]').onclick = addUrl;
    file.onchange = function () { upload(file.files); file.value = ''; };
    search.oninput = function () { clearTimeout(timer); timer = setTimeout(function () { state.q = search.value.trim(); reload(); }, 250); };
    ['dragenter', 'dragover'].forEach(function (ev) { body.addEventListener(ev, function (e) { e.preventDefault(); body.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { body.addEventListener(ev, function (e) { e.preventDefault(); body.classList.remove('over'); }); });
    body.addEventListener('drop', function (e) { upload(e.dataTransfer.files); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('open')) { e.stopPropagation(); close(); } }, true);
  }

  function tabsFor(type) {
    var t = type === 'video' ? [['video', 'Videos']] : type === 'all' ? [['all', 'All'], ['photo', 'Photos'], ['logo', 'Logos'], ['video', 'Videos']] : [['image', 'All images'], ['photo', 'Photos'], ['logo', 'Logos']];
    var box = root.querySelector('.mp-tabs'); box.innerHTML = '';
    t.forEach(function (x) {
      var b = el('button', x[0] === state.tab ? 'on' : '', x[1]); b.type = 'button';
      b.onclick = function () { state.tab = x[0]; [].forEach.call(box.children, function (c) { c.classList.toggle('on', c === b); }); reload(); };
      box.appendChild(b);
    });
  }

  function msg(t) { root.querySelector('[data-msg]').textContent = t; }

  function card(m) {
    var b = el('button', 'mp-item'); b.type = 'button'; b.title = m.name;
    var t = el('div', 't');
    if (m.type === 'video') t.innerHTML = '<span>▶ Video</span>';
    else { var i = new Image(); i.loading = 'lazy'; i.alt = m.alt || m.name; i.src = m.url; t.appendChild(i); }
    b.appendChild(t); var s = el('small'); s.textContent = m.name; b.appendChild(s);
    b.onclick = function () { var cb = state.cb; close(); if (cb) cb(m); };
    return b;
  }

  function load(append) {
    if (state.loading) return; state.loading = true;
    var url = '/admin/media/json?type=' + encodeURIComponent(state.tab) + '&q=' + encodeURIComponent(state.q) + '&page=' + state.page;
    fetch(url, {headers: {Accept: 'application/json'}}).then(function (r) { return r.json(); }).then(function (j) {
      state.loading = false; state.next = j.next;
      var old = body.querySelector('.mp-more'); if (old) old.remove();
      if (!append) grid.innerHTML = '';
      var empty = body.querySelector('.mp-empty'); if (empty) empty.remove();
      if (!j.data.length && !append) { grid.style.display = 'none'; body.appendChild(el('div', 'mp-empty', '<div>No files here yet.<br>Upload one with the button above or drop it on this window.</div>')); return; }
      grid.style.display = '';
      j.data.forEach(function (m) { grid.appendChild(card(m)); });
      if (j.next) { var more = el('button', 'mp-btn mp-more', 'Load more'); more.type = 'button'; more.onclick = function () { state.page = j.next; load(true); }; body.appendChild(more); }
    }).catch(function () { state.loading = false; msg('Could not load the library.'); });
  }
  function reload() { state.page = 1; load(false); }

  function upload(files) {
    if (!files || !files.length) return;
    var fd = new FormData(); [].forEach.call(files, function (f) { fd.append('files[]', f); });
    msg('Uploading…');
    fetch('/admin/media', {method: 'POST', headers: {'X-CSRF-TOKEN': token(), Accept: 'application/json'}, body: fd})
      .then(function (r) { return r.json(); }).then(function (j) {
        msg((j.errors && j.errors.length) ? j.errors[0] : (j.uploaded.length + ' file(s) uploaded — click to select.'));
        if (j.uploaded && j.uploaded.length) { state.tab = state.type === 'video' ? 'video' : state.type === 'all' ? 'all' : 'image'; tabsFor(state.type); search.value = ''; state.q = ''; reload(); }
      }).catch(function () { msg('Upload failed.'); });
  }

  // add a picture by its address: it is saved in the library and selected
  function addUrl() {
    var url = prompt('Paste the image address (https://…)');
    if (!url || !url.trim()) return;
    msg('Adding…');
    fetch('/admin/media/link', {method: 'POST', headers: {'X-CSRF-TOKEN': token(), Accept: 'application/json', 'Content-Type': 'application/json'}, body: JSON.stringify({url: url.trim()})})
      .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); })
      .then(function (r) {
        if (!r.ok) return msg(r.j.error || (r.j.errors && Object.values(r.j.errors)[0][0]) || r.j.message || 'Could not add link');
        if (state.type === 'image' && r.j.type === 'video') return msg('That is a video address, not an image.');
        var cb = state.cb; close(); if (cb) cb(r.j);
      }).catch(function () { msg('Could not add link'); });
  }

  function open(opts) {
    if (!root) build();
    state.type = opts.type || 'image'; state.tab = state.type === 'video' ? 'video' : state.type === 'all' ? 'all' : 'image';
    state.cb = opts.onSelect; state.q = ''; search.value = '';
    tabsFor(state.type); root.classList.add('open'); msg('Click a file to select it.'); reload();
    setTimeout(function () { search.focus(); }, 30);
  }
  function close() { if (root) root.classList.remove('open'); }

  window.MediaPicker = {open: open, close: close};
})();
