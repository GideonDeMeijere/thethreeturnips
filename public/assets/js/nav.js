// Hoofdmenu: één rode streep onder het actieve item. Bij aanwijzen glijdt hij naar dat item (CSS doet de beweging),
// bij weggaan terug. Tussen pagina's schuift hij mee via View Transitions (view-transition-name in site.css).
(function () {
  'use strict';
  var nav = document.querySelector('.site-header nav');
  if (!nav) return;
  var links = Array.prototype.slice.call(nav.querySelectorAll(':scope > a, :scope > .has-sub > a'));
  var active = nav.querySelector('a.on');
  var line = document.createElement('span');
  line.className = 'nav-streep';
  line.setAttribute('aria-hidden', 'true');
  nav.appendChild(line);
  nav.classList.add('met-streep');

  function moveTo(a) {
    if (!a) { line.style.opacity = '0'; return; }
    var n = nav.getBoundingClientRect(), r = a.getBoundingClientRect();
    line.style.opacity = '1';
    line.style.width = r.width + 'px';
    line.style.transform = 'translate(' + (r.left - n.left) + 'px,' + (r.bottom - n.top - 3) + 'px)';
  }
  links.forEach(function (a) {
    a.addEventListener('mouseenter', function () { moveTo(a); });
    a.addEventListener('focus', function () { moveTo(a); });
  });
  nav.addEventListener('mouseleave', function () { moveTo(active); });
  nav.addEventListener('focusout', function (e) { if (!nav.contains(e.relatedTarget)) moveTo(active); });
  window.addEventListener('resize', function () { moveTo(active); });
  // Eerste stand zonder glijden; daarna opnieuw meten zodra de lettertypes er zijn.
  line.style.transition = 'none';
  moveTo(active);
  requestAnimationFrame(function () { line.style.transition = ''; });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { moveTo(active); });
})();
