(function () {
  // reveal + counters (from the design)
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      if (!e.isIntersecting) return; var el = e.target; io.unobserve(el);
      el.style.opacity = 1; el.style.transform = 'none'; if (el.dataset.count) count(el);
    });
  }, {threshold: .12});
  document.querySelectorAll('[data-r],[data-count]').forEach(function (el) {
    if (el.hasAttribute('data-r')) {
      var i = Math.min([].indexOf.call(el.parentNode.children, el), 6), d = i * .07;
      el.style.opacity = 0; el.style.transform = 'translateY(28px)';
      el.style.transition = 'opacity .6s ' + d + 's ease, transform .7s ' + d + 's cubic-bezier(.22,1,.36,1)';
    }
    io.observe(el);
  });
  function count(el) {
    var to = parseFloat(el.dataset.count), s = el.dataset.suffix || '', t0 = performance.now();
    if (isNaN(to)) return;
    (function f(t) { var p = Math.min((t - t0) / 1500, 1), v = Math.round(to * (1 - Math.pow(1 - p, 3)));
      el.textContent = (s ? String(v).padStart(2, '0') : v.toLocaleString()) + s; if (p < 1) requestAnimationFrame(f); })(t0);
  }
  // mobile menu
  var burger = document.getElementById('burger'), header = burger && burger.closest('header');
  if (burger) burger.addEventListener('click', function () { header.classList.toggle('menu-open'); });
  document.querySelectorAll('#navlinks a').forEach(function (a) { a.addEventListener('click', function () { header && header.classList.remove('menu-open'); }); });
  // FAQ accordion
  document.querySelectorAll('.faq-q').forEach(function (q) {
    q.addEventListener('click', function () { if (document.body.classList.contains('editing')) return; q.parentNode.classList.toggle('faq-closed'); });
  });
  // lite YouTube: load the iframe only on click (fast pages)
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-yt]'); if (!b || document.body.classList.contains('editing')) return;
    track('ViewContent', {content_name: b.dataset.title || b.dataset.yt});
    b.outerHTML = '<div class="ytframe"><iframe src="https://www.youtube-nocookie.com/embed/' + b.dataset.yt + '?autoplay=1" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe></div>';
  });
  // video category filter
  document.querySelectorAll('[data-cat]').forEach(function (c) {
    c.addEventListener('click', function () {
      document.querySelectorAll('[data-cat]').forEach(function (x) { x.classList.toggle('on', x === c); });
      document.querySelectorAll('[data-cat-item]').forEach(function (it) { it.style.display = !c.dataset.cat || it.dataset.catItem === c.dataset.cat ? '' : 'none'; });
    });
  });
  // click tracking: data-track="EventName", plus WhatsApp / phone / email links → Contact
  document.addEventListener('click', function (e) {
    if (document.body.classList.contains('editing')) return;
    var a = e.target.closest('[data-track], a[href^="https://wa.me"], a[href^="tel:"], a[href^="mailto:"]'); if (!a) return;
    var ev = a.dataset.track || 'Contact', p = {content_name: a.dataset.trackName || a.textContent.trim().slice(0, 80)};
    trackServer(ev, p, track(ev, p));
  });
})();
