// Moeder: bij een gekoppelde teef een link naar haar omschrijving en gegevens.
const select = document.getElementById('mother_dog');
const link = document.getElementById('mother_link');
if (select && link) {
  const update = () => {
    link.hidden = select.value === '';
    link.querySelector('a').href = '/beheer/honden/' + encodeURIComponent(select.value) + '#omschrijving';
    link.querySelector('span').textContent = select.selectedOptions[0]?.dataset.name || '';
  };
  select.addEventListener('change', update);
  update();
}
