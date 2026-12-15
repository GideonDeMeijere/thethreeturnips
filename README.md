# Kennel Of The Three Turnips – website

Website voor Kennel Of The Three Turnips (dalmatiërs en whippets, vroeger ook bassets), met een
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
php bin/seed-demo.php                 # optioneel: voorbeeldinhoud
php -S 127.0.0.1:8080 -t public public/index.php
```

Open daarna http://127.0.0.1:8080 voor de site en http://127.0.0.1:8080/beheer voor het beheer.

## Tests

```bash
php tests/run.php            # alle PHP-tests (zonder afhankelijkheden)
node tests/e2e/smoke.mjs     # browsertest: inloggen, foto's uploaden, lightbox (vereist Playwright)
```

## Op de hosting zetten

1. **PHP:** versie 8.1 of hoger, met de extensies `gd`, `fileinfo` en `zip`. `exif` is aanbevolen, zodat foto's rechtop blijven.
2. **Git-koppeling:** koppel deze repository (branch `main`) in het hostingpaneel.
3. **Documentroot:** laat de webroot van het domein wijzen naar de map **`public/`**. Kan dat niet, zie hieronder.
4. **Configuratie:** maak op de server `config/config.php` aan (kopie van `config/config.example.php`):
   - `data_dir`: bij voorkeur een map **buiten** de webroot, bijvoorbeeld `/home/<account>/kennel-data`.
   - `base_url`: `https://www.thethreeturnips.nl`
   - `force_https`: `true`
5. **Wachtwoord:** stel het in via SSH met `php bin/set-password.php <gebruikersnaam>`. Is er geen SSH, maak de hash dan lokaal aan en zet hem in `config.php`.
6. **HTTPS:** zet Let's Encrypt aan **met automatisch vernieuwen**. Het oude certificaat was verlopen.
7. **Back-up:** stel een wekelijkse cron-taak in (zie hieronder) en zorg dat de hosting zelf ook back-ups maakt van de `data_dir`.

Kan de documentroot niet naar `public/` wijzen? Dan moet de inhoud van `public/` in de webroot komen te staan en de rest erbuiten. Pas in dat geval in `public/index.php` het pad naar `src/bootstrap.php` aan. Komt toch de hele repository in de webroot terecht, dan blokkeren `.htaccess`-bestanden de mappen `src/`, `templates/`, `bin/`, `tests/`, `config/` en `docs/`. De site schrijft ook zelf een blokkerende `.htaccess` in de datamap. Dat werkt alleen op Apache; buiten de webroot is altijd veiliger.

Controleer ook `upload_max_filesize` (minstens 8M) en `memory_limit` (minstens 128M). Foto's worden in de browser al verkleind tot 2400px.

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

## Online demo (Cloudflare)

Om de site te laten zien en te testen staat er een demo op Cloudflare: **https://threeturnips-demo.7wstzfccrt.workers.dev**.
Daar draait de echte PHP-code van deze repository in de browser van de bezoeker (php-wasm, PHP 8.3 met GD).
Alles werkt, ook inloggen (`demo` / `demo-wachtwoord`) en foto's uploaden, maar wat je verandert blijft alleen
in dat browservenster en is weg na herladen. Er worden dus nooit echte gegevens opgeslagen.

- Bouwen: `cd demo && npm ci && node build.mjs ../build/demo`
- Lokaal bekijken: serveer `build/demo` en stuur onbekende adressen naar `index.html` (zoals Cloudflare doet).
- Publiceren: `.github/workflows/demo.yml` bij elke push naar `main` (tests, bouwen, `wrangler deploy`).
  Nodig in GitHub: de geheimen `CLOUDFLARE_API_TOKEN` en `CLOUDFLARE_ACCOUNT_ID`.
- Verschillen met de echte hosting: Argon2id ontbreekt in php-wasm (de demo gebruikt bcrypt) en de kopjes die
  inbedden verbieden worden in de demo weggelaten, omdat de site daar in een kader draait.
