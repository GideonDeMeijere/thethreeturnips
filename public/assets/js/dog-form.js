// Bij een teef staat "Of The Three Turnips" vast achter de stamboomnaam; bij een reu is het vak vrij.
const input = document.getElementById('registered_name');
const suffix = document.getElementById('kennel-suffix');
const hint = document.getElementById('kennel-hint');
const kennel = /\s*of\s+the\s+three\s*turnips\s*$/i;

function update() {
  const bitch = document.querySelector('input[name=sex]:checked')?.value === 'teef';
  suffix.hidden = !bitch;
  hint.hidden = !bitch;
  if (bitch) input.value = input.value.replace(kennel, '');
}

for (const r of document.querySelectorAll('input[name=sex]')) r.addEventListener('change', update);
input.addEventListener('blur', update);
