// Cloudflare Worker van de testsite: serveert de demo-bestanden en bewaart de gegevens van de site.
// De PHP-site draait in de browser (zie ../src/boot.js); deze Worker is alleen de opslag:
// een Durable Object met SQLite, één rij per bestand uit de datamap (content/, media/, trash/).
// Lezen mag iedereen (het is een testsite); schrijven alleen met het testwachtwoord (geheim DEMO_WRITE_PASSWORD).
import { DurableObject } from 'cloudflare:workers';

const MAX_BYTES = 2 * 1024 * 1024 - 1024; // grens van één SQLite-rij in een Durable Object
const PATH_RE = /^(content|media|trash)\/[A-Za-z0-9._\/-]+$/;
// Tegen raden van het testwachtwoord: na MAX_FAILS foute pogingen per adres 15 minuten blokkeren.
const MAX_FAILS = 10;
const FAIL_WINDOW_MS = 15 * 60 * 1000;

export class Store extends DurableObject {
  constructor(ctx, env) {
    super(ctx, env);
    ctx.storage.sql.exec(
      'CREATE TABLE IF NOT EXISTS files (path TEXT PRIMARY KEY, data BLOB NOT NULL, size INTEGER NOT NULL, updated INTEGER NOT NULL)'
    );
    ctx.storage.sql.exec('CREATE TABLE IF NOT EXISTS fails (ip TEXT PRIMARY KEY, count INTEGER NOT NULL, since INTEGER NOT NULL)');
  }
  // Eén wachtwoordpoging van dit adres: 'ok', 'fout' of 'geblokkeerd'. Tellen en beslissen gebeurt hier in
  // één stap; zo komt niemand met veel pogingen tegelijk langs de grens. Is het adres geblokkeerd, dan
  // telt ook het goede wachtwoord niet (anders verraadt het antwoord dat het klopte).
  attempt(ip, correct) {
    const now = Date.now();
    this.ctx.storage.sql.exec('DELETE FROM fails WHERE since < ?', now - FAIL_WINDOW_MS);
    const rows = this.ctx.storage.sql.exec('SELECT count FROM fails WHERE ip = ?', ip).toArray();
    if (rows.length && rows[0].count >= MAX_FAILS) return 'geblokkeerd';
    if (correct) return 'ok';
    this.ctx.storage.sql.exec(
      'INSERT INTO fails (ip, count, since) VALUES (?, 1, ?) ON CONFLICT(ip) DO UPDATE SET count = count + 1',
      ip, now
    );
    return 'fout';
  }
  list() {
    return this.ctx.storage.sql.exec('SELECT path, size, updated FROM files ORDER BY path').toArray();
  }
  // Alle bestanden behalve foto's: genoeg om de site te tonen; foto's worden los opgehaald.
  pack() {
    return this.ctx.storage.sql.exec("SELECT path, data FROM files WHERE path NOT LIKE '%.jpg' ORDER BY path").toArray();
  }
  get(path) {
    const rows = this.ctx.storage.sql.exec('SELECT data FROM files WHERE path = ?', path).toArray();
    return rows.length ? rows[0].data : null;
  }
  put(path, data) {
    // Altijd een nieuwere tijd dan de vorige versie, zodat andere tabbladen de wijziging zien.
    const prev = this.ctx.storage.sql.exec('SELECT updated FROM files WHERE path = ?', path).toArray();
    const updated = Math.max(Date.now(), prev.length ? prev[0].updated + 1 : 0);
    this.ctx.storage.sql.exec(
      'INSERT OR REPLACE INTO files (path, data, size, updated) VALUES (?, ?, ?, ?)',
      path, data, data.byteLength, updated
    );
    return updated;
  }
  remove(path) {
    this.ctx.storage.sql.exec('DELETE FROM files WHERE path = ?', path);
  }
  clear() {
    this.ctx.storage.sql.exec('DELETE FROM files');
  }
}

const json = (data, status = 200) =>
  new Response(JSON.stringify(data), { status, headers: { 'content-type': 'application/json', 'cache-control': 'no-store' } });
const text = (msg, status) => new Response(msg, { status, headers: { 'content-type': 'text/plain; charset=utf-8', 'cache-control': 'no-store' } });

