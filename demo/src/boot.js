// Start de echte PHP-site in de browser en beantwoordt de verzoeken die de service worker doorstuurt.
// De gegevens (datamap) komen van de Cloudflare-opslag (zie ../worker/index.js). Na elk verzoek dat iets
// verandert, worden precies de gewijzigde bestanden teruggeschreven, mits het testwachtwoord is ingevuld.
import { PHP, PHPRequestHandler } from '@php-wasm/universal';
import { loadWebRuntime } from '@php-wasm/web';

const DATA = '/data';
const $ = (id) => document.getElementById(id);
const say = (msg) => { $('status').textContent = msg; };
const fail = (msg) => { say(msg); $('loading').classList.add('error'); };

const KEY = 'threeturnips-testwachtwoord';
let password = null;
try { password = localStorage.getItem(KEY); } catch { /* geen opslag in deze browser */ }

function bytes(b64) {
  const s = atob(b64);
  const out = new Uint8Array(s.length);
  for (let i = 0; i < s.length; i++) out[i] = s.charCodeAt(i);
  return out;
}

async function api(path, init = {}) {
  const headers = { ...(init.headers || {}) };
  if (password) headers['x-demo-wachtwoord'] = password;
  const r = await fetch('/__api/' + path, { ...init, headers, cache: 'no-store' });
  if (!r.ok) throw Object.assign(new Error((await r.text()) || r.statusText), { status: r.status });
  return r;
}
const fileUrl = (p) => 'file/' + p.split('/').map(encodeURIComponent).join('/');

// ---- Opslagstatus in de balk ------------------------------------------------------------
function showSave(state, detail = '') {
  const el = $('save');
  el.dataset.state = state;
  el.textContent = {
    off: 'Wijzigingen worden niet bewaard',
    on: 'Wijzigingen worden bewaard',
    busy: 'Opslaan…',
    saved: 'Opgeslagen ✓',
    error: 'Opslaan mislukt',
  }[state];
  el.title = detail;
  $('unlock').hidden = !!password;
  $('wipe').hidden = !password;
}

// ---- Laag tussen PHP en de opslag -------------------------------------------------------
let php;
let handler;
const remote = new Map(); // pad -> grootte, zoals de opslag het nu heeft
const stamps = new Map(); // pad -> tijd van de versie in de opslag die dit tabblad heeft
let unsavedWork = false; // opslaan bezig of mislukt: waarschuw bij sluiten van het tabblad

// Wat PHP nu in de datamap heeft: pad -> vingerafdruk. Inhoud (klein) met md5, foto's met grootte + tijd.
async function snapshot() {
  const r = await php.run({ code: `<?php
    $base = '${DATA}'; $out = [];
    if (is_dir($base)) {
      $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
      foreach ($it as $f) {
        $rel = substr($f->getPathname(), strlen($base) + 1);
        if (!preg_match('~^(content|media|trash)/~', $rel) || preg_match('~\\.(lock|tmp)$~', $rel)) continue;
        $out[$rel] = $f->getSize() < 200000 ? md5_file($f->getPathname()) : $f->getSize() . ':' . $f->getMTime();
      }
    }
    echo json_encode($out);` });
  return new Map(Object.entries(JSON.parse(r.text || '{}')));
}

function writeLocal(path, data) {
  const full = `${DATA}/${path}`;
  php.mkdir(full.slice(0, full.lastIndexOf('/')));
  php.writeFile(full, data);
}

// Foto's staan nog niet lokaal. Voor verwijderen, terugzetten en back-ups moet PHP alles hebben;
// voor bijsnijden alleen die ene foto.
async function hydrateAll(only = null) {
  const missing = [...remote.keys()].filter((p) => (!only || only.includes(p)) && !php.fileExists(`${DATA}/${p}`));
  let done = 0;
  const work = missing.map(async (p) => {
    const r = await api(fileUrl(p));
    writeLocal(p, new Uint8Array(await r.arrayBuffer()));
    done++;
  });
  await Promise.all(work);
  return done;
}

async function pushChanges(before, after) {
  const put = [...after.keys()].filter((p) => before.get(p) !== after.get(p));
  const del = [...before.keys()].filter((p) => !after.has(p) && remote.has(p));
  if (!put.length && !del.length) return;
  if (!password) { showSave('off', 'Vul het testwachtwoord in om wijzigingen te bewaren.'); return; }
  showSave('busy');
  try {
    unsavedWork = true;
    for (const p of put) {
      const data = php.readFileAsBuffer(`${DATA}/${p}`);
      const res = await (await api(fileUrl(p), { method: 'PUT', body: data })).json();
      remote.set(p, data.byteLength);
      stamps.set(p, res.updated);
    }
    for (const p of del) {
      await api(fileUrl(p), { method: 'DELETE' });
      remote.delete(p);
      stamps.delete(p);
    }
    unsavedWork = false;
    showSave('saved');
  } catch (e) {
    console.error(e);
    showSave('error', e.message);
    if (e.status === 401) { forgetPassword(); }
  }
}

