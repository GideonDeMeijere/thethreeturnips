// Bouwt de PHP-in-de-browser-demo: node build.mjs <uitvoermap>
// - bundelt src/boot.js (php-wasm) naar <uit>/__demo/
// - kopieert alleen de PHP 8.3-wasm (jspi + asyncify)
// - pakt src/, templates/ en public/ van de site in als __demo/app.json
import * as esbuild from 'esbuild';
import { cpSync, mkdirSync, readFileSync, writeFileSync, readdirSync, statSync, rmSync } from 'node:fs';
import { join, dirname, relative, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const root = resolve(here, '..');
const out = resolve(process.argv[2] ?? join(root, 'build/demo'));
const dist = join(out, '__demo');
rmSync(out, { recursive: true, force: true });
mkdirSync(dist, { recursive: true });

const result = await esbuild.build({
  entryPoints: [join(here, 'src/boot.js')],
  bundle: true, format: 'esm', splitting: true, outdir: dist, metafile: true, minify: true,
  alias: { worker_threads: join(here, 'src/stub.js') },
  loader: { '.dat': 'file', '.wasm': 'file', '.so': 'file', '.la': 'file' },
  logLevel: 'warning',
});

// Elke php_8_3-loader zoekt ./8_3_xx/php_8_3.wasm naast zichzelf; jspi en asyncify hebben elk hun eigen wasm.
let found = 0;
for (const [file, info] of Object.entries(result.metafile.outputs)) {
  const src = Object.keys(info.inputs).find((p) => /web-8-3\/(jspi|asyncify)\/php_8_3\.js$/.test(p));
  if (!src) continue;
  const variant = src.match(/(jspi|asyncify)/)[1];
  const pkgDir = join(here, dirname(src));
  const wasmDir = readdirSync(pkgDir).find((d) => /^8_3_\d+$/.test(d));
  mkdirSync(join(dist, variant), { recursive: true });
  cpSync(join(pkgDir, wasmDir, 'php_8_3.wasm'), join(dist, variant, 'php_8_3.wasm'));
  const code = readFileSync(file, 'utf8').replaceAll(`./${wasmDir}/php_8_3.wasm`, `./${variant}/php_8_3.wasm`);
  writeFileSync(file, code);
  found++;
}
if (found !== 2) throw new Error(`Verwachtte 2 PHP 8.3-loaders, vond ${found}`);

// intl (icu.dat en .so-bestanden, >100 MB) gebruikt de site niet en wordt alleen op verzoek geladen: weglaten.
for (const name of readdirSync(dist)) {
  if (/\.(so|dat|la)$/.test(name)) rmSync(join(dist, name));
}

// De site zelf, als { pad: base64 }.
const files = {};
const walk = (dir) => {
  for (const name of readdirSync(dir)) {
    const p = join(dir, name);
    if (statSync(p).isDirectory()) walk(p);
    else if (name !== '.htaccess') files[relative(root, p)] = readFileSync(p).toString('base64');
  }
};
for (const d of ['src', 'templates', 'public']) walk(join(root, d));
writeFileSync(join(dist, 'app.json'), JSON.stringify(files));

// Standaardinhoud (seed/content en seed/media) apart, alleen nodig als de opslag van de testsite leeg is.
const seed = {};
const walkSeed = (dir) => {
  for (const name of readdirSync(dir)) {
    const p = join(dir, name);
    if (statSync(p).isDirectory()) walkSeed(p);
    else if (!name.startsWith('.')) seed[relative(join(root, 'seed'), p)] = readFileSync(p).toString('base64');
  }
};
for (const d of ['content', 'media']) walkSeed(join(root, 'seed', d));
writeFileSync(join(dist, 'seed.json'), JSON.stringify(seed));

cpSync(join(here, 'shell'), out, { recursive: true });
console.log(`Demo gebouwd in ${out} (${Object.keys(files).length} sitebestanden)`);
