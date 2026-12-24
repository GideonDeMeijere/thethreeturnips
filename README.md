# Kennel Of The Three Turnip's – website

Website voor Kennel Of The Three Turnip's (dalmatiërs en whippets, vroeger ook bassets), met een
eenvoudig beheergedeelte op `/beheer`. Daar kan het stel zelf nesten aanmaken en elke dag foto's toevoegen.

- **Geen database en geen plug-ins.** Gewone PHP (8.1 of hoger) met de GD-extensie.
- **De inhoud staat niet in Git.** Teksten en foto's staan in een aparte map `data/`, dus een nieuwe versie van de code overschrijft nooit iets.
- **Veilig.** HTTPS, een beveiligde login (5 foute pogingen = 15 minuten blokkade), CSRF-bescherming, en foto's die opnieuw worden opgeslagen zonder EXIF/GPS. Er worden geen externe scripts of lettertypes geladen.

Gebruikershandleiding voor het beheer: [docs/handleiding.md](docs/handleiding.md).
Ontwerp en bouwplan: `docs/superpowers/`.

## Lokaal starten

```bash
cp config/config.example.php config/config.php
php bin/set-password.php oma          # kies een wachtwoord (min. 10 tekens)
php bin/seed-demo.php                 # optioneel: standaardinhoud uit seed/
php -S 127.0.0.1:8080 -t public public/index.php
```

Open daarna http://127.0.0.1:8080 voor de site en http://127.0.0.1:8080/beheer voor het beheer.

## Tests

De MySQL-tests draaien standaard op SQLite. Tegen een echte MySQL/MariaDB: zet `KENNEL_TEST_MYSQL_DSN` (bijv. `mysql:host=localhost;dbname=kennel_test`), `KENNEL_TEST_MYSQL_USER` en `KENNEL_TEST_MYSQL_PASS`.

```bash
php tests/run.php            # alle PHP-tests (zonder afhankelijkheden)
node tests/e2e/smoke.mjs     # browsertest: inloggen, foto's uploaden, lightbox (vereist Playwright)
```

## Op de hosting zetten

