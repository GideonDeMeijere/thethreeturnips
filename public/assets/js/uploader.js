// "Foto's toevoegen": uploads photos one by one with a progress bar.
import { resizeImage, toBase64 } from './foto-verkleinen.js';
import { photoDate } from './exif.js';

const form = document.getElementById('uploader');
if (form) init(form);

// Zelfde rekenwijze als de website: geboortedag is dag 1, dag 1 t/m 7 is week 1.
function dayLabel(born, date) {
  if (!date) return '';
  if (!born) return 'Voor de geboorte';
  const diff = Math.round((Date.parse(date + 'T00:00:00Z') - Date.parse(born + 'T00:00:00Z')) / 86400000);
  return diff < 0 ? 'Voor de geboorte' : 'Dag ' + (diff + 1) + ', week ' + (Math.floor(diff / 7) + 1);
}

const MONTHS = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
const dutch = (d) => +d.slice(8) + ' ' + MONTHS[+d.slice(5, 7) - 1] + ' ' + d.slice(0, 4);

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

function init(form) {
  const litter = form.querySelector('#litter');
  const date = form.querySelector('#date');
  const label = form.querySelector('#day-label');
  const input = form.querySelector('#photo');
  const zone = form.querySelector('#dropzone');
  const box = form.querySelector('#progress-box');
  const bar = form.querySelector('#progress-bar');
  const status = form.querySelector('#status-line');
  const fails = form.querySelector('#fail-list');
  const thumbs = form.querySelector('#thumbs');
  const done = form.querySelector('#done-actions');
  const view = form.querySelector('#view-link');
  const more = form.querySelector('#more-btn');
  const csrf = form.querySelector('input[name=csrf]').value;
  let busy = false;

  const modes = [...form.querySelectorAll('input[name=date_mode]')];
  const dateTitle = form.querySelector('#date-title');
  const fromPhoto = () => form.querySelector('input[name=date_mode]:checked')?.value !== 'zelf';
  const born = () => litter.selectedOptions[0]?.dataset.born || '';
  const updateLabel = () => {
    const l = dayLabel(born(), date.value);
    dateTitle.textContent = fromPhoto() ? 'Datum als de foto geen datum heeft' : 'Dag van de foto\'s';
    label.textContent = !l ? '' : (fromPhoto() ? 'Foto\'s zonder datum komen bij: ' : 'Deze foto\'s komen bij: ') + l;
  };
  modes.forEach((m) => m.addEventListener('change', updateLabel));
  litter.addEventListener('change', updateLabel);
  date.addEventListener('input', updateLabel);
  date.addEventListener('change', updateLabel);
  updateLabel();

  form.addEventListener('submit', (e) => e.preventDefault());
  input.addEventListener('change', () => { if (input.files.length) start([...input.files]); });
  ['dragenter', 'dragover'].forEach((t) => zone.addEventListener(t, (e) => { e.preventDefault(); zone.classList.add('over'); }));
  ['dragleave', 'drop'].forEach((t) => zone.addEventListener(t, (e) => { e.preventDefault(); zone.classList.remove('over'); }));
  zone.addEventListener('drop', (e) => {
    const files = [...(e.dataTransfer?.files || [])].filter((f) => f.type.startsWith('image/') || /\.(heic|heif)$/i.test(f.name));
    if (files.length) start(files);
  });
  more.addEventListener('click', () => { box.hidden = true; zone.scrollIntoView({ behavior: 'smooth' }); });
  window.addEventListener('beforeunload', (e) => { if (busy) { e.preventDefault(); e.returnValue = ''; } });

  async function send(blob, name, day) {
    const fd = new FormData();
    fd.append('csrf', csrf);
    fd.append('litter', litter.value);
    fd.append('date', day);
    fd.append('photo_data', await toBase64(blob));
    fd.append('photo_name', name.replace(/\.[^.]+$/, '') + '.jpg');
    let res;
    try {
      res = await fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin', headers: { Accept: 'application/json' } });
    } catch (e) {
      return { retry: true, error: 'Geen verbinding met de website.' };
    }
    let data = {};
    try { data = await res.json(); } catch (e) { /* not JSON */ }
    if (res.status === 401) return { loggedOut: true };
    if (res.ok && data.ok) return { ok: true, thumb: data.thumb };
    if (res.status >= 500 || res.status === 0) return { retry: true, error: 'De website reageerde niet goed.' };
    return { error: data.error || 'Het uploaden is mislukt.' };
  }

  async function start(files) {
    if (busy) return;
    if (!date.value) { alert('Kies eerst de dag van de foto\'s.'); return; }
    busy = true;
    const useExif = fromPhoto();
    const today = date.max;
    const used = new Set();
    [litter, date, input, ...modes].forEach((el) => (el.disabled = true));
    box.hidden = false;
    done.hidden = true;
    fails.innerHTML = '';
    thumbs.innerHTML = '';
    bar.style.width = '0';
    let ok = 0;
    let stopped = false;
    for (let i = 0; i < files.length; i++) {
      const f = files[i];
      status.textContent = 'Bezig: ' + (i + 1) + ' van ' + files.length + ' foto\'s…';
      let result;
      // Datum uit de foto (vóór het verkleinen, dat haalt de gegevens eruit); anders de gekozen datum.
      let day = useExif ? await photoDate(f) : null;
      const own = day !== null && (!today || day <= today);
      if (!own) day = date.value;
      try {
        const blob = await resizeImage(f);
        for (let attempt = 0; attempt < 3; attempt++) {
          result = await send(blob, f.name, day);
          if (!result.retry) break;
          await sleep(attempt === 0 ? 1000 : 3000);
        }
      } catch (e) {
        result = { error: e.message };
      }
      if (result.loggedOut) {
        stopped = true;
        status.textContent = 'U bent uitgelogd. Log opnieuw in; de foto\'s tot nu toe zijn bewaard.';
        const a = document.createElement('a');
        a.href = '/beheer/inloggen';
        a.className = 'btn big';
        a.textContent = 'Opnieuw inloggen';
        fails.before(a);
        break;
      }
      if (result.ok) {
        ok++;
        const img = document.createElement('img');
        img.src = result.thumb;
        img.alt = '';
        const div = document.createElement('div');
        div.className = 'thumb';
        div.appendChild(img);
        const when = document.createElement('p');
        when.className = 'when';
        when.textContent = dayLabel(born(), day) + ' (' + dutch(day) + (useExif && !own ? ', geen datum in foto' : '') + ')';
        div.appendChild(when);
        used.add(day);
        // Direct bijsnijden; /media/<soort>/<naam>/<id>-s.jpg wordt /beheer/bijsnijden/<soort>/<naam>/<id>.
        const m = /^\/media\/([a-z]+)\/([a-z0-9-]+)\/([0-9a-f]{16})-s\.jpg$/.exec(result.thumb || '');
        if (m) {
          const crop = document.createElement('a');
          crop.className = 'btn small light';
          crop.href = `/beheer/bijsnijden/${m[1]}/${m[2]}/${m[3]}`;
          crop.textContent = 'Bijsnijden';
          div.appendChild(crop);
        }
        thumbs.appendChild(div);
      } else {
        const li = document.createElement('li');
        li.textContent = f.name + ': ' + (result.error || 'mislukt');
        fails.appendChild(li);
      }
      bar.style.width = Math.round(((i + 1) / files.length) * 100) + '%';
    }
    busy = false;
    [litter, date, input, ...modes].forEach((el) => (el.disabled = false));
    input.value = '';
    if (!stopped) {
      const days = [...used].sort();
      const where = days.length === 1 ? ' bij ' + dayLabel(born(), days[0]).toLowerCase() : days.length > 1 ? ' verdeeld over ' + days.length + ' dagen' : '';
      status.textContent = '✔ ' + ok + ' ' + (ok === 1 ? 'foto' : 'foto\'s') + ' toegevoegd' + where
        + (fails.children.length ? ' · ' + fails.children.length + ' niet gelukt (zie hieronder)' : '');
      view.href = '/nesten/' + litter.value + (days.length ? '#dag-' + days[days.length - 1] : '');
      done.hidden = false;
    }
  }
}
