// Actuele nesten naast elkaar: vegen, pijlen, of de naam van het nest aanklikken.
for (const slider of document.querySelectorAll('[data-slider]')) {
  const track = slider.querySelector('.nest-track');
  const slides = [...track.children];
  const tabs = [...slider.querySelectorAll('[data-go]')];
  const prev = slider.querySelector('[data-prev]');
  const next = slider.querySelector('[data-next]');
  const count = slider.querySelector('.slider-count');
  let index = 0;

  const go = (i) => {
    i = Math.max(0, Math.min(slides.length - 1, i));
    track.scrollTo({ left: slides[i].offsetLeft - track.offsetLeft, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    show(i);
  };
  const show = (i) => {
    index = i;
    tabs.forEach((t, n) => (n === i ? t.setAttribute('aria-current', 'true') : t.removeAttribute('aria-current')));
    if (count) count.textContent = 'Nest ' + (i + 1) + ' van ' + slides.length;
    prev.disabled = i === 0;
    next.disabled = i === slides.length - 1;
  };

  tabs.forEach((t) => t.addEventListener('click', () => go(+t.dataset.go)));
  prev.addEventListener('click', () => go(index - 1));
  next.addEventListener('click', () => go(index + 1));
  track.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowRight') { e.preventDefault(); go(index + 1); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); go(index - 1); }
  });
  // Na vegen: de knoppen bijwerken naar het nest dat in beeld staat.
  let t;
  track.addEventListener('scroll', () => {
    clearTimeout(t);
    t = setTimeout(() => {
      // Het nest waarvan de linkerkant het dichtst bij de scrollpositie ligt (er zit ruimte tussen de nesten).
      const x = track.scrollLeft + track.offsetLeft;
      let best = 0;
      slides.forEach((s, n) => { if (Math.abs(s.offsetLeft - x) < Math.abs(slides[best].offsetLeft - x)) best = n; });
      show(best);
    }, 80);
  }, { passive: true });
  show(0);
}
