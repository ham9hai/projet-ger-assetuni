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

// Sliding nav highlight and news slider.
document.addEventListener('DOMContentLoaded', function () {
  var nav = document.querySelector('nav'), current = nav && nav.querySelector('[aria-current]');
  if (nav && nav.firstElementChild) {
    var pill = document.createElement('span'), active;
    pill.className = 'pill'; nav.appendChild(pill);
    var move = function (a) {
      if (active) active.classList.remove('on');
      active = a; pill.style.opacity = a ? 1 : 0;
      if (!a) return;
      a.classList.add('on');
      pill.style.width = a.offsetWidth + 'px'; pill.style.height = a.offsetHeight + 'px';
      pill.style.transform = 'translate(' + a.offsetLeft + 'px,' + a.offsetTop + 'px)';
    };
    move(current);
    nav.querySelectorAll('a').forEach(function (a) { a.onmouseenter = a.onfocus = function () { move(a); }; });
    nav.onmouseleave = function () { move(current); };
    window.addEventListener('resize', function () { move(current); });
  }
  var box = document.querySelector('.slider');
  if (!box) return;
  var track = box.querySelector('ul'), pause = box.querySelector('[data-pause]');
  var still = matchMedia('(prefers-reduced-motion: reduce)').matches, paused = still;
  function step(d) {
    var n = track.children.length, w = track.clientWidth;
    track.scrollTo({ left: ((Math.round(track.scrollLeft / w) + d + n) % n) * w, behavior: still ? 'auto' : 'smooth' });
  }
  box.querySelectorAll('[data-slide]').forEach(function (b) { b.onclick = function () { step(+b.dataset.slide); }; });
  function label() { pause.textContent = paused ? 'Play' : 'Pause'; }
  pause.onclick = function () { paused = !paused; label(); }; label();
  setInterval(function () { if (!paused && !box.matches(':hover')) step(1); }, 5000);
});
