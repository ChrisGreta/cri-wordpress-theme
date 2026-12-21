(function () {
  'use strict';
  var items = document.querySelectorAll('[data-cri-parallax]');
  if (!items.length || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
    return;
  }
  var ticking = false;
  function update() {
    var vh = window.innerHeight || document.documentElement.clientHeight;
    items.forEach(function (el) {
      var rect = el.getBoundingClientRect();
      if (rect.bottom < -120 || rect.top > vh + 120) return;
      var speed = parseFloat(el.getAttribute('data-cri-parallax')) || 0.14;
      var offset = (vh / 2 - (rect.top + rect.height / 2)) * speed;
      offset = Math.max(-32, Math.min(32, offset));
      el.style.setProperty('--cri-parallax-y', offset.toFixed(2) + 'px');
    });
    ticking = false;
  }
  function requestUpdate() {
    if (!ticking) {
      ticking = true;
      window.requestAnimationFrame(update);
    }
  }
  update();
  window.addEventListener('scroll', requestUpdate, { passive: true });
  window.addEventListener('resize', requestUpdate);
})();
