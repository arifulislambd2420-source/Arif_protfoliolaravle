// Inline editor (only loaded for logged-in admins)
(function () {
  var token = document.querySelector('meta[name=csrf-token]').content, msg = document.getElementById('cms-msg'), on = false, imgKey, imgEl;
  function save(url, body, isForm) {
    msg.textContent = 'Saving…';
    return fetch(url, {method: 'POST', headers: isForm ? {'X-CSRF-TOKEN': token, 'Accept': 'application/json'} : {'X-CSRF-TOKEN': token, 'Content-Type': 'application/json', 'Accept': 'application/json'}, body: isForm ? body : JSON.stringify(body)})
      .then(function (r) { if (!r.ok) throw r; return r.json(); })
      .then(function (j) { msg.textContent = 'Saved ✓'; setTimeout(function () { msg.textContent = ''; }, 1500); return j; })
      .catch(function () { msg.textContent = 'Error ✗'; });
  }
  function setMode(v) {
    on = v; document.body.classList.toggle('editing', on);
    document.getElementById('cms-toggle').classList.toggle('on', on);
    document.getElementById('cms-toggle').textContent = on ? '✓ Done' : '✎ Edit page';
    document.querySelectorAll('[data-edit]').forEach(function (el) { el.contentEditable = on; });
    try { localStorage.cmsEdit = on ? 1 : ''; } catch (e) {}
  }
  document.getElementById('cms-toggle').onclick = function () { setMode(!on); };
  document.addEventListener('focusin', function (e) { var el = e.target.closest('[data-edit]'); if (el && on && el.dataset.orig === undefined) el.dataset.orig = el.innerHTML; });
  document.addEventListener('focusout', function (e) {
    var el = e.target.closest('[data-edit]'); if (!el || !on) return;
    if (el.innerHTML !== el.dataset.orig) { save('/admin/inline', {key: el.dataset.edit, value: el.innerHTML.trim()}); el.dataset.orig = el.innerHTML; }
  });
  document.addEventListener('keydown', function (e) { if (on && e.key === 'Enter' && !e.shiftKey && e.target.closest('[data-edit]') && !/^(P|DIV|LI|BLOCKQUOTE)$/.test(e.target.tagName)) { e.preventDefault(); e.target.blur(); } });
  document.addEventListener('paste', function (e) { if (!on || !e.target.closest('[data-edit]')) return; e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain')); });
  // clicks in edit mode: images → replace, links → Alt/Ctrl+click to change URL, other links don't navigate
  document.addEventListener('click', function (e) {
    if (!on || e.target.closest('#cms-bar')) return;
    var img = e.target.closest('[data-edit-img]'), link = e.target.closest('[data-edit-link]');
    if (img) {
      e.preventDefault(); e.stopPropagation(); imgKey = img.dataset.editImg; imgEl = img;
      var u = prompt('Paste an image URL, or leave empty and press OK to upload a file:', img.getAttribute('src'));
      if (u === null) return;
      if (u && u !== img.getAttribute('src')) { img.src = u; save('/admin/inline', {key: imgKey, value: u}); } else if (!u) document.getElementById('cms-file').click();
      return;
    }
    if (link) {
      e.preventDefault();
      if (e.altKey || e.ctrlKey || e.metaKey) {
        var h = prompt('Link URL:', link.getAttribute('href'));
        if (h !== null && h !== link.getAttribute('href')) { link.setAttribute('href', h); save('/admin/inline', {key: link.dataset.editLink, value: h}); }
      }
    }
  }, true);
  document.getElementById('cms-file').onchange = function () {
    if (!this.files[0]) return; var fd = new FormData(); fd.append('key', imgKey); fd.append('file', this.files[0]);
    save('/admin/inline/image', fd, true).then(function (j) { if (j && j.url) imgEl.src = j.url; });
    this.value = '';
  };
  try { if (localStorage.cmsEdit) setMode(true); } catch (e) {}
})();
