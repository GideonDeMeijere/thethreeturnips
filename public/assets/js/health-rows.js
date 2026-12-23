// "+ Regel toevoegen" bij Gezondheid: zet een lege regel onder de andere en zet de cursor erin.
document.querySelectorAll('[data-health-rows]').forEach((box) => {
  const tpl = box.querySelector('template');
  const btn = box.querySelector('.add-row');
  if (!tpl || !btn) return;
  btn.hidden = false;
  btn.addEventListener('click', () => {
    const row = tpl.content.firstElementChild.cloneNode(true);
    box.insertBefore(row, tpl);
    row.querySelector('input').focus();
    box.closest('form')?.dispatchEvent(new Event('input', { bubbles: true }));
  });
});
