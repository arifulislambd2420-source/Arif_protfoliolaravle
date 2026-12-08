(function () {
  // Back-to-top button with a scroll-progress ring (fills going down, empties going up)
  var C = 2 * Math.PI * 21;
  var up = document.createElement('button');
  up.type = 'button'; up.className = 'bt-top'; up.setAttribute('aria-label', 'Back to top');
  up.innerHTML = '<svg viewBox="0 0 48 48" width="48" height="48" aria-hidden="true"><circle class="bt-bg" cx="24" cy="24" r="21"/><circle class="bt-ring" cx="24" cy="24" r="21" stroke-dasharray="' + C.toFixed(2) + '" stroke-dashoffset="' + C.toFixed(2) + '"/></svg><span class="bt-arrow"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg></span>';
  document.body.appendChild(up);
  var ring = up.querySelector('.bt-ring'), ticking = false;
  function update() {
    ticking = false;
    var h = document.documentElement.scrollHeight - window.innerHeight;
    var y = window.pageYOffset || document.documentElement.scrollTop || 0;
    var p = h > 0 ? Math.min(1, Math.max(0, y / h)) : 0;
    ring.setAttribute('stroke-dashoffset', (C * (1 - p)).toFixed(2));
    up.classList.toggle('on', y > 200);
  }
  window.addEventListener('scroll', update, { passive: true });
  window.addEventListener('resize', update);
  up.addEventListener('click', function () {
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
  });
  update();
})();