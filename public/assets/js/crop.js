// Bijsnijden: een kader over de foto slepen en aan de hoeken groter of kleiner maken.
// Het kader wordt bewaard als deel van de foto (0..1) in de verborgen velden x, y, w, h.
const img = document.getElementById('crop-img');
const box = document.getElementById('crop-box');
const form = document.getElementById('crop-form');
const field = (k) => document.getElementById('crop-' + k);
const MIN = 0.05;

let c = { x: 0, y: 0, w: 1, h: 1 }; // deel van de foto
let ratio = null; // breedte/hoogte in pixels, of null voor vrij

const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));
const aspect = () => img.naturalWidth / img.naturalHeight; // pixels per 'deel' breed t.o.v. hoog

function readRatio() {
  const v = form.querySelector('input[name=ratio]:checked')?.value || 'vrij';
  if (v === 'vrij') return null;
  const [a, b] = v.split(':').map(Number);
  return a / b;
}

// Hoogte (als deel) die bij een breedte (als deel) hoort, voor de gekozen vorm.
const hFor = (w) => (w * aspect()) / ratio;
const wFor = (h) => (h * ratio) / aspect();

// Grootste kader in de gekozen vorm, in het midden.
function fitCentered() {
  if (ratio === null) { c = { x: 0.05, y: 0.05, w: 0.9, h: 0.9 }; return; }
  let w = 1, h = hFor(1);
  if (h > 1) { h = 1; w = wFor(1); }
  c = { x: (1 - w) / 2, y: (1 - h) / 2, w, h };
}

function draw() {
  box.style.left = c.x * 100 + '%';
  box.style.top = c.y * 100 + '%';
  box.style.width = c.w * 100 + '%';
  box.style.height = c.h * 100 + '%';
  field('x').value = c.x.toFixed(5);
  field('y').value = c.y.toFixed(5);
  field('w').value = c.w.toFixed(5);
  field('h').value = c.h.toFixed(5);
}

function move(dx, dy) {
  c.x = clamp(c.x + dx, 0, 1 - c.w);
  c.y = clamp(c.y + dy, 0, 1 - c.h);
}

// Hoek 'corner' slepen; de tegenoverliggende hoek blijft staan.
function resize(corner, px, py) {
  const right = c.x + c.w, bottom = c.y + c.h;
  const ax = corner.includes('w') ? right : c.x; // vaste hoek
  const ay = corner.includes('n') ? bottom : c.y;
  let w = Math.abs(px - ax), h = Math.abs(py - ay);
  const maxW = corner.includes('w') ? ax : 1 - ax;
  const maxH = corner.includes('n') ? ay : 1 - ay;
  w = clamp(w, MIN, maxW);
  h = clamp(h, MIN, maxH);
  if (ratio !== null) {
    // Houd de vorm: neem de kleinste van beide, zodat het kader binnen de foto blijft.
    if (hFor(w) <= maxH) h = hFor(w); else { h = maxH; w = wFor(h); }
    if (w < MIN || h < MIN) return;
  }
  c = { w, h, x: corner.includes('w') ? ax - w : ax, y: corner.includes('n') ? ay - h : ay };
}

function point(ev) {
  const r = img.getBoundingClientRect();
  return { x: clamp((ev.clientX - r.left) / r.width, 0, 1), y: clamp((ev.clientY - r.top) / r.height, 0, 1) };
}

let drag = null;
box.addEventListener('pointerdown', (ev) => {
  ev.preventDefault();
  box.setPointerCapture(ev.pointerId);
  drag = { corner: ev.target.dataset.h || null, start: point(ev), from: { ...c } };
});
box.addEventListener('pointermove', (ev) => {
  if (!drag) return;
  const p = point(ev);
  if (drag.corner) resize(drag.corner, p.x, p.y);
  else { c = { ...drag.from }; move(p.x - drag.start.x, p.y - drag.start.y); }
  draw();
});
const stop = () => { drag = null; };
box.addEventListener('pointerup', stop);
box.addEventListener('pointercancel', stop);

box.addEventListener('keydown', (ev) => {
  const step = 0.01;
  const d = { ArrowLeft: [-step, 0], ArrowRight: [step, 0], ArrowUp: [0, -step], ArrowDown: [0, step] }[ev.key];
  if (!d) return;
  ev.preventDefault();
  if (ev.shiftKey) {
    const grow = d[0] + d[1] > 0;
    resize('se', c.x + c.w + (grow ? step : -step), c.y + c.h + (grow ? step : -step));
  } else {
    move(d[0], d[1]);
  }
  draw();
});

for (const r of form.querySelectorAll('input[name=ratio]')) {
  r.addEventListener('change', () => { ratio = readRatio(); fitCentered(); draw(); });
}

function start() { ratio = readRatio(); fitCentered(); draw(); }
if (img.complete && img.naturalWidth) start(); else img.addEventListener('load', start);
