# Kennel Of The Three Turnips – Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A secure, good-looking Dutch kennel website with a minimal admin (`/beheer`) where a 70+ couple can add litters and upload dozens of photos per day from a laptop.

**Architecture:** Plain PHP front controller (`public/index.php`) routes to small classes in `src/` and PHP templates in `templates/`. All content lives as JSON + JPEG files in a `data/` directory outside Git (path from config); media is served through a PHP route so `data/` can live outside the web root. No database, no runtime dependencies.

**Tech Stack:** PHP ≥ 8.1 with GD, vanilla JS/CSS, self-hosted fonts. Tests: own zero-dependency runner (`php tests/run.php`) + one Playwright smoke script (Playwright is preinstalled in the dev container; not a project dependency).

**Spec:** `docs/superpowers/specs/2026-12-15-website-design.md`

## Global Constraints

- Site name exactly: **Kennel Of The Three Turnips**. All UI text Dutch.
- PHP 8.1 minimum; only extensions: gd, json, fileinfo, session, zip (zip only for backup; degrade with message if missing).
- No Composer runtime packages, no external network requests from pages (no CDN, no Google Fonts, no analytics).
- `data/` and `config/config.php` are in `.gitignore`; deploy must never touch them.
- Photo derivatives: large = long side 1600px, small = long side 400px, JPEG quality 82; originals not stored; all EXIF stripped.
- Browser pre-resizes to max 2400px long side; uploads one file per request.
- Login lockout: 5 failed attempts per IP → 15 minutes blocked. Session lifetime 30 days. Cookie `Secure` (when HTTPS), `HttpOnly`, `SameSite=Strict`.
- Trash retention: 30 days.
- Timezone: `date_default_timezone_set('Europe/Amsterdam')` in bootstrap ("today" must be their today).
- Admin text: min 18px, one task per screen, confirmation after every action.
- Breeds (slug → label): `dalmatier` → Dalmatiër, `whippet` → Whippet, `basset` → Basset.
- Litter status (slug → label): `verwacht` → Verwacht, `geboren` → Geboren, `geplaatst` → Alle pups geplaatst.
- Day label rule (builder's call, recorded): birth date is "Dag 1"; days before birth are labelled "Voor de geboorte".

## Review Focus

1. Photos uploaded for a date before the birth (expected litter, pregnant mother) → labelled "Voor de geboorte", never "Dag -3" (test in Task 1).
2. Double-click / two tabs saving the same litter at once → JSON stays valid, no photo id lost (test in Task 2).
3. A huge image (e.g. 12000×9000 PNG) reaching the server → rejected with a Dutch message before GD decodes it, no memory fatal (test in Task 5).
4. Names with Dutch characters or duplicates ("Zoë", two litters "Nest A") → readable unique slugs `zoe`, `nest-a-2` (test in Task 1).
5. Session expired halfway through a 30-photo upload → the uploader stops and says "U bent uitgelogd. Log opnieuw in; de foto's tot nu toe zijn bewaard." (test in Task 12).

---

## File Structure

```
public/            web root (point hosting document root here if possible)
  index.php        front controller
  .htaccess        rewrite to index.php, deny dotfiles, no PHP outside index.php
  assets/css/site.css, admin.css
  assets/js/lightbox.js, uploader.js, resize.js
  assets/fonts/    self-hosted woff2
  assets/img/      default/placeholder images
src/
  bootstrap.php    autoloader (namespace Kennel\ → src/), config load, error handling
  Util/Slug.php, Util/Dates.php
  Store/JsonStore.php
  View/View.php, View/Markup.php
  Content/SiteRepo.php, DogRepo.php, LitterRepo.php, Trash.php
  Media/ImageProcessor.php, MediaStore.php
  Auth/Auth.php, RateLimiter.php, Csrf.php
  Http/Router.php, Http/Response.php, Http/SecurityHeaders.php
  Controller/PublicController.php, AdminController.php, MediaController.php
templates/public/*.php, templates/admin/*.php, templates/layout-*.php
config/config.example.php     (config.php is gitignored)
bin/set-password.php, bin/backup.php, bin/seed-demo.php
tests/run.php, tests/helpers.php, tests/*Test.php, tests/e2e/smoke.mjs
README.md
```

Config keys (`config/config.php` returns an array): `data_dir` (absolute path), `admin_user`, `admin_password_hash`, `base_url`, `force_https` (bool).

Data layout under `data_dir`:
```
content/site.json
content/dogs/<slug>.json
content/litters/<slug>.json
media/<kind>/<slug>/<id>-l.jpg, <id>-s.jpg     kind ∈ dogs|litters|site
trash/<YYYYmmddHHMMSS>-<kind>-<slug>[-<id>]/    moved files + meta.json
state/ratelimit.json, state/auth.log
backups/
```

JSON shapes (exact keys):
- site: `{"home":{"intro":"","hero":null},"about":{"text":"","photos":[]},"contact":{"phone":"","email":"","place":"","puppy_text":""}}`
- dog: `{"slug","call_name","registered_name","breed","sex":"reu|teef","born":"YYYY-MM-DD|null","color","health":[{"label","value"}],"text","profile_photo":id|null,"photos":[id],"past":bool}`
- litter: `{"slug","name","breed","mother":{"dog":slug|null,"name"},"father":{"dog":slug|null,"name"},"born":date|null,"expected":date|null,"males":int,"females":int,"status","text","cover":id|null,"hidden":bool,"days":{"YYYY-MM-DD":[id,...]}}`
- Photo id: 16 lowercase hex chars from `random_bytes(8)`.

---

### Task 1: Skeleton, test runner, Slug & Dates

**Files:**
- Create: `.gitignore`, `src/bootstrap.php`, `config/config.example.php`, `src/Util/Slug.php`, `src/Util/Dates.php`, `tests/run.php`, `tests/helpers.php`, `tests/UtilTest.php`

**Interfaces:**
- Produces: test runner `php tests/run.php [filter]` — includes every `tests/*Test.php`, runs each global function named `test_*` (filter = substring), prints `PASS`/`FAIL name: message`, exits 1 on any failure. Helpers: `assert_same($expected, $actual, string $msg='')`, `assert_true(bool $c, string $msg='')`, `assert_throws(string $class, callable $fn)`, `tmp_dir(): string` (fresh dir, removed at end).
- Produces: `Kennel\Util\Slug::make(string $text): string`; `Slug::unique(string $text, callable $exists): string`.
- Produces: `Kennel\Util\Dates::dayLabel(string $born, string $date): string`; `Dates::dutch(string $ymd): string` (e.g. `1 januari 2027`); `Dates::ageInWeeks(string $born, string $today): int`.
- Produces: `src/bootstrap.php` defines `kennel_config(): array` (loads `config/config.php`, falls back to example in CLI tests only) and PSR-4-style autoload `Kennel\` → `src/`.

- [ ] **Step 1: Write failing tests** in `tests/UtilTest.php`:
```php
function test_slug_dutch_chars() { assert_same('zoe-van-de-hoeve', Slug::make('Zoë van de Hoeve!')); }
function test_slug_unique() { $taken=['nest-a','nest-a-2']; assert_same('nest-a-3', Slug::unique('Nest A', fn($s)=>in_array($s,$taken))); }
function test_slug_empty_falls_back() { assert_same('item', Slug::make('!!!')); }
function test_day_label_birth_is_day_1() { assert_same('Dag 1', Dates::dayLabel('2027-01-01','2027-01-01')); assert_same('Dag 12', Dates::dayLabel('2027-01-01','2027-01-12')); }
function test_day_label_before_birth() { assert_same('Voor de geboorte', Dates::dayLabel('2027-01-10','2027-01-08')); }
function test_dutch_date() { assert_same('1 januari 2027', Dates::dutch('2027-01-01')); }
function test_age_weeks() { assert_same(2, Dates::ageInWeeks('2027-01-01','2027-01-15')); }
```
- [ ] **Step 2:** Run `php tests/run.php` → FAIL (classes missing).
- [ ] **Step 3:** Implement runner, helpers, bootstrap, `Slug` (transliterate via `iconv('UTF-8','ASCII//TRANSLIT')` with a manual fallback map for ë/é/ï/ö/ü/à, lowercase, non-alnum → `-`, trim, empty → `item`), `Dates`. `.gitignore`: `/data/`, `/config/config.php`, `/node_modules/`.
- [ ] **Step 4:** Run `php tests/run.php` → all PASS.
- [ ] **Step 5:** Commit `Skelet, testrunner en hulpfuncties`.

### Task 2: JsonStore (atomic, locked)

**Files:** Create `src/Store/JsonStore.php`, `tests/JsonStoreTest.php`

**Interfaces:**
- Produces: `Kennel\Store\JsonStore::__construct(string $baseDir)`; `read(string $rel, array $default=[]): array`; `write(string $rel, array $data): void`; `update(string $rel, callable $fn, array $default=[]): array` (exclusive lock on `<file>.lock` for read-modify-write; returns new data); `list(string $relDir): array` (slugs of `*.json`, sorted); `delete(string $rel): void`. Rejects `$rel` containing `..` or starting with `/` (throws `InvalidArgumentException`).

- [ ] **Step 1: Failing tests:** round-trip write/read; `read` of missing file returns default; `update` appending ids from 2 forked processes (`pcntl_fork` if available, else 2 `proc_open` PHP children each doing 50 updates) ends with exactly 100 ids and valid JSON; path traversal `'../x.json'` throws; write leaves no `*.tmp` files behind.
- [ ] **Step 2:** Run `php tests/run.php JsonStore` → FAIL.
- [ ] **Step 3:** Implement: write to `tempnam` in same dir, `JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES`, `rename`; `flock(LOCK_EX)` around update; create dirs `0775`.
- [ ] **Step 4:** Run → PASS.
- [ ] **Step 5:** Commit `Veilige JSON-opslag`.

### Task 3: View escaping & limited Markup

**Files:** Create `src/View/View.php`, `src/View/Markup.php`, `tests/MarkupTest.php`

**Interfaces:**
- Produces: global helper `e(?string $s): string` (htmlspecialchars ENT_QUOTES|ENT_SUBSTITUTE UTF-8); `Kennel\View\View::render(string $template, array $vars, ?string $layout=null): string` (templates under `templates/`, vars extracted, layout receives `$content`); `Kennel\View\Markup::toHtml(string $text): string`.
- Markup rules: blank line → new `<p>`; single newline → `<br>`; `**x**` → `<strong>`; `[text](url)` → `<a href>` only when url starts with `https://`, `http://`, `mailto:`, `tel:` or `/`, else rendered as plain text; external links get `rel="noopener"`; everything else escaped.

- [ ] **Step 1: Failing tests:** paragraphs and `<br>`; bold; allowed link; `[x](javascript:alert(1))` produces no `<a`; `<script>` input appears escaped; `**` unclosed stays literal.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement (escape first, then apply patterns on escaped text). **Step 4:** Run → PASS. **Step 5:** Commit `Weergave en eenvoudige tekstopmaak`.

### Task 4: Content repositories & Trash

**Files:** Create `src/Content/SiteRepo.php`, `DogRepo.php`, `LitterRepo.php`, `Trash.php`, `tests/ContentTest.php`

**Interfaces:**
- Consumes: `JsonStore`, `Slug`.
- Produces:
  - `SiteRepo::get(): array` (merged over defaults shape above); `SiteRepo::save(array $partial): void`.
  - `DogRepo::all(): array` (sorted: not past first, then breed order dalmatier, whippet, basset, then call_name); `find(string $slug): ?array`; `create(array $input): array` (slug from call_name, unique); `save(array $dog): void`; `validate(array $input): array` (returns list of Dutch error strings; required: call_name, breed ∈ breeds, sex ∈ reu|teef; born valid date or empty).
  - `LitterRepo::all(bool $includeHidden=false): array` (sorted by `born ?? expected` desc); `current(): ?array` (newest non-hidden with status ≠ geplaatst); `byYear(): array<int, array>` (archive grouping by year of born/expected); `find`, `create` (slug from `name` or `"<breed>-nest-<YYYY-MM>"`), `save`, `validate` (breed required; at least one of born/expected; males/females ints 0–20; status valid); `addPhoto(string $slug, string $date, string $id): void` (via `JsonStore::update`); `removePhoto(string $slug, string $id): void` (removes from day, drops empty day, clears cover if it was the cover); `orderedDays(array $litter): array` (newest date first, each `['date','label','photos']` with label from `Dates::dayLabel` or `Dates::dutch` heading).
  - Parent name snapshot: `mother.name`/`father.name` always stored even when `dog` slug is set, so deleting a dog never breaks a litter.
  - `Trash::__construct(string $dataDir)`; `move(string $kind, string $slug, array $paths, array $meta): string` (returns trash entry id); `list(): array`; `restore(string $entryId): void`; `purge(int $days=30, ?int $now=null): int`.

- [ ] **Step 1: Failing tests:** dog validate errors in Dutch (`'Vul een roepnaam in.'`); dog sort order; litter create slug from breed+month when no name; `current()` skips hidden and geplaatst; `addPhoto`/`removePhoto` incl. cover clearing and empty-day removal; `orderedDays` labels incl. "Voor de geboorte"; trash move→restore puts files back; purge removes entries older than 30 days only.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS. **Step 5:** Commit `Inhoud: honden, nesten, teksten, prullenbak`.

### Task 5: Image processing & media storage

**Files:** Create `src/Media/ImageProcessor.php`, `src/Media/MediaStore.php`, `tests/MediaTest.php`, `tests/fixtures/` (generated in test via GD + a tiny JPEG with EXIF GPS + Orientation=6 committed as `tests/fixtures/exif-rotated.jpg`)

**Interfaces:**
- Produces: `ImageProcessor::process(string $srcPath): array` → `['large' => GdImage-encoded JPEG bytes, 'small' => bytes, 'width' => int, 'height' => int]`; throws `Kennel\Media\ImageRejected` (message Dutch) when: not an image per `finfo` (allowed mime: image/jpeg, image/png, image/webp), file > 15 MB, or `getimagesize` width×height > 40 000 000 px (checked BEFORE decoding). Applies EXIF Orientation (values 3, 6, 8) for JPEG when `exif_read_data` exists, then re-encodes (EXIF gone).
- Produces: `MediaStore::__construct(string $dataDir)`; `store(string $kind, string $slug, string $srcPath): string` (returns new id; writes `<id>-l.jpg`, `<id>-s.jpg`); `path(string $kind, string $slug, string $id, string $size): ?string` (size `l|s`, validates kind/slug/id with regex `^[a-z0-9-]+$`/`^[0-9a-f]{16}$`, returns null if missing); `remove(string $kind, string $slug, string $id, Trash $trash): void`.

- [ ] **Step 1: Failing tests:** 3000×2000 PNG → large 1600×1067, small 400×267; output has no `Exif` APP1 marker (`strpos($bytes, "Exif") === false`); rotated fixture comes out portrait; a text file renamed `.jpg` is rejected with `'Dit bestand is geen foto.'`; a PNG header claiming 12000×9000 (craft with GD at 1×1 then patch IHDR width/height bytes) is rejected with `'Deze foto is te groot.'` without fatal error; ids are 16 hex; `path()` rejects `../`.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement (`imagecreatefromstring`, `imagescale` with `IMG_BICUBIC`, `imageinterlace` true, quality 82). **Step 4:** Run → PASS. **Step 5:** Commit `Fotoverwerking zonder EXIF`.

### Task 6: Authentication, rate limiting, CSRF

**Files:** Create `src/Auth/Auth.php`, `RateLimiter.php`, `Csrf.php`, `bin/set-password.php`, `tests/AuthTest.php`

**Interfaces:**
- Produces: `RateLimiter::__construct(string $stateFile, int $max=5, int $windowSec=900)`; `isBlocked(string $ip, ?int $now=null): bool`; `fail(string $ip, ?int $now=null): void`; `reset(string $ip): void`.
- Produces: `Auth::__construct(array $config, RateLimiter $rl, string $logFile)`; `startSession(): void` (name `ttsess`, lifetime 30 days, flags per Global Constraints, `Secure` when HTTPS or `force_https`); `attempt(string $user, string $pass, string $ip): string` → `'ok' | 'invalid' | 'blocked'` (uses `password_verify` + `hash_equals` on username, regenerates session id on ok, logs every attempt with time+ip+result); `check(): bool`; `logout(): void`.
- Produces: `Csrf::token(): string` (stored in session, 32 bytes hex); `Csrf::verify(?string $token): bool` (`hash_equals`).
- Produces: `php bin/set-password.php <user>` — prompts twice (hidden input via `stty -echo` when available), writes `admin_user` + `admin_password_hash` (`PASSWORD_ARGON2ID` if defined else `PASSWORD_BCRYPT`) into `config/config.php` creating it from example if missing.

- [ ] **Step 1: Failing tests:** correct credentials → `ok`; wrong → `invalid`; 5 wrongs then correct → `blocked`; after 901 s (inject `$now`) → `ok`; CSRF verify true for issued token, false for null/other; log file gets one line per attempt and never contains the password.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement (tests run sessions with `session_save_path(tmp_dir())` in CLI). **Step 4:** Run → PASS. **Step 5:** Commit `Beveiligde login`.

### Task 7: Router, front controller, security headers, media route

**Files:** Create `src/Http/Router.php`, `Response.php`, `SecurityHeaders.php`, `src/Controller/MediaController.php`, `public/index.php`, `public/.htaccess`, `tests/HttpTest.php`

**Interfaces:**
- Produces: `Router::get(string $pattern, callable $h)`, `post(...)`, `dispatch(string $method, string $path): Response`; patterns like `/nesten/{slug}` (segment `[a-z0-9-]+`); unknown → 404 Response rendered with `templates/public/404.php`.
- Produces: `Response::html(string $body, int $status=200)`, `redirect(string $to)`, `json(array $d, int $status=200)`, `file(string $path, string $mime)` (ETag + `Cache-Control: public, max-age=31536000, immutable`), `send(): void`.
- Produces: `SecurityHeaders::apply(bool $https): array` header list: `Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`, HSTS `max-age=31536000` only when https.
- Media route: `GET /media/{kind}/{slug}/{file}` where file matches `^[0-9a-f]{16}-(l|s)\.jpg$`; hidden litters' media still served (only admin links them).
- `public/index.php`: redirect http→https when `force_https`; build router; routes registered by controllers in Tasks 9–13.
- `.htaccess`: `Options -Indexes`, rewrite non-files to `index.php`, deny `\.(php|json|log)$` except `index.php`, deny dotfiles.

- [ ] **Step 1: Failing tests:** router matches `/nesten/abc`, rejects `/nesten/../x`; unknown path → 404; CSP header string exact; HSTS absent on http; media route serves existing file with immutable cache, 404 for bad file pattern.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS; also `php -S 127.0.0.1:8080 -t public public/index.php` and `curl -sI http://127.0.0.1:8080/onbekend` shows `404` and the CSP header. **Step 5:** Commit `Routering en beveiligingsheaders`.

### Task 8: Visual direction (user checkpoint)

**Files:** Create `docs/mockups/richting-{a,b,c}.html` (static, self-contained, placeholder photos), screenshots `docs/mockups/*.png`

- [ ] **Step 1:** Build three one-page mockups (home + litter page fragment) differing in palette/typography, all warm, calm, photo-led; Dutch placeholder copy, name "Kennel Of The Three Turnips".
- [ ] **Step 2:** Screenshot each with Playwright (desktop 1280 + mobile 390, deviceScaleFactor 2) and show the user.
- [ ] **Step 3:** **STOP: user picks one direction (or a mix).** Record the choice (colors as hex, font names) at the top of `public/assets/css/site.css` as CSS custom properties.
- [ ] **Step 4:** Download chosen font woff2 files (SIL OFL licensed) into `public/assets/fonts/` with their license file. Commit `Gekozen uitstraling`.

### Task 9: Public pages

**Files:** Create `src/Controller/PublicController.php`, `templates/layout-public.php`, `templates/public/{home,dogs,dog,litters,litter,about,contact,404}.php`, `public/assets/css/site.css`, `public/assets/js/lightbox.js`, `bin/seed-demo.php`, `tests/PublicTest.php`

**Interfaces:**
- Consumes: repos (Task 4), `View`, `Markup`, `Dates`, Router.
- Routes: `/` home, `/honden`, `/honden/{slug}`, `/nesten`, `/nesten/{slug}` (hidden → 404), `/over-ons`, `/contact`.
- Menu (exact order/labels): Home, Onze honden, Nesten, Over ons, Contact.
- `/honden` groups: "Dalmatiërs", "Whippets", "Uit het verleden" (past=true or breed basset).
- Litter page: breed label, parents (link when `dog` set and dog exists), born/expected date (Dutch), "x reutjes, y teefjes", status label, Markup text, then days from `orderedDays` with heading `"{label} · {dutch date}"` (just the Dutch date when label is "Voor de geboorte" → `"Voor de geboorte · {date}"`), photo grid of small images linking to large; first 5 days rendered, rest behind a "Meer dagen tonen" button (progressive: plain links `?dagen=all` without JS).
- Dog page: profile photo, registered + call name, born (Dutch), color, health table, Markup text, photo gallery (lightbox).
- Every page: `<title>{page} – Kennel Of The Three Turnips</title>`, meta description, `og:image` (cover/profile/hero large).
- `lightbox.js`: opens on click of `a[data-lightbox]`, next/prev via arrows, swipe, Esc closes, focus trapped; no dependencies.
- `bin/seed-demo.php`: creates demo site texts, 2 dalmatians, 2 whippets, 1 past basset, 1 current litter with 3 days × 6 generated photos, 1 archived litter — clearly marked "(voorbeeld)".

- [ ] **Step 1: Failing tests** (render via Router dispatch on seeded tmp data): home contains current litter name; `/nesten/<hidden>` → 404; litter page shows `Dag 2 ·` before `Dag 1 ·`; dog page shows health rows; user text `<script>` appears escaped on dog page.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement templates + CSS (responsive, `loading="lazy"`, `width/height` attrs) + lightbox. **Step 4:** Run → PASS; seed demo, start `php -S`, screenshot home/litter/dog at 1280 and 390 and check visually. **Step 5:** Commit `Publieke pagina's`.

### Task 10: Admin shell, login, dashboard, Teksten

**Files:** Create `src/Controller/AdminController.php`, `templates/layout-admin.php`, `templates/admin/{login,dashboard,texts}.php`, `public/assets/css/admin.css`, `tests/AdminTest.php`

**Interfaces:**
- Consumes: Auth, Csrf, SiteRepo, Trash.
- Routes: `GET/POST /beheer/inloggen`, `POST /beheer/uitloggen`, `GET /beheer` (dashboard), `GET/POST /beheer/teksten`. All `/beheer*` except inloggen require `Auth::check()` → else redirect to `/beheer/inloggen`. All POSTs verify CSRF → else 400 "Deze pagina was verlopen. Probeer het nog eens."
- Admin pages send `X-Robots-Tag: noindex` and `<meta name="robots" content="noindex">`.
- Flash message helper: `AdminController::flash(string $msg)` shown once at top in a green box with ✔.
- Dashboard tiles (exact labels): "Foto's toevoegen", "Nesten", "Honden", "Teksten"; footer links "Prullenbak", "Download back-up", "Bekijk de website", "Uitloggen".
- Login messages: invalid → "Gebruikersnaam of wachtwoord klopt niet."; blocked → "Te veel pogingen. Probeer het over 15 minuten opnieuw."
- Teksten: fields Home-welkomsttekst, Over ons, telefoon, e-mail, plaats, "Interesse in een pup?"; small help line "Een witregel begint een nieuwe alinea. **vet** maakt tekst vet."; hero photo upload uses MediaStore kind `site`, slug `site`. Trash purge (`Trash::purge()`) runs on dashboard load.

- [ ] **Step 1: Failing tests:** `/beheer` unauthenticated → redirect; POST teksten without CSRF → 400; with session+CSRF saves and flashes "✔ Teksten opgeslagen"; noindex header present.
- [ ] **Step 2:** Run → FAIL. **Step 3:** Implement. **Step 4:** Run → PASS; screenshot login + dashboard. **Step 5:** Commit `Beheer: inloggen, startscherm, teksten`.

### Task 11: Admin – Honden

**Files:** Modify `AdminController.php`; create `templates/admin/{dogs,dog-form}.php`; extend `tests/AdminTest.php`

**Interfaces:**
- Routes: `GET /beheer/honden`, `GET/POST /beheer/honden/nieuw`, `GET/POST /beheer/honden/{slug}`, `POST /beheer/honden/{slug}/foto` (multipart, same single-file handling as Task 13 endpoint, adds to `photos`, first photo becomes `profile_photo`), `POST /beheer/honden/{slug}/foto/{id}/profiel`, `POST /beheer/honden/{slug}/foto/{id}/verwijder`, `POST /beheer/honden/{slug}/verwijder` (to Trash).
- Form fields: Roepnaam, Stamboomnaam, Ras (select), Geslacht (Reu/Teef), Geboortedatum, Kleur, Gezondheid (5 rows label+uitslag, prefilled labels for dalmatier: "Gehoor (BAER)", "HD", "ED", "DNA"; for whippet: "HD", "ED", "Ogen", "DNA"), Tekst, checkbox "Uit het verleden".
- Validation errors shown above form in red, inputs keep values.

- [ ] **Step 1: Failing tests:** create dog → redirect to edit with flash "✔ Hond opgeslagen"; invalid → errors shown, values kept; delete → gone from `/honden`, present in trash.
- [ ] **Step 2–4:** Run FAIL → implement → PASS. **Step 5:** Commit `Beheer: honden`.

### Task 12: Admin – Nesten & Prullenbak

**Files:** Modify `AdminController.php`; create `templates/admin/{litters,litter-form,litter-photos,trash}.php`; extend tests

**Interfaces:**
- Routes: `GET /beheer/nesten`, `GET/POST /beheer/nesten/nieuw`, `GET/POST /beheer/nesten/{slug}` (gegevens), `GET /beheer/nesten/{slug}/fotos` (per day grid with per-photo buttons "Omslagfoto" and "Verwijderen"), `POST /beheer/nesten/{slug}/foto/{id}/omslag`, `POST /beheer/nesten/{slug}/foto/{id}/verwijder`, `POST /beheer/nesten/{slug}/verbergen` (toggle), `POST /beheer/nesten/{slug}/verwijder`, `GET /beheer/prullenbak`, `POST /beheer/prullenbak/{entry}/terugzetten`.
- Form fields: Nestnaam of thema (optioneel), Ras, Moeder (select own teven of ras + "Andere hond…" text), Vader (select own reuen + "Andere hond…" text), Geboortedatum, of Verwachte datum, Aantal reutjes, Aantal teefjes, Status, Tekst.
- Delete confirmations use a second screen ("Weet u zeker dat u … wilt verwijderen? U kunt het 30 dagen terugzetten via de prullenbak.") — no JS confirm.
- Restoring a photo re-adds it to its original litter day (stored in trash meta: kind, slug, date, id).

- [ ] **Step 1: Failing tests:** create litter with external father name → litter page shows that name; delete photo → gone from day + in trash; restore → back on the same day; hide → public 404, admin list shows "(verborgen)".
- [ ] **Step 2–4:** FAIL → implement → PASS. **Step 5:** Commit `Beheer: nesten en prullenbak`.

### Task 13: Admin – Foto's toevoegen (bulk uploader)

**Files:** Modify `AdminController.php`; create `templates/admin/upload.php`, `public/assets/js/resize.js`, `public/assets/js/uploader.js`; extend tests; create `tests/e2e/smoke.mjs`

**Interfaces:**
- Routes: `GET /beheer/fotos` (form), `POST /beheer/fotos/upload` → JSON. Request: multipart `photo` (one file), `litter` slug, `date` YYYY-MM-DD, `csrf`. Responses: `200 {"ok":true,"id":..,"thumb":url}`; `401 {"error":"uitgelogd"}` when session gone; `400 {"error":"<Dutch message>"}` for CSRF/validation/ImageRejected.
- Form: litter select (non-hidden, current preselected), date input (default today) with live label underneath via `data-born` ("Dag 12"), big drop zone "Sleep hier uw foto's naartoe" + button "Foto's kiezen" (`multiple`, `accept="image/*"`).
- `resize.js`: `export async function resizeImage(file: File, max = 2400): Promise<Blob>` — uses `createImageBitmap(file, {imageOrientation:'from-image'})`, canvas → JPEG 0.9; on decode failure (e.g. HEIC unsupported) rejects with `'Deze foto kan niet gelezen worden (misschien een iPhone-foto). Zet hem eerst om naar JPG.'`.
- `uploader.js`: processes files sequentially; progress bar + text "17 van 30 foto's"; thumbnail appears per success; each failure retried up to 2 times with 1 s/3 s delay, then listed by file name with its message; on `401` stops and shows "U bent uitgelogd. Log opnieuw in; de foto's tot nu toe zijn bewaard."; at the end "✔ 28 foto's toegevoegd aan Dag 12" and button "Bekijk op de website" (link to litter page anchored to the day). Warns on `beforeunload` while uploading.

- [ ] **Step 1: Failing PHP tests:** upload endpoint stores photo under given date (`days[date]` contains id); without session → 401 JSON; bad CSRF → 400; non-image → 400 with `'Dit bestand is geen foto.'`.
- [ ] **Step 2: Failing e2e** `tests/e2e/smoke.mjs` (Playwright, starts `php -S` on a temp data dir with seeded password): log in, open Foto's toevoegen, set 5 generated JPEGs on the file input, wait for "✔ 5 foto's toegevoegd", open litter page, assert 5 more images in today's day, open lightbox and press ArrowRight; second scenario: delete session cookie after first file is uploaded (intercept route) → expect uitgelogd message.
- [ ] **Step 3:** Run `php tests/run.php Upload` and `node tests/e2e/smoke.mjs` → FAIL.
- [ ] **Step 4:** Implement endpoint + JS.
- [ ] **Step 5:** Run both → PASS. Commit `Beheer: foto's toevoegen`.

### Task 14: Backup, README, final verification

**Files:** Create `bin/backup.php`; modify `AdminController.php` (route `GET /beheer/backup`); create `README.md`; extend tests

**Interfaces:**
- `GET /beheer/backup`: streams a zip of `data_dir` excluding `backups/` and `state/`, filename `threeturnips-backup-YYYY-MM-DD.zip`. If `ZipArchive` missing → flash "Back-up maken is op deze server niet mogelijk; vraag uw helper."
- `php bin/backup.php [--texts-only]`: writes zip to `data/backups/`, keeps newest 8 (for weekly cron).
- README (Dutch): lokaal starten, wachtwoord instellen, hosting inrichten (document root `public/`, `data_dir` buiten web root, PHP ≥ 8.1 + GD, HTTPS/Let's Encrypt automatisch vernieuwen, Git-koppeling), cron-regel voor back-up, korte gebruikershandleiding voor het beheer met screenshots.

- [ ] **Step 1: Failing test:** backup zip contains `content/site.json` and a media file, not `state/ratelimit.json`.
- [ ] **Step 2–4:** FAIL → implement → PASS.
- [ ] **Step 5:** Full verification: `php tests/run.php` all PASS; `node tests/e2e/smoke.mjs` PASS; `php -l` on every PHP file; `grep -rn "http" public/assets templates` shows no external URLs; screenshot all public pages at 1280/390.
- [ ] **Step 6:** Commit `Back-up en handleiding`.
