// Service worker van de demo: verzoeken uit het websitekader gaan naar PHP in de pagina (boot.js).
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (e) => {
  const url = new URL(e.request.url);
  if (url.origin !== location.origin || url.pathname.startsWith('/__demo/') || url.pathname === '/sw.js') return;
  const frameNav = e.request.mode === 'navigate' && e.request.destination === 'iframe';
  if (e.request.mode === 'navigate' && !frameNav) return; // het omhulsel zelf
  e.respondWith(handle(e, frameNav));
});

const url_is_media = (req) => req.method === 'GET' && new URL(req.url).pathname.startsWith('/media/');

async function handle(e, frameNav) {
  if (!frameNav) {
    const client = e.clientId ? await self.clients.get(e.clientId) : null;
    if (!client || client.frameType !== 'nested') return fetch(e.request);
  }
  // Foto's komen van de opslag op Cloudflare; net geüploade foto's die (nog) niet bewaard zijn, van PHP zelf.
  if (url_is_media(e.request)) {
    const net = await fetch(e.request).catch(() => null);
    if (net && net.ok) return net;
  }
  const tops = (await self.clients.matchAll({ type: 'window' })).filter((c) => c.frameType === 'top-level');
  const top = tops.find((c) => c.focused) || tops.find((c) => c.visibilityState === 'visible') || tops[0];
  if (!top) return new Response('De demo is niet geladen.', { status: 503 });

  const req = e.request;
  const headers = {};
  req.headers.forEach((v, k) => { headers[k] = v; });
  const body = ['GET', 'HEAD'].includes(req.method) ? null : await req.arrayBuffer();
  const channel = new MessageChannel();
  const reply = new Promise((resolve) => { channel.port1.onmessage = (m) => resolve(m.data); });
  top.postMessage({ type: 'php-request', method: req.method, url: req.url, headers, body }, [channel.port2, ...(body ? [body] : [])]);
  const r = await reply;

  const location = r.headers.location || r.headers.Location;
  if (r.status >= 300 && r.status < 400 && location) {
    return Response.redirect(new URL(location, req.url).href, r.status === 304 ? 302 : r.status);
  }
  const noBody = r.status === 204 || r.status === 304 || req.method === 'HEAD';
  return new Response(noBody ? null : r.body, { status: r.status, headers: r.headers });
}
