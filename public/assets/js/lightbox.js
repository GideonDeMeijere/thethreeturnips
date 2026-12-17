// Simple, dependency-free lightbox for links with data-lightbox="group".
(function () {
  'use strict';
  var box, img, count, items = [], index = 0, lastFocus = null, touchX = null;

  function build() {
    box = document.createElement('div');
    box.className = 'lb';
    box.hidden = true;
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.setAttribute('aria-label', 'Foto vergroot');
    box.innerHTML = '<img alt=""><button type="button" class="lb-prev" aria-label="Vorige foto">‹</button>' +
      '<button type="button" class="lb-next" aria-label="Volgende foto">›</button>' +
      '<button type="button" class="lb-close" aria-label="Sluiten">×</button><div class="lb-count"></div>';
    document.body.appendChild(box);
    img = box.querySelector('img');
    img.addEventListener('load', function () { img.classList.add('in'); });
    count = box.querySelector('.lb-count');
    box.querySelector('.lb-prev').addEventListener('click', function () { show(index - 1); });
    box.querySelector('.lb-next').addEventListener('click', function () { show(index + 1); });
    box.querySelector('.lb-close').addEventListener('click', close);
    box.addEventListener('click', function (e) { if (e.target === box) close(); });
    box.addEventListener('touchstart', function (e) { touchX = e.touches[0].clientX; }, { passive: true });
    box.addEventListener('touchend', function (e) {
      if (touchX === null) return;
      var dx = e.changedTouches[0].clientX - touchX;
      touchX = null;
      if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1));
    });
    document.addEventListener('keydown', function (e) {
      if (box.hidden) return;
      if (e.key === 'Escape') close();
      else if (e.key === 'ArrowRight') show(index + 1);
      else if (e.key === 'ArrowLeft') show(index - 1);
      else if (e.key === 'Tab') {
        var f = box.querySelectorAll('button'), first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
  }

  function show(i) {
    index = (i + items.length) % items.length;
    var a = items[index];
    // Overvloeien: verberg de oude foto, toon de nieuwe zodra hij geladen is (zie .lb img.in in site.css).
    img.classList.remove('in');
    img.src = a.href;
    if (img.complete) { requestAnimationFrame(function () { img.classList.add('in'); }); }
    var thumb = a.querySelector('img');
    img.alt = thumb ? thumb.alt : '';
    count.textContent = (index + 1) + ' van ' + items.length;
    var next = items[(index + 1) % items.length];
    if (next) { var pre = new Image(); pre.src = next.href; }
  }

  function open(a) {
    if (!box) build();
    items = Array.prototype.slice.call(document.querySelectorAll('a[data-lightbox="' + a.getAttribute('data-lightbox') + '"]'));
    lastFocus = document.activeElement;
    box.hidden = false;
    document.body.style.overflow = 'hidden';
    show(items.indexOf(a));
    box.querySelector('.lb-close').focus();
  }

  function close() {
    box.hidden = true;
    img.removeAttribute('src');
    document.body.style.overflow = '';
    if (lastFocus) lastFocus.focus();
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-lightbox]') : null;
    if (!a || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    open(a);
  });
})();
