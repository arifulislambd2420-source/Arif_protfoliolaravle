/* Cookie pop-up, account menu and the social launcher */
(function () {
  // ---- cookie pop-up: remember the choice for a year; changing the version in Admin asks everyone again
  var ov = document.getElementById('ccOv'), ok = document.getElementById('ccOk');
  var site = document.getElementById('site');
  function setInert(on) { if (!site || !ov || ov.className.indexOf('blk') < 0) return; if (on) site.setAttribute('inert', ''); else site.removeAttribute('inert'); }
  if (ov && !ov.hidden) { setInert(true); if (ok) setTimeout(function () { try { ok.focus({ preventScroll: true }); } catch (e) {} }, 50); }
  if (ov && ok) ok.addEventListener('click', function () {
    if (ov.getAttribute('data-preview') !== '1') {
      document.cookie = 'cc_v' + ov.getAttribute('data-v') + '=1; max-age=31536000; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    }
    ov.hidden = true; setInert(false);
    document.documentElement.classList.remove('cc-lock', 'cc-blk');
  });

  // ---- account dropdown in the header
  var aw = document.querySelector('.acct-wrap'), ab = document.getElementById('acctBtn');
  if (aw && ab) {
    ab.addEventListener('click', function (e) { e.stopPropagation(); var o = aw.classList.toggle('open'); ab.setAttribute('aria-expanded', o ? 'true' : 'false'); });
    document.addEventListener('click', function (e) { if (!aw.contains(e.target)) { aw.classList.remove('open'); ab.setAttribute('aria-expanded', 'false'); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') aw.classList.remove('open'); });
  }

  // ---- social launcher: hover (mouse) or tap opens the fan of icons
  var sl = document.getElementById('sl'), sb = document.getElementById('slBtn');
  if (sl && sb) {
    var closeT;
    function open(v) { sl.classList.toggle('open', v); sb.setAttribute('aria-expanded', v ? 'true' : 'false'); }
    sb.addEventListener('click', function (e) { e.stopPropagation(); open(!sl.classList.contains('open')); });
    if (window.matchMedia && matchMedia('(hover:hover)').matches) {
      sl.addEventListener('mouseenter', function () { clearTimeout(closeT); open(true); });
      sl.addEventListener('mouseleave', function () { closeT = setTimeout(function () { open(false); }, 350); });
    }
    document.addEventListener('click', function (e) { if (!sl.contains(e.target)) open(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') open(false); });
  }
})();
/* contact banner: the headline changes with the colour (Admin > Menu & pages) */
(function () {
  var h = document.querySelector('[data-rot]');
  if (!h || document.body.classList.contains('editing')) return;
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var list; try { list = JSON.parse(h.getAttribute('data-rot')); } catch (e) { return; }
  if (!list || !list.length) return;
  list.unshift(h.textContent);
  var sec = Math.max(3, parseInt(h.getAttribute('data-rot-sec'), 10) || 5), i = 0;
  h.style.transition = 'opacity .5s ease, transform .5s ease';
  setInterval(function () {
    if (document.hidden || document.body.classList.contains('editing')) return;
    h.style.opacity = '0'; h.style.transform = 'translateY(8px)';
    setTimeout(function () {
      i = (i + 1) % list.length; h.textContent = list[i];
      h.style.opacity = '1'; h.style.transform = 'none';
    }, 500);
  }, sec * 1000);
})();
