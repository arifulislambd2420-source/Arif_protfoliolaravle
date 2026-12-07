// Content editor: text toolbar, preview, slug helper, schedule toggle, SEO preview, unsaved-changes warning.
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var form = $('#cform'); if (!form) return;
  var dirty = false, saving = false;
  form.addEventListener('input', function () { dirty = true; });
  form.addEventListener('submit', function () { saving = true; });
  window.addEventListener('beforeunload', function (e) { if (dirty && !saving) { e.preventDefault(); e.returnValue = ''; } });

  // ---------- schedule box ----------
  var sched = $('#sched');
  if (sched) form.addEventListener('change', function (e) {
    if (e.target.name === 'status') {
      sched.style.display = e.target.value === 'scheduled' ? 'block' : 'none';
      if (e.target.value === 'scheduled') { var i = $('input', sched); if (i && !i.value) { var d = new Date(Date.now() + 3600e3); d.setMinutes(0, 0, 0); i.value = new Date(d - d.getTimezoneOffset() * 6e4).toISOString().slice(0, 16); } }
    }
  });

  // ---------- slug follows the title until you touch it ----------
  var title = $('#f_title'), slug = $('#f_slug');
  if (title && slug) {
    slug.addEventListener('input', function () { slug.dataset.touched = '1'; });
    title.addEventListener('input', function () {
      if (slug.dataset.touched === '1') return;
      slug.value = title.value.toLowerCase().normalize('NFKD').replace(/[^\x00-\x7F]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    });
  }

  // ---------- text toolbar ----------
  function wrap(ta, open, close, ph) {
    var s = ta.selectionStart, e = ta.selectionEnd, sel = ta.value.slice(s, e) || ph || '';
    ta.setRangeText(open + sel + close, s, e, 'end');
    ta.focus(); ta.selectionStart = s + open.length; ta.selectionEnd = s + open.length + sel.length;
    ta.dispatchEvent(new Event('input', { bubbles: true }));
  }
  document.querySelectorAll('.ce-tb').forEach(function (tb) {
    var ta = document.getElementById(tb.dataset.for), prev = document.getElementById(tb.dataset.for + '_prev');
    tb.addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) return;
      var t = b.dataset.t;
      if (t === 'strong' || t === 'em') wrap(ta, '<' + t + '>', '</' + t + '>', 'text');
      else if (t === 'h2' || t === 'h3') wrap(ta, '\n<' + t + '>', '</' + t + '>\n', 'Heading');
      else if (t === 'quote') wrap(ta, '\n<blockquote>', '</blockquote>\n', 'Quote');
      else if (t === 'ul') wrap(ta, '\n<ul>\n  <li>', '</li>\n  <li></li>\n</ul>\n', 'Item');
      else if (t === 'link') { var u = prompt('Link address (https://…)'); if (u) wrap(ta, '<a href="' + u.replace(/"/g, '&quot;') + '">', '</a>', 'link text'); }
      else if (t === 'form') { var f = prompt('Form slug (for example: contact)'); if (f) wrap(ta, '[form ' + f.trim() + ']', '', ''); }
      else if (t === 'img') {
        if (!window.MediaPicker) return;
        MediaPicker.open({ type: 'image', onSelect: function (m) { wrap(ta, '\n<img src="' + m.url + '" alt="' + (m.alt || m.name || '').replace(/"/g, '&quot;') + '" style="max-width:100%;border-radius:12px">\n', '', ''); } });
      } else if (t === 'preview') {
        var on = prev.style.display === 'none';
        if (on) { prev.srcdoc = '<meta charset="utf-8"><style>body{font:16px/1.7 system-ui,sans-serif;padding:18px;color:#111}img{max-width:100%}</style>' + ta.value; prev.style.height = Math.max(300, ta.offsetHeight) + 'px'; }
        prev.style.display = on ? 'block' : 'none'; ta.style.display = on ? 'none' : ''; b.classList.toggle('on', on); b.textContent = on ? 'Edit' : 'Preview';
      }
    });
    ta.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') { e.preventDefault(); wrap(ta, '<strong>', '</strong>', 'text'); }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'i') { e.preventDefault(); wrap(ta, '<em>', '</em>', 'text'); }
    });
    var counter = document.getElementById(tb.dataset.for + '_count');
    var upd = function () { var w = (ta.value.replace(/<[^>]*>/g, ' ').match(/\S+/g) || []).length; if (counter) counter.innerHTML = w + ' words · about ' + Math.max(1, Math.round(w / 200)) + ' min read · HTML is allowed, use <code>[form slug]</code> to embed a form.'; };
    ta.addEventListener('input', upd); upd();
  });

  // ---------- Google preview + counters ----------
  var mt = $('#f_meta_title'), md = $('#f_meta_description'), ex = $('#f_excerpt');
  if ($('#g_title')) {
    var set = function (el, n, min, max) { var l = el.value.length; var c = $(n); c.textContent = l + ' / ' + max; c.className = 'muted ' + (l >= min && l <= max ? 'cnt-ok' : (l ? 'cnt-warn' : '')); };
    var upd2 = function () {
      $('#g_title').textContent = (mt.value || (title && title.value) || 'Page title').slice(0, 70);
      $('#g_desc').textContent = (md.value || (ex && ex.value) || 'The text from the start of your page appears here.').slice(0, 170);
      if (slug) $('#g_url').textContent = $('#g_url').textContent.replace(/\/[^\/]*$/, '/' + (slug.value || '…'));
      set(mt, '#c_mt', 30, 60); set(md, '#c_md', 70, 160);
    };
    [mt, md, ex, title, slug].forEach(function (el) { if (el) el.addEventListener('input', upd2); });
    upd2();
  }
})();
