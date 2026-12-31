/* Ongoti Tech — compliance pages: floating back-to-top (instant jump) */
(function () {
  var btn = document.getElementById('toTop');
  if (!btn) return;
  var toggle = function () { btn.classList.toggle('show', window.scrollY > 400); };
  toggle();
  window.addEventListener('scroll', toggle, { passive: true });
  btn.addEventListener('click', function () {
    var el = document.documentElement, prev = el.style.scrollBehavior;
    el.style.scrollBehavior = 'auto';   // override CSS smooth-scroll so it jumps
    window.scrollTo(0, 0);
    el.style.scrollBehavior = prev;
  });
})();
