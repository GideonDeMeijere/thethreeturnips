// Moeder: het naamvak is alleen nodig bij een teef die niet van ons is.
const select = document.getElementById('mother_dog');
const other = document.getElementById('mother_other');
if (select && other) {
  const update = () => { other.hidden = select.value !== ''; };
  select.addEventListener('change', update);
  update();
}
