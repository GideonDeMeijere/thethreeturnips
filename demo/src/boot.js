// Start de echte PHP-site in de browser en beantwoordt de verzoeken die de service worker doorstuurt.
import { PHP, PHPRequestHandler } from '@php-wasm/universal';
import { loadWebRuntime } from '@php-wasm/web';

const $ = (id) => document.getElementById(id);
const say = (msg) => { $('status').textContent = msg; };
const fail = (msg) => { say(msg); $('loading').classList.add('error'); };

function bytes(b64) {
  const s = atob(b64);
  const out = new Uint8Array(s.length);
  for (let i = 0; i < s.length; i++) out[i] = s.charCodeAt(i);
  return out;
}

// Laat de site in het kader zien; deze kopjes zouden dat verbieden (op de echte hosting blijven ze aan).
function demoHeaders(headers) {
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
  const [runtime, files] = await Promise.all([
    loadWebRuntime('8.3'),
    fetch('/__demo/app.json').then((r) => { if (!r.ok) throw new Error('app.json'); return r.json(); }),
  ]);
  const php = new PHP(runtime);
  say('Website klaarzetten…');
  for (const [path, b64] of Object.entries(files)) {
    const full = '/app/' + path;
    php.mkdir(full.slice(0, full.lastIndexOf('/')));
    php.writeFile(full, bytes(b64));
  }
  php.mkdir('/data');
  php.mkdir('/app/config');
  // Inloggen in de demo: demo / demo-wachtwoord (bcrypt; Argon2id zit niet in php-wasm).
  const cfg = await php.run({ code: `<?php
    $c = ['data_dir' => '/data', 'admin_user' => 'demo',
      'admin_password_hash' => password_hash('demo-wachtwoord', PASSWORD_DEFAULT),
      'base_url' => ${JSON.stringify(location.origin).replace(/'/g, '')} , 'force_https' => false];
    file_put_contents('/app/config/config.php', '<?php return ' . var_export($c, true) . ';');
    echo 'ok';` });
  if (cfg.text.trim() !== 'ok') throw new Error('Configuratie: ' + cfg.text + cfg.errors);
  say('Voorbeeldinhoud maken…');
  const seed = await php.run({ code: "<?php require '/app/src/bootstrap.php'; Kennel\\Demo::seed(new Kennel\\App(kennel_config())); echo 'ok';" });
  if (seed.text.trim() !== 'ok') throw new Error('Voorbeeldinhoud: ' + seed.text + seed.errors);
  return new PHPRequestHandler({
    php,
    documentRoot: '/app/public',
    absoluteUrl: location.origin,
    getFileNotFoundAction: () => ({ type: 'internal-redirect', uri: '/index.php' }),
  });
}

async function start() {
  if (!('serviceWorker' in navigator)) return fail('Deze browser kan de demo niet draaien. Probeer Chrome, Edge, Firefox of Safari.');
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
      const handler = await phpReady;
      const { method, url, headers, body } = ev.data;
      const r = await handler.request({ method, url, headers, body: body ? new Uint8Array(body) : undefined });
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

for (const b of document.querySelectorAll('[data-go]')) {
  b.addEventListener('click', () => { $('site').src = b.dataset.go; });
}
$('reset').addEventListener('click', () => location.reload());
start().catch((e) => { console.error(e); fail('De demo kon niet starten: ' + e.message); });