// Een ander tabblad (of iemand anders) kan intussen iets hebben opgeslagen. Haal die wijzigingen op
// voordat dit tabblad iets toont of verandert; anders ziet u oude gegevens of schrijft u ze terug.
async function refreshFromStore() {
  let list;
  try { list = await (await api('files')).json(); } catch (e) { console.warn('Opslag niet bereikbaar', e); return 0; }
  const seen = new Set();
  let changed = 0;
  for (const row of list) {
    seen.add(row.path);
    if (stamps.get(row.path) === row.updated) continue;
    const local = php.fileExists(`${DATA}/${row.path}`);
    // Foto's worden pas opgehaald als ze nodig zijn (zie hydrateAll); de rest meteen.
    if (!row.path.endsWith('.jpg') || local) {
      writeLocal(row.path, new Uint8Array(await (await api(fileUrl(row.path))).arrayBuffer()));
    }
    remote.set(row.path, row.size);
    stamps.set(row.path, row.updated);
    changed++;
  }
  for (const p of [...stamps.keys()]) {
    if (seen.has(p)) continue;
    if (php.fileExists(`${DATA}/${p}`)) php.unlink(`${DATA}/${p}`);
    remote.delete(p);
    stamps.delete(p);
    changed++;
  }
  return changed;
}

const CROP = /^\/beheer\/bijsnijden\/([a-z]+)\/([a-z0-9-]+)\/([0-9a-f]{16})$/;
const UPLOAD = /^\/beheer\/(fotos\/upload|honden\/[^/]+\/foto$|teksten\/(hero|fotos)$)/;
function needsAllFiles(method, path) {
  if (method === 'GET') return path === '/beheer/backup';
  return !UPLOAD.test(path) && !/^\/beheer\/(inloggen|uitloggen)$/.test(path);
}

let refreshNext = false; // na terugkeer naar dit tabblad: eerst kijken of er elders iets is veranderd

// Eén verzoek tegelijk: PHP, het vergelijken en het opslaan mogen niet door elkaar lopen.
let queue = Promise.resolve();
function handle(req) {
  const job = queue.then(async () => {
    const path = new URL(req.url).pathname;
    const canChange = req.method !== 'GET' || path === '/beheer' || path.startsWith('/beheer/');
    if (canChange || refreshNext) { refreshNext = false; await refreshFromStore(); }
    const crop = CROP.exec(path);
    if (crop) {
      const base = `media/${crop[1]}/${crop[2]}/${crop[3]}`;
      await hydrateAll([`${base}-l.jpg`, `${base}-s.jpg`]);
    } else if (needsAllFiles(req.method, path)) {
      await hydrateAll();
    }
    // Alleen beheerverzoeken en formulieren kunnen gegevens veranderen (/beheer ruimt ook de prullenbak op).
    const before = canChange ? await snapshot() : null;
    const r = await handler.request(req);
    if (canChange) await pushChanges(before, await snapshot());
    return r;
  });
  queue = job.catch(() => {});
  return job;
}

// ---- Opstarten --------------------------------------------------------------------------
function demoHeaders(headers) {
  // Laat de site in het kader zien; deze kopjes zouden dat verbieden (op de echte hosting blijven ze aan).
  const out = {};
  for (const [name, values] of Object.entries(headers)) {
    const n = name.toLowerCase();
    if (n === 'x-frame-options' || n === 'set-cookie') continue;
    let v = values.join(', ');
    if (n === 'content-security-policy') v = v.replace(/frame-ancestors[^;]*;?/i, "frame-ancestors 'self';");
    out[name] = v;
  }
  return out;
}

async function startPhp() {
  say('PHP laden…');
  const [runtime, files, list, pack] = await Promise.all([
    loadWebRuntime('8.3'),
    fetch('/__demo/app.json').then((r) => { if (!r.ok) throw new Error('app.json'); return r.json(); }),
    api('files').then((r) => r.json()),
    api('pack').then((r) => r.json()),
  ]);
  php = new PHP(runtime);
  say('Website klaarzetten…');
  for (const [path, b64] of Object.entries(files)) {
    const full = '/app/' + path;
    php.mkdir(full.slice(0, full.lastIndexOf('/')));
    php.writeFile(full, bytes(b64));
  }
  php.mkdir(DATA);
  php.mkdir('/app/config');
  // Inloggen in het beheer: demo / demo-wachtwoord (bcrypt; Argon2id zit niet in php-wasm).
  const cfg = await php.run({ code: `<?php
    $c = ['data_dir' => '${DATA}', 'admin_user' => 'demo',
      'admin_password_hash' => password_hash('demo-wachtwoord', PASSWORD_DEFAULT),
      'base_url' => ${JSON.stringify(location.origin)}, 'force_https' => false];
    file_put_contents('/app/config/config.php', '<?php return ' . var_export($c, true) . ';');
    echo 'ok';` });
  if (cfg.text.trim() !== 'ok') throw new Error('Configuratie: ' + cfg.text + cfg.errors);

  for (const row of list) { remote.set(row.path, row.size); stamps.set(row.path, row.updated); }
  if (remote.size) {
    say('Gegevens laden…');
    for (const [path, b64] of Object.entries(pack)) writeLocal(path, bytes(b64));
  } else {
    // Lege opslag: begin met voorbeeldinhoud, en bewaar die meteen als het wachtwoord bekend is.
    say('Voorbeeldinhoud maken…');
    const seed = await php.run({ code: "<?php require '/app/src/bootstrap.php'; Kennel\\Demo::seed(new Kennel\\App(kennel_config())); echo 'ok';" });
    if (seed.text.trim() !== 'ok') throw new Error('Voorbeeldinhoud: ' + seed.text + seed.errors);
    if (password) {
      say('Voorbeeldinhoud opslaan…');
      await pushChanges(new Map(), await snapshot());
    }
  }
  handler = new PHPRequestHandler({
    php,
    documentRoot: '/app/public',
    absoluteUrl: location.origin,
    getFileNotFoundAction: () => ({ type: 'internal-redirect', uri: '/index.php' }),
  });
}

