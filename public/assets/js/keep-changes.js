// Niets kwijtraken: wie een tekst aanpast en daarna iets anders doet (foto's toevoegen, een foto
// verwijderen, naar een andere pagina gaan), krijgt de tekst eerst vanzelf opgeslagen.
// Werkt op het hoofdformulier met data-autosave. Bij een nieuwe hond of een nieuw nest slaan we niet
// vanzelf op (dan zou er een hond of nest ontstaan dat u misschien niet wilde); dan waarschuwt de browser.
const form = document.querySelector('form[data-autosave]');
let dirty = false;
let saving = null;

if (form) {
  const mark = () => { dirty = true; form.classList.add('dirty'); };
  form.addEventListener('input', mark);
  form.addEventListener('change', mark);
  form.addEventListener('submit', () => { dirty = false; form.classList.remove('dirty'); });
  window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
}

const isNew = () => form && form.dataset.autosave === 'nieuw';

/** Sla het hoofdformulier op als er iets is veranderd. Geeft false als dat niet lukte (de fout wordt dan getoond). */
export async function saveChanges() {
  if (!form || !dirty || isNew()) return true;
  if (saving) return saving;
  saving = (async () => {
    try {
      const res = await fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
      // Gelukt: de server stuurt door naar een pagina (redirect). Een fout in het formulier geeft 422.
      if (res.ok && res.redirected) {
        dirty = false;
        try { sessionStorage.setItem('kept', '✔ Uw wijzigingen zijn eerst opgeslagen.'); } catch { /* */ }
        return true;
      }
    } catch { /* hieronder: gewoon versturen, dan ziet u wat er mis is */ }
    dirty = false;
    form.submit();
    return false;
  })();
  try { return await saving; } finally { saving = null; }
}

if (form) {
  // Andere formulieren op de pagina (profielfoto, foto verwijderen, nest verbergen…): eerst opslaan.
  document.addEventListener('submit', async (e) => {
    const other = e.target;
    if (other === form || other.hasAttribute('data-upload') || !dirty || isNew()) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    if (await saveChanges()) HTMLFormElement.prototype.submit.call(other);
  }, true);

  // Links naar een andere pagina: eerst opslaan.
  document.addEventListener('click', async (e) => {
    const a = e.target.closest('a[href]');
    if (!a || !dirty || isNew() || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;
    const url = new URL(a.href, location.href);
    if (url.origin !== location.origin || (url.pathname === location.pathname && url.hash)) return;
    e.preventDefault();
    const win = a.target === '_blank' ? window.open('', '_blank') : null;
    if (await saveChanges()) {
      if (win) win.location = url.href; else location.href = url.href;
    } else if (win) {
      win.close();
    }
  });
}

// Melding na het vanzelf opslaan, op de volgende pagina.
try {
  const msg = sessionStorage.getItem('kept');
  if (msg) {
    sessionStorage.removeItem('kept');
    const main = document.querySelector('main') || document.body;
    if (!main.querySelector('.flash')) {
      const div = document.createElement('div');
      div.className = 'flash';
      div.setAttribute('role', 'status');
      div.textContent = msg;
      main.prepend(div);
    }
  }
} catch { /* */ }
