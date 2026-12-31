// Loaded in <head> so the saved theme applies before the page is drawn.
(function () {
  var root = document.documentElement, saved = null;
  try { saved = localStorage.getItem('theme'); } catch (e) {}
  root.dataset.theme = saved || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  document.addEventListener('DOMContentLoaded', function () {
    var b = document.getElementById('theme');
    function label() { b.textContent = root.dataset.theme === 'dark' ? 'Light theme' : 'Dark theme'; }
    label();
    b.addEventListener('click', function () {
      root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem('theme', root.dataset.theme); } catch (e) {}
      label();
    });
  });
})();

// News slider controls.
document.addEventListener('DOMContentLoaded', function () {
  var box = document.querySelector('.slider');
  if (!box) return;
  var track = box.querySelector('ul'), pause = box.querySelector('[data-pause]');
  var still = matchMedia('(prefers-reduced-motion: reduce)').matches, paused = still;
  function step(d) {
    var n = track.children.length, w = track.clientWidth;
    if (!n || !w) return;
    track.scrollTo({ left: ((Math.round(track.scrollLeft / w) + d + n) % n) * w, behavior: still ? 'auto' : 'smooth' });
  }
  box.querySelectorAll('[data-slide]').forEach(function (b) { b.onclick = function () { step(+b.dataset.slide); }; });
  function label() { pause.textContent = paused ? 'Play' : 'Pause'; }
  pause.onclick = function () { paused = !paused; label(); }; label();
  setInterval(function () { if (!paused && !box.matches(':hover')) step(1); }, 5000);
});
