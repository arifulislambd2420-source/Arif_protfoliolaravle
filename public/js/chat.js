(function () {
  var cfg = window.__chat || {};
  if (!cfg.on) return;
  var sid = '';
  try { sid = localStorage.getItem('chat_sid') || ''; } catch (e) {}
  if (!/^[A-Za-z0-9_-]{8,64}$/.test(sid)) {
    sid = (window.crypto && crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random().toString(36).slice(2)).replace(/[^A-Za-z0-9_-]/g, '').slice(0, 40);
    try { localStorage.setItem('chat_sid', sid); } catch (e) {}
  }
  function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text) n.textContent = text; return n; }
  var btn = el('button', 'cb-fab'); btn.type = 'button'; btn.setAttribute('aria-label', 'Open chat');
  btn.innerHTML = '<svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true"><path d="M4 4h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-5 4v-4H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/></svg>';
  var box = el('div', 'cb-box'); box.hidden = true; box.setAttribute('role', 'dialog'); box.setAttribute('aria-label', cfg.name || 'Chat');
  var head = el('div', 'cb-head'); head.appendChild(el('b', '', cfg.name || 'Chat with us'));
  var waBtn = el('a', 'cb-wa', 'WhatsApp'); waBtn.target = '_blank'; waBtn.rel = 'noopener'; waBtn.title = 'Continue this chat on WhatsApp'; var wa = String(cfg.wa || '').replace(/\D/g, ''); waBtn.href = wa ? 'https://wa.me/' + wa : '#'; if (wa) head.appendChild(waBtn);
  var x = el('button', 'cb-x', '×'); x.type = 'button'; x.setAttribute('aria-label', 'Close chat'); head.appendChild(x);
  var log = el('div', 'cb-log'); log.setAttribute('aria-live', 'polite');
  var lead = el('form', 'cb-lead'); lead.hidden = true;
  lead.innerHTML = '<span>আমি কি আপনাকে কল করব? নাম ও নম্বর / ইমেইল দিন:</span><input name="name" placeholder="আপনার নাম" maxlength="80"><input name="contact" placeholder="ফোন / WhatsApp বা ইমেইল" maxlength="150" required><input name="website_hp" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true"><button type="submit">Send</button>';
  var form = el('form', 'cb-form');
  var inp = el('input'); inp.type = 'text'; inp.maxLength = 1000; inp.placeholder = cfg.placeholder || 'Type your question…'; inp.setAttribute('aria-label', 'Your message');
  var send = el('button', '', '➤'); send.type = 'submit'; send.setAttribute('aria-label', 'Send');
  form.appendChild(inp); form.appendChild(send);
  box.appendChild(head); box.appendChild(log); box.appendChild(lead); box.appendChild(form);
  document.body.appendChild(box); document.body.appendChild(btn);

  var asked = 0, started = false, said = [], adminLast = 0;
  try { adminLast = parseInt(localStorage.getItem('chat_al') || '0', 10) || 0; } catch (e) {}
  function hasHist() { try { return localStorage.getItem('chat_hist') === '1'; } catch (e) { return false; } }
  function markHist() { try { localStorage.setItem('chat_hist', '1'); } catch (e) {} }
  function setAdminLast(n) { if (n > adminLast) { adminLast = n; try { localStorage.setItem('chat_al', String(n)); } catch (e) {} } }
  function welcome() { add('bot', cfg.welcome || 'Hi! How can I help you today?'); chips(cfg.menu); }
  function addAdmin(text) {
    var m = add('admin', text); var b = el('b', '', cfg.owner || 'Ariful'); m.insertBefore(b, m.firstChild); return m;
  }
  function render(m) { if (m.role === 'user') add('me', m.content); else if (m.role === 'admin') addAdmin(m.content); else add('bot', m.content); }
  function loadHistory() {
    fetch('/chat/poll?session=' + encodeURIComponent(sid) + '&full=1', { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var list = j.messages || [];
        if (!list.length) { try { localStorage.removeItem('chat_hist'); } catch (e) {} welcome(); return; }
        list.forEach(render); setAdminLast(j.admin_last || 0);
        if (list.length < 3) chips(cfg.menu);
      }).catch(function () { welcome(); });
  }
  // your replies from the admin Chat log arrive here
  function pollAdmin() {
    if (document.hidden || !hasHist()) return;
    fetch('/chat/poll?session=' + encodeURIComponent(sid) + '&after=' + adminLast, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        var list = j.messages || []; if (!list.length) return;
        if (started) { list.forEach(function (m) { addAdmin(m.content); }); if (chipBox) { chipBox.remove(); chipBox = null; } }
        setAdminLast(j.admin_last || 0);
        if (box.hidden) { btn.classList.add('dot'); }
      }).catch(function () {});
  }
  setInterval(function () { if (!box.hidden) pollAdmin(); }, 6000);
  setInterval(function () { if (box.hidden) pollAdmin(); }, 25000);
  waBtn.addEventListener('click', function () {
    var t = said.length ? 'Hi, I was chatting on your website. My questions: ' + said.slice(-3).join(' | ') : 'Hi, I visited your website and have a question.';
    waBtn.href = 'https://wa.me/' + wa + '?text=' + encodeURIComponent(t);
  });
  function add(who, text) {
    var m = el('div', 'cb-m ' + who);
    // links become clickable, everything else stays plain text
    var parts = String(text).split(/(https?:\/\/[^\s]+)/g);
    parts.forEach(function (p) {
      if (/^https?:\/\//.test(p)) { var a = el('a', '', p); a.href = p; a.target = '_blank'; a.rel = 'noopener'; m.appendChild(a); }
      else m.appendChild(document.createTextNode(p));
    });
    log.appendChild(m); log.scrollTop = log.scrollHeight; return m;
  }
  var chipBox = null;
  function chips(list) {
    if (chipBox) { chipBox.remove(); chipBox = null; }
    if (!list || !list.length) return;
    chipBox = el('div', 'cb-chips');
    list.forEach(function (o) {
      var b = el('button', 'cb-chip', o.label); b.type = 'button';
      b.addEventListener('click', function () { ask(o.send, o.label); });
      chipBox.appendChild(b);
    });
    log.appendChild(chipBox); log.scrollTop = log.scrollHeight;
  }
  function open() {
    box.hidden = false; btn.classList.add('on');
    btn.classList.remove('dot');
    if (!started) {
      started = true;
      if (hasHist()) { loadHistory(); } else { welcome(); }
    }
    setTimeout(function () { inp.focus(); }, 50);
  }
  function close() { box.hidden = true; btn.classList.remove('on'); }
  btn.addEventListener('click', function () { box.hidden ? open() : close(); });
  x.addEventListener('click', close);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !box.hidden) close(); });
  if (cfg.autoOpen && !sessionStorage.getItem('chat_seen')) { setTimeout(function () { if (box.hidden) open(); try { sessionStorage.setItem('chat_seen', '1'); } catch (e) {} }, cfg.autoOpen * 1000); }

  function post(url, body) {
    return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().then(function (j) { j._status = r.status; return j; }); });
  }
  var tracked = false;
  function ask(text, label) {
    if (send.disabled) return;
    add('me', label || text); asked++; markHist(); said.push((label || text).slice(0, 120));
    if (chipBox) { chipBox.remove(); chipBox = null; }
    send.disabled = true;
    var wait = add('bot typing', '…');
    post('/chat', { session: sid, message: text, page: location.href })
      .then(function (j) {
        wait.remove();
        if (j.waiting) { add('sys', cfg.waiting || '✓ Message sent. I will reply right here shortly.'); return; }
        add('bot', j.reply ||'দুঃখিত, কিছু একটা সমস্যা হয়েছে। WhatsApp-এ লিখুন।'); chips(j.options);
        if (!tracked && window.evt) { tracked = true; evt('chat_start', { content_name: 'chatbot' }); }
      })
      .catch(function () { wait.remove(); add('bot', 'দুঃখিত, সংযোগ হয়নি। আবার চেষ্টা করুন বা WhatsApp-এ লিখুন।'); })
      .then(function () { send.disabled = false; inp.focus(); if (cfg.capture && asked >= 3 && lead.hidden && !lead.dataset.done) lead.hidden = false; });
  }
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var text = inp.value.trim(); if (!text) return;
    inp.value = ''; ask(text);
  });  lead.addEventListener('submit', function (e) {
    e.preventDefault();
    var c = lead.contact.value.trim(); if (!c) return;
    post('/chat/lead', { session: sid, name: lead.querySelector('[name=name]').value.trim(), contact: c, page: location.href, website_hp: lead.website_hp.value })
      .then(function (j) {
        if (j.ok) { lead.hidden = true; lead.dataset.done = '1'; add('bot', 'ধন্যবাদ! আমি খুব শিগগির আপনার সাথে যোগাযোগ করব।'); if (window.track && j.event) track(j.event, { content_name: 'Chatbot' }, j.event_id); }
        else add('bot', j.error || 'Please check the number / email and try again.');
      })
      .catch(function () { add('bot', 'Could not send. Please try again.'); });
  });
})();
