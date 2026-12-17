// Moeder: het naamvak is alleen nodig bij een teef die niet van ons is; bij een eigen teef
// staat er een link naar haar omschrijving en gegevens.
const select = document.getElementById('mother_dog');
const other = document.getElementById('mother_other');
const link = document.getElementById('mother_link');
if (select && other) {
  const update = () => {
    const opt = select.selectedOptions[0];
    other.hidden = select.value !== '';
    if (link) {
      link.hidden = select.value === '';
      link.querySelector('a').href = '/beheer/honden/' + encodeURIComponent(select.value) + '#omschrijving';
      link.querySelector('span').textContent = opt?.dataset.name || '';
    }
  };
  select.addEventListener('change', update);
  update();
}