1. **PHP:** versie 8.1 of hoger, met de extensies `gd`, `fileinfo` en `zip`. `exif` is aanbevolen, zodat foto's rechtop blijven.
2. **Git-koppeling:** koppel deze repository (branch `main`) in het hostingpaneel.
3. **Documentroot:** laat de webroot van het domein wijzen naar de map **`public/`**. Kan dat niet, zie hieronder.
4. **Installeren:** open de website in de browser. Zolang hij nog niet is ingesteld, komt u vanzelf op **`/installeren`**:
   - Open met het bestandsbeheer van de hosting (of via FTP) het bestand `data/state/installatiecode.txt` en neem de code over. Zo kan alleen wie de hosting beheert de site installeren. Na 10 foute pogingen moet u een kwartier wachten.
   - Kies een gebruikersnaam en een wachtwoord (minstens 12 tekens) voor het beheer, het webadres en of de site altijd https gebruikt.
   - Kies de opslag: **MySQL** (aanbevolen als de hosting een database heeft) of **bestanden**. Maak voor MySQL eerst in het hostingpaneel een lege database met een eigen gebruiker. De site maakt zelf de tabellen `kennel_documents` (teksten, honden, nesten) en `kennel_users` (beheeraccount, wachtwoord alleen versleuteld). Foto's, de prullenbak, sessies en logboeken blijven in de map `data/`.
   - Kies **"Beginnen met de huidige inhoud"** (de honden, nesten, foto's en teksten uit `seed/`) of **"Beginnen met een volledig lege site"**.
   - De pagina schrijft `config/config.php` (staat niet in Git) en verdwijnt daarna. Kan de map `config/` niet worden beschreven, dan toont de pagina de tekst die u er zelf in zet.
   - Staat er al inhoud in de datamap, dan blijft die altijd staan.
4b. **Foto's:** die komen in `data/media`. Kan de website niet in `data/` schrijven (bijvoorbeeld op Plesk als die map er niet is), dan gebruikt hij vanzelf de map `uploads/`, die met Git wordt meegeleverd. Die map is niet rechtstreeks bereikbaar voor bezoekers.
5. **Bijwerken:** elke `git pull` van de hosting werkt de site bij. `config/config.php` en `data/` staan niet in Git en blijven dus staan. Gebruik nooit `git clean -x`: dat wist ook genegeerde bestanden, en daarmee de inhoud. Wilt u de inhoud buiten de Git-map, verander dan `data_dir` in `config/config.php` en verplaats de map `data/`.
   - Met MySQL staan de databasegegevens in `config/config.php` (alleen leesbaar voor de server, afgeschermd voor het web). Maak ook back-ups van de database via de hosting; de knop "Download back-up" in het beheer neemt de teksten uit de database mee.
   - Wachtwoord vergeten? Via SSH: `php bin/set-password.php <gebruikersnaam>` (werkt ook met MySQL). Of verwijder `config/config.php`; dan verschijnt de installatiepagina opnieuw (de inhoud blijft staan).
6. **HTTPS:** zet Let's Encrypt aan **met automatisch vernieuwen**. Het oude certificaat was verlopen.
7. **Back-up:** stel een wekelijkse cron-taak in (zie hieronder) en zorg dat de hosting zelf ook back-ups maakt van de `data_dir`.

Kan de documentroot niet naar `public/` wijzen? Dan moet de inhoud van `public/` in de webroot komen te staan en de rest erbuiten. Pas in dat geval in `public/index.php` het pad naar `src/bootstrap.php` aan. Komt toch de hele repository in de webroot terecht (bijvoorbeeld na uploaden via FTP), dan stuurt de `.htaccess` in de hoofdmap elk verzoek naar `public/`, en blokkeren `.htaccess`-bestanden daarnaast de mappen `src/`, `templates/`, `bin/`, `tests/`, `config/` en `docs/`. De site schrijft ook zelf een blokkerende `.htaccess` in de datamap. Dat werkt alleen op Apache; buiten de webroot is altijd veiliger.

Controleer ook `upload_max_filesize` (minstens 8M) en `memory_limit` (minstens 128M). Foto's worden in de browser al verkleind tot 1600px.

### Back-ups

- Het beheer heeft de knop **"Download back-up"**: een zip van alle teksten en foto's.
- Automatisch via cron, bijvoorbeeld elke zondag om 03:17. Dit bewaart de nieuwste 8 back-ups in `data/backups/`:

```
17 3 * * 0 php /pad/naar/site/bin/backup.php
```

Gebruik `--texts-only` voor een kleine back-up zonder foto's.

## Mappen

| Map | Inhoud |
|---|---|
| `public/` | Webroot: `index.php`, CSS, JS, lettertypes, afbeeldingen |
| `src/` | PHP-code (opslag, foto's, login, pagina's) |
| `templates/` | HTML-sjablonen (publiek en beheer) |
| `bin/` | Hulpscripts: wachtwoord, back-up, voorbeeldinhoud |
| `tests/` | Tests |
| `data/` | **Niet in Git.** Teksten (`content/`), foto's (`media/`), prullenbak, sessies |

## Licenties

De lettertypes Montserrat en Poppins vallen onder de SIL Open Font License (zie `public/assets/fonts/`).
Het NCDH-logo wordt met toestemming gebruikt, omdat de kennel lid is van de NCDH.

## Testsite op Cloudflare

Om de site te testen en te laten zien staat er een testsite op Cloudflare: **https://threeturnips-demo.7wstzfccrt.workers.dev**.
Daar draait de echte PHP-code van deze repository in de browser van de bezoeker (php-wasm, PHP 8.3 met GD).
Alles werkt: bladeren, inloggen in het beheer (`demo` / `demo-wachtwoord`), nesten en honden aanmaken,
foto's uploaden, prullenbak en back-up.

**Bewaren:** de gegevens staan op Cloudflare (een Durable Object met SQLite, `demo/worker/index.js`).
Iedereen ziet dezelfde testgegevens. Wijzigingen worden alleen bewaard als je in de balk bovenaan het
**testwachtwoord** invult (het GitHub-geheim `DEMO_WRITE_PASSWORD`); zonder dat wachtwoord kun je alles
proberen, maar blijft het alleen in je eigen venster. Met **Testgegevens wissen** begin je opnieuw met de
voorbeeldinhoud. Gebruik de testsite alleen voor testgegevens, niet voor de echte site.

- Bouwen: `cd demo && npm ci && node build.mjs ../build/demo`
- Lokaal testen: zet `DEMO_WRITE_PASSWORD="..."` in `.dev.vars` en start `demo/node_modules/.bin/wrangler dev` in de hoofdmap (na `npm ci` in `demo/`).
- Publiceren: `.github/workflows/demo.yml` bij elke push naar `main` (tests, bouwen, `wrangler deploy`).
  Nodig in GitHub: de geheimen `CLOUDFLARE_API_TOKEN`, `CLOUDFLARE_ACCOUNT_ID` en `DEMO_WRITE_PASSWORD`.
- Verschillen met de echte hosting: Argon2id ontbreekt in php-wasm (de testsite gebruikt bcrypt), de kopjes
  die inbedden verbieden worden weggelaten (de site draait daar in een kader), en de bescherming van het
  beheer is op de testsite het testwachtwoord van de opslag, niet de PHP-inlog.
- Naar de eigen hosting: de map `demo/`, `wrangler.jsonc` en de workflow horen alleen bij de testsite.
  Voor de hosting volg je de stappen hierboven; de PHP-code is dezelfde.

## Standaardinhoud

De map `seed/` bevat de inhoud van de testsite (honden, nesten, teksten en foto's), vastgelegd op 17 december 2026. Een lege testsite begint daarmee, en `php bin/seed-demo.php` zet hem in een lege datamap van de echte site. Bestaande inhoud wordt nooit overschreven.

**In MySQL:** dezelfde inhoud staat als SQL in `seed/kennel-mysql.sql` (de tabellen `kennel_documents` en `kennel_users`, zonder beheeraccount). Gecontroleerd op 23 december 2026: gelijk aan de testsite.
- Via de installatiepagina gaat het vanzelf: kies MySQL en "Beginnen met de huidige inhoud".
- Zelf importeren kan ook, bijvoorbeeld in phpMyAdmin: importeer `seed/kennel-mysql.sql` in de lege database en zet de map `seed/media` als `data/media` op de server. Open daarna de installatiepagina en kies MySQL met dezelfde database; de inhoud blijft staan en u kiest het beheeraccount.
- Opnieuw maken na een wijziging in `seed/`: `php bin/export-sql.php --seed > seed/kennel-mysql.sql`. Zonder `--seed` maakt het script een SQL-bestand van de inhoud van de site zelf.
