// Forms with data-upload="<url>": shrink each chosen photo in the browser, send them one by one, then reload.
import { resizeImage, toBase64 } from './foto-verkleinen.js';
import { saveChanges } from './keep-changes.js';

for (const form of document.querySelectorAll('form[data-upload]')) {
  const input = form.querySelector('input[type=file]');
  const status = form.querySelector('.upload-status');
  const button = form.querySelector('button[type=submit]');
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const files = [...(input.files || [])];
    if (!files.length) { status.textContent = 'Kies eerst een foto.'; return; }
    // Eerst een aangepaste tekst op deze pagina opslaan, anders is die na het herladen weg.
    status.textContent = 'Even uw wijzigingen opslaan…';
    if (!(await saveChanges())) return;
    button.disabled = true;
    input.disabled = true;
    const csrf = form.querySelector('input[name=csrf]').value;
    const failed = [];
    let ok = 0;
    for (let i = 0; i < files.length; i++) {
      status.textContent = 'Bezig: ' + (i + 1) + ' van ' + files.length + '…';
      try {
        const blob = await resizeImage(files[i]);
        const fd = new FormData();
        fd.append('csrf', csrf);
        fd.append('ajax', '1');
        fd.append('photo_data', await toBase64(blob));
        fd.append('photo_name', files[i].name.replace(/\.[^.]+$/, '') + '.jpg');
        const res = await fetch(form.dataset.upload, { method: 'POST', body: fd, credentials: 'same-origin' });
        if (res.status === 401) { status.textContent = 'U bent uitgelogd. Log opnieuw in.'; location.href = '/beheer/inloggen'; return; }
        const data = await res.json().catch(() => ({}));
        if (res.ok && data.ok) ok++; else failed.push(files[i].name + ': ' + (data.error || 'mislukt'));
      } catch (err) {
        failed.push(files[i].name + ': ' + err.message);
      }
    }
    if (failed.length) {
      status.textContent = '✔ ' + ok + ' gelukt. Niet gelukt: ' + failed.join(' · ');
      button.disabled = false;
      input.disabled = false;
    } else {
      location.reload();
    }
  });
}
