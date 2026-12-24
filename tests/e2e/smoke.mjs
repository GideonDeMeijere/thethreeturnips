// End-to-end check of login, bulk upload, lightbox and the "logged out" path.
// Run: node tests/e2e/smoke.mjs   (needs PHP and Playwright)
import { spawn, execFileSync } from 'node:child_process';
import { mkdtempSync, writeFileSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const root = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const dir = mkdtempSync(join(tmpdir(), 'kt-e2e-'));
const port = 8090 + Math.floor(Math.random() * 500);
const base = `http://127.0.0.1:${port}`;
const fail = (m) => { throw new Error(m); };

// Config + data: one litter born 3 days ago, admin "oma" / "test-wachtwoord-1".
// De hash ligt vast, zoals op de echte site: een nieuwe hash betekent een nieuw wachtwoord, en dan logt de site iedereen uit.
const hash = execFileSync('php', ['-r', "echo password_hash('test-wachtwoord-1', PASSWORD_DEFAULT);"]).toString();
writeFileSync(join(dir, 'config.php'), `<?php return ['data_dir' => ${JSON.stringify(join(dir, 'data'))}, 'admin_user' => 'oma',
 'admin_password_hash' => '${hash}', 'base_url' => '${base}', 'force_https' => false];`);
execFileSync('php', ['-r', `require '${root}/src/bootstrap.php'; $c = require '${dir}/config.php'; $app = new Kennel\\App($c);
 $app->litters()->create(['name' => 'Testnest', 'breed' => 'dalmatier', 'born' => date('Y-m-d', strtotime('-2 days')), 'status' => 'geboren']);
 for ($i = 0; $i < 6; $i++) { $im = imagecreatetruecolor(1800, 1200); imagefill($im, 0, 0, imagecolorallocate($im, 40 * $i, 120, 200)); imagejpeg($im, '${dir}/p' . $i . '.jpg'); }`]);

const server = spawn('php', ['-S', `127.0.0.1:${port}`, '-t', join(root, 'public'), join(root, 'public/index.php')], { env: { ...process.env, KENNEL_CONFIG: join(dir, 'config.php') }, stdio: 'ignore' });
await new Promise((r) => setTimeout(r, 800));
const browser = await chromium.launch();
let ok = false;
try {
  const ctx = await browser.newContext();
  const page = await ctx.newPage();
  const errors = [];
  page.on('pageerror', (e) => errors.push(e.message));

  // Scenario 1: login and upload 5 photos
  await page.goto(base + '/beheer');
  await page.fill('#user', 'oma');
  await page.fill('#pass', 'test-wachtwoord-1');
  await page.click('button[type=submit]');
  await page.waitForURL(base + '/beheer');
  await page.click('text=Foto\'s toevoegen');
  await page.waitForSelector('#day-label:has-text("Dag 3")');
  await page.setInputFiles('#photo', [0, 1, 2, 3, 4].map((i) => join(dir, `p${i}.jpg`)));
  await page.waitForSelector('#status-line:has-text("✔ 5 foto\'s toegevoegd bij dag 3")', { timeout: 30000 });
  if ((await page.locator('#thumbs img').count()) !== 5) fail('expected 5 thumbs');

  await page.goto(base + '/nesten/testnest');
  if ((await page.locator('.day a[data-lightbox]').count()) !== 5) fail('expected 5 photos on litter page');
  await page.locator('.day a[data-lightbox]').first().click();
  await page.waitForSelector('.lb:not([hidden]) .lb-count:has-text("1 van 5")');
  await page.keyboard.press('ArrowRight');
  await page.waitForSelector('.lb-count:has-text("2 van 5")');
  await page.keyboard.press('Escape');
  if (!(await page.locator('.lb').isHidden())) fail('lightbox did not close');

  // Scenario 2: session disappears after the first upload
  await page.goto(base + '/beheer/fotos');
  let first = true;
  page.on('response', async (r) => {
    if (first && r.url().endsWith('/beheer/fotos/upload')) { first = false; await ctx.clearCookies(); }
  });
  await page.setInputFiles('#photo', [0, 1, 2].map((i) => join(dir, `p${i}.jpg`)));
  await page.waitForSelector('#status-line:has-text("U bent uitgelogd. Log opnieuw in; de foto\'s tot nu toe zijn bewaard.")', { timeout: 30000 });

  if (errors.length) fail('page errors: ' + errors.join('; '));
  ok = true;
  console.log('PASS e2e smoke');
} catch (e) {
  console.log('FAIL e2e smoke: ' + e.message);
} finally {
  await browser.close();
  server.kill();
  rmSync(dir, { recursive: true, force: true });
  process.exit(ok ? 0 : 1);
}
