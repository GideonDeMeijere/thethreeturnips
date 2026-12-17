// "Foto's toevoegen": uploads photos one by one with a progress bar.
import { resizeImage } from './resize.js';

const form = document.getElementById('uploader');
if (form) init(form);

function dayLabel(born, date) {
  if (!date) return '';
  if (!born) return 'Voor de geboorte';
  const diff = Math.round((Date.parse(date + 'T00:00:00Z') - Date.parse(born + 'T00:00:00Z')) / 86400000);
  return diff < 0 ? 'Voor de geboorte' : 'Dag ' + (diff + 1);
}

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

  const born = () => litter.selectedOptions[0]?.dataset.born || '';
  const updateLabel = () => {
    const l = dayLabel(born(), date.value);
    label.textContent = l ? 'Deze foto\'s komen bij: ' + l : '';
  };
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

  async function send(blob, name) {
    const fd = new FormData();
    fd.append('csrf', csrf);
    fd.append('litter', litter.value);
    fd.append('date', date.value);
    fd.append('photo', blob, name.replace(/\.[^.]+$/, '') + '.jpg');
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
    const dayText = dayLabel(born(), date.value);
    [litter, date, input].forEach((el) => (el.disabled = true));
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
      try {
        const blob = await resizeImage(f);
        for (let attempt = 0; attempt < 3; attempt++) {
          result = await send(blob, f.name);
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
    [litter, date, input].forEach((el) => (el.disabled = false));
    input.value = '';
    if (!stopped) {
      const where = dayText.startsWith('Dag') ? ' aan ' + dayText : ' (' + dayText.toLowerCase() + ')';
      status.textContent = '✔ ' + ok + ' ' + (ok === 1 ? 'foto' : 'foto\'s') + ' toegevoegd' + where
        + (fails.children.length ? ' · ' + fails.children.length + ' niet gelukt (zie hieronder)' : '');
      view.href = '/nesten/' + litter.value + '#dag-' + date.value;
      done.hidden = false;
    }
  }
}