function toBase64(buf) {
  let s = '';
  const bytes = new Uint8Array(buf);
  for (let i = 0; i < bytes.length; i += 0x8000) s += String.fromCharCode(...bytes.subarray(i, i + 0x8000));
  return btoa(s);
}

// Waar we pogingen op tellen: het IPv4-adres, of het /64-netwerk bij IPv6 (één aansluiting heeft daar ontelbaar veel adressen).
export function ipKey(ip) {
  if (!ip.includes(':')) return ip;
  const [head, tail] = ip.split('::');
  const groups = head.split(':').filter(Boolean);
  if (tail !== undefined) {
    const end = tail.split(':').filter(Boolean);
    while (groups.length + end.length < 8) groups.push('0');
    groups.push(...end);
  }
  return groups.slice(0, 4).map((g) => parseInt(g, 16).toString(16)).join(':') + '::/64';
}

// null = toegestaan; anders een Response met de reden (401 fout wachtwoord, 429 te veel pogingen).
async function allowedToWrite(request, env, store) {
  const secret = env.DEMO_WRITE_PASSWORD || '';
  if (!secret) return text('Opslaan staat uit: er is nog geen testwachtwoord ingesteld (DEMO_WRITE_PASSWORD).', 401);
  const ip = ipKey(request.headers.get('cf-connecting-ip') || 'onbekend');
  const given = request.headers.get('x-demo-wachtwoord') || '';
  const enc = new TextEncoder();
  const [a, b] = await Promise.all([
    crypto.subtle.digest('SHA-256', enc.encode(given)),
    crypto.subtle.digest('SHA-256', enc.encode(secret)),
  ]);
  const result = await store.attempt(ip, crypto.subtle.timingSafeEqual(a, b));
  if (result === 'ok') return null;
  return result === 'geblokkeerd'
    ? text('Te vaak een verkeerd testwachtwoord. Probeer het over een kwartier opnieuw.', 429)
    : text('Verkeerd testwachtwoord.', 401);
}

export default {
  async fetch(request, env) {
    const url = new URL(request.url);
    const store = env.STORE.get(env.STORE.idFromName('site'));
    const method = request.method;

    // Foto's van de site: /media/<soort>/<naam>/<bestand>.jpg
    if (url.pathname.startsWith('/media/') && (method === 'GET' || method === 'HEAD')) {
      const path = decodeURIComponent(url.pathname.slice(1));
      const data = PATH_RE.test(path) && !path.includes('..') ? await store.get(path) : null;
      if (!data) return text('Niet gevonden', 404);
      return new Response(method === 'HEAD' ? null : data, {
        headers: { 'content-type': 'image/jpeg', 'cache-control': 'public, max-age=86400', 'x-content-type-options': 'nosniff' },
      });
    }

    if (!url.pathname.startsWith('/__api/')) return env.ASSETS.fetch(request);
    const route = url.pathname.slice('/__api/'.length);

    if (route === 'files' && method === 'GET') return json(await store.list());
    if (route === 'pack' && method === 'GET') {
      const out = {};
      for (const row of await store.pack()) out[row.path] = toBase64(row.data);
      return json(out);
    }
    if (route === 'check' && method === 'GET') {
      return (await allowedToWrite(request, env, store)) || json({ ok: true });
    }
    if (route === 'all' && method === 'DELETE') {
      const denied = await allowedToWrite(request, env, store);
      if (denied) return denied;
      await store.clear();
      return json({ ok: true });
    }
    if (route.startsWith('file/')) {
      const path = decodeURIComponent(route.slice('file/'.length));
      if (!PATH_RE.test(path) || path.includes('..')) return text('Ongeldig pad', 400);
      if (method === 'GET') {
        const data = await store.get(path);
        return data ? new Response(data, { headers: { 'content-type': 'application/octet-stream', 'cache-control': 'no-store', 'x-content-type-options': 'nosniff' } }) : text('Niet gevonden', 404);
      }
      const denied = await allowedToWrite(request, env, store);
      if (denied) return denied;
      if (method === 'PUT') {
        const data = await request.arrayBuffer();
        if (data.byteLength > MAX_BYTES) return text('Bestand te groot om op te slaan.', 413);
        return json({ ok: true, updated: await store.put(path, data) });
      }
      if (method === 'DELETE') {
        await store.remove(path);
        return json({ ok: true });
      }
    }
    return text('Niet gevonden', 404);
  },
};
