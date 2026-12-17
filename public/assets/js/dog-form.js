// Achter de stamboomnaam staat vast "Of The Three Turnips"; typt iemand die er zelf bij, dan halen we hem weg.
const input = document.getElementById('registered_name');
const kennel = /\s*of\s+the\s+three\s*turnips\s*$/i;
input.addEventListener('blur', () => { input.value = input.value.replace(kennel, ''); });
