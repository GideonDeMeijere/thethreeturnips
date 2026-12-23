// Achter de stamboomnaam staat vast "Of The Three Turnip's"; typt iemand die er zelf bij, dan halen we hem weg.
const input = document.getElementById('registered_name');
const kennel = /\s*\bof\s+the\s+three\s*turnip['’]?s\b/gi;
input.addEventListener('blur', () => { input.value = input.value.replace(kennel, '').replace(/\s{2,}/g, ' ').trim(); });