function forgetPassword() {
  password = null;
  try { localStorage.removeItem(KEY); } catch { /* */ }
  showSave('off', 'Vul het testwachtwoord in om wijzigingen te bewaren.');
}

async function start() {
  if (!('serviceWorker' in navigator)) return fail('Deze browser kan de demo niet draaien. Probeer Chrome, Edge, Firefox of Safari.');
  if (password) {
    // Controleer een onthouden wachtwoord voordat er iets mee wordt opgeslagen.
    try { await api('check'); } catch (e) { if (e.status === 401) forgetPassword(); }
  }
  showSave(password ? 'on' : 'off');
  const phpReady = startPhp();
  await navigator.serviceWorker.register('/sw.js', { scope: '/' });
  await navigator.serviceWorker.ready;
  if (!navigator.serviceWorker.controller) {
    await new Promise((resolve) => navigator.serviceWorker.addEventListener('controllerchange', resolve, { once: true }));
  }
  navigator.serviceWorker.addEventListener('message', async (ev) => {
    if (ev.data?.type !== 'php-request') return;
    const port = ev.ports[0];
    try {
      await phpReady;
      const { method, url, headers, body } = ev.data;
      const r = await handle({ method, url, headers, body: body ? new Uint8Array(body) : undefined });
      const buf = r.bytes.slice().buffer;
      port.postMessage({ status: r.httpStatusCode, headers: demoHeaders(r.headers), body: buf }, [buf]);
    } catch (e) {
      console.error(e);
      port.postMessage({ status: 500, headers: { 'content-type': 'text/plain; charset=utf-8' }, body: new TextEncoder().encode('Fout in de demo: ' + e.message).buffer });
    }
  });
  await phpReady;
  const frame = $('site');
  frame.src = location.pathname + location.search + location.hash;
  frame.addEventListener('load', () => {
    const l = frame.contentWindow.location;
    if (l.origin !== location.origin) return;
    history.replaceState(null, '', l.pathname + l.search + l.hash);
    $('where').textContent = l.pathname + l.search;
    document.title = frame.contentDocument?.title || document.title;
    // Links naar andere websites (zoals de NCDH) openen in een nieuw tabblad; in het kader mogen ze vaak niet.
    for (const a of frame.contentDocument?.querySelectorAll('a[href]') ?? []) {
      if (new URL(a.href, l.href).origin !== location.origin) { a.target = '_blank'; a.rel = 'noopener'; }
    }
  });
  $('loading').hidden = true;
}

// Terug in dit tabblad: bij het volgende verzoek eerst de opslag nalopen.
document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') refreshNext = true; });
window.addEventListener('beforeunload', (e) => { if (unsavedWork) { e.preventDefault(); e.returnValue = ''; } });

// ---- Knoppen in de balk -----------------------------------------------------------------
for (const b of document.querySelectorAll('[data-go]')) {
  b.addEventListener('click', () => { $('site').src = b.dataset.go; });
}
$('reload').addEventListener('click', () => location.reload());
$('unlock').addEventListener('click', () => { $('pwform').hidden = false; $('pw').focus(); });
$('pwcancel').addEventListener('click', () => { $('pwform').hidden = true; });
$('pwform').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  password = $('pw').value;
  try {
    await api('check');
    try { localStorage.setItem(KEY, password); } catch { /* */ }
    // Opnieuw laden: zo begint het opslaan vanaf de gegevens die nu op de testsite staan.
    location.reload();
  } catch (e) {
    password = null;
    $('pwerror').textContent = e.status === 401 || e.status === 429 ? e.message : 'Controleren lukte niet: ' + e.message;
  }
});
$('wipe').addEventListener('click', async () => {
  if (!confirm('Alle testgegevens op de testsite wissen en opnieuw beginnen met de voorbeeldinhoud? Dit geldt voor iedereen.')) return;
  try { await api('all', { method: 'DELETE' }); location.reload(); } catch (e) { alert('Wissen lukte niet: ' + e.message); }
});
start().catch((e) => { console.error(e); fail('De demo kon niet starten: ' + e.message); });
