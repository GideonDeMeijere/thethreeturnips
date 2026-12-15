# Ontwerp: nieuwe website Kennel Of The Three Turnips

Datum: 2026-12-15 · Status: goedgekeurd

## Waarom

Kennel Of The Three Turnips (thethreeturnips.nl) wordt gerund door een ouder stel (70+).
Ze fokken nu dalmatiërs en whippets, en vroeger ook bassets. De huidige site is
verouderd en ziet er niet goed uit. Het beveiligingscertificaat is verlopen, dus
bezoekers krijgen een waarschuwing of de site laadt helemaal niet.

Het belangrijkste doel is dat het stel **zelf, vanaf hun laptop**, zonder hulp:

- een nieuw nest kan aanmaken;
- elke dag veel foto's (tientallen tegelijk) bij dat nest kan zetten.

Daarnaast moet de site veilig zijn, er warm en professioneel uitzien en weinig
onderhoud vragen.

Voorbeeld voor de richting: vandezuidzijde.nl. Wat we overnemen: een pagina per
hond met gezondheidsuitslagen, een eigen pagina per nest en een rustige uitstraling.
Wat we bewust anders doen: geen menu van 20+ onderdelen, geen 4 kleine fotootjes
per nest maar grote galerijen per dag, en geen ongeordend fotoboek.

## Doelen

1. Een nest toevoegen en foto's van vandaag uploaden kost hooguit een paar minuten
   en een paar klikken, zonder dat ze iets technisch hoeven te begrijpen.
2. Bezoekers (vooral mensen die interesse hebben in een pup) zien direct het actuele
   nest, de ouderdieren met gezondheidsuitslagen en hoe ze contact opnemen.
3. Veilig: HTTPS, een goed beveiligde login en uploads die geen risico vormen.
4. Weinig onderhoud: geen database, geen plug-ins en geen externe diensten die
   bijgewerkt moeten worden.
5. De code staat op GitHub en komt via de Git-koppeling op hun eigen hosting.

## Wat het niet is (niet-doelen)

- Geen webshop, geen betalingen en geen online reserveringssysteem.
- Geen contactformulier in de eerste versie. Telefoon en e-mail staan duidelijk op
  de site. Een formulier trekt spam aan en vraagt extra beveiliging.
- Geen reacties of gastenboek.
- Geen meerdere gebruikers met verschillende rechten. Er is één beheerlogin
  (eventueel later een tweede voor de helper).

## Wat het zou laten mislukken (anti-doelen)

- Het stel durft het beheer niet te gebruiken of belt bij elke upload om hulp.
- Uploaden van 30 laptopfoto's loopt vast op limieten van de hosting.
- Foto's lekken de thuislocatie via GPS-gegevens in de foto (EXIF).
- De site wordt na een jaar weer "onveilig" omdat er iets bijgewerkt moest worden.
- Foto's van jaren gaan verloren omdat er geen back-up was.

## Gekozen aanpak en alternatieven

| | Aanpak | Afweging |
|---|---|---|
| **A (gekozen)** | Eigen PHP-site met een zelfgemaakt, minimaal beheerscherm. Inhoud in JSON-bestanden en foto's op de hosting. | De eenvoudigste bediening (alleen wat zij nodig hebben), geen database en geen updates van derden. Nadeel: de login- en uploadbeveiliging is maatwerk. |
| B | Kirby (CMS zonder database) | Bewezen en veilig paneel, maar algemener en drukker, en kost ongeveer €99 licentie. |
| C | WordPress | Bekend, maar vraagt continu updates van de kern, het thema en de plug-ins. Dat is precies de valkuil waardoor sites onveilig worden. |
| (eerder) | Cloudflare Pages + R2 | Valt af: ze hebben eigen hosting met een Git-koppeling en de site moet daar draaien. |

De keuze voor A is gemaakt door de opdrachtgever.

## Hoe het werkt

### Techniek

- PHP 8.1 of hoger, zonder framework en zonder externe Composer-pakketten.
  Er is dus niets om bij te werken.
- Beeldbewerking met de GD-extensie, die op vrijwel elke hosting beschikbaar is.
- Geen database. Alle inhoud staat in een map `data/`:
  - `data/content/site.json`: teksten voor Home, Over ons en Contact, plus de
    contactgegevens.
  - `data/content/dogs/<slug>.json`: per hond.
  - `data/content/litters/<slug>.json`: per nest.
  - `data/media/...`: foto's in twee formaten (zie Foto's).
- Bestanden worden weggeschreven via een tijdelijk bestand dat daarna wordt
  hernoemd (atomic write), met een bestandsvergrendeling (lock), zodat er nooit een
  half geschreven JSON-bestand ontstaat.
- `data/` staat **niet** in Git (staat in `.gitignore`). Git bevat alleen code,
  sjablonen en standaardafbeeldingen. Een deploy via Git raakt de inhoud en
  foto's dus nooit.
- Als de hosting het toestaat, staat `data/` buiten de publieke map. Anders staat
  hij erin, beschermd met `.htaccess`. Foto's worden dan geserveerd vanuit
  `data/media` waarbij PHP-uitvoering uitgeschakeld is. Dit bepalen we zodra we
  toegang tot de hosting hebben.
- Lokaal ontwikkelen kan met de ingebouwde server van PHP (`php -S`).

### Publieke site (Nederlands)

Het menu heeft maximaal zes onderdelen:

1. **Home**: een grote sfeerfoto, een korte welkomsttekst, een blok "Actueel nest"
   (met de nieuwste foto's en een link) en een korte introductie van beide rassen.
2. **Onze honden**: een overzicht in groepen: Dalmatiërs, Whippets en "Uit het
   verleden" (bassets en overleden honden). Per hond een pagina met foto's, de
   stamboomnaam, de roepnaam, de geboortedatum, de kleur en de
   gezondheidsuitslagen. Voor een dalmatiër is dat bijvoorbeeld de gehoortest,
   voor beide rassen HD/ED en eventueel DNA. Daaronder staat een vrij tekstveld
   en een fotogalerij.
3. **Nesten**: de actuele en verwachte nesten bovenaan, daaronder een archief per
   jaar. Bassetnesten zitten gewoon in het archief, met een ras-label.
4. **Nestpagina**: het ras, de ouders (met een link naar hun hondenpagina), de
   geboortedatum, het aantal reutjes en teefjes, een status (verwacht / geboren /
   alle pups geplaatst), een vrije tekst en dan de **fototijdlijn**: per dag een
   kop ("Dag 12 · 1 januari 2027"), de nieuwste dag bovenaan, met een
   fotogalerij per dag. Je kunt op elke foto klikken om hem vergroot te bekijken
   en door te bladeren, met toetsenbord en vegen.
5. **Over ons**: een vrije tekst met foto's.
6. **Contact**: telefoon, e-mail, plaats (zonder exact adres, tenzij ze dat
   willen) en een kort stukje "Interesse in een pup?".

Ontwerpregels:

- Warm, rustig en fotogericht. Het exacte kleurpalet en de lettertypes worden vóór
  het bouwen met een paar mockups gekozen.
- Lettertypes staan op de eigen server. Er worden geen Google Fonts of andere
  externe scripts geladen (privacy, AVG, en een snellere site).
- Volledig responsive, zodat de site ook goed werkt op telefoons van pupkopers.
- Foto's laden pas als je ernaartoe scrolt (lazy loading). Lange nestpagina's
  laden de dagen geleidelijk.
- Elke pagina heeft een nette titel, een beschrijving en een deelafbeelding,
  zodat een link in WhatsApp of Facebook er goed uitziet.

### Beheer (`/beheer`)

Uitgangspunt: hun eigen woorden, grote knoppen (minimaal 18px tekst), één taak per
scherm, en een duidelijke bevestiging na elke actie ("✔ 24 foto's toegevoegd aan
dag 12").

**Startscherm** met vier grote tegels:

1. **Foto's toevoegen**: het belangrijkste en meest gebruikte scherm.
   - Kies een nest. Het actuele nest staat al voorgeselecteerd.
   - Kies een dag. De standaard is vandaag, met eronder automatisch "Dag 12".
   - Sleep foto's in het vak of klik op "Foto's kiezen" en selecteer er meerdere.
   - De browser verkleint elke foto eerst tot maximaal 2400px. Daarna gaat hij
     **één voor één** naar de server, met een voortgangsbalk ("17 van 30").
     Daardoor lopen grote laptopfoto's niet vast op uploadlimieten van de hosting.
     Een mislukte foto wordt automatisch opnieuw geprobeerd en daarna duidelijk
     gemeld.
   - Tot slot staat er een knop "Bekijk op de website".
2. **Nesten**: een lijst met nesten en de knop "Nieuw nest".
   - Nieuw nest: kies het ras, kies de moeder en de vader uit hun honden of typ een
     naam (voor een externe dekreu), vul de geboortedatum in (of de verwachte
     datum), het aantal reutjes en teefjes, de status, een optionele nestnaam
     of thema en een tekst.
   - In een nest kun je per dag de foto's zien, foto's verwijderen, een omslagfoto
     kiezen en het hele nest verbergen.
3. **Honden**: een lijst, met toevoegen en aanpassen (dezelfde velden als op de
   hondenpagina), een profielfoto en een galerij. Je kunt een hond markeren als
   "Uit het verleden".
4. **Teksten**: Home, Over ons en Contact, in eenvoudige tekstvakken waar witregels
   nieuwe alinea's worden. Vet en links kunnen met een paar knoppen. Er is geen
   ingewikkelde editor.

Verwijderen gaat nooit direct. Verwijderde foto's en nesten gaan naar een
prullenbak, die je 30 dagen kunt terugzetten.

**Back-up:** in het beheer staat de knop "Download back-up" (een zip van `data/`).
Daarnaast maakt de site wekelijks automatisch een zip met alleen de teksten, als
de hosting cron-taken (geplande taken) ondersteunt. Hoe de foto's een back-up
krijgen (via de hosting of via de helper) bepalen we zodra er toegang tot de
hosting is.

### Foto's

- Bij elke upload maakt de server opnieuw een JPEG met GD in twee formaten:
  **groot** (lange zijde 1600px) en **klein** (400px, voor de overzichten).
  Het origineel wordt niet bewaard. Dat bespaart veel schijfruimte. *(Beslissing
  van de bouwer; we kunnen het origineel bewaren als ze dat willen en de hosting
  genoeg ruimte heeft.)*
- Doordat de foto opnieuw wordt opgeslagen, verdwijnen **alle EXIF-gegevens,
  inclusief GPS**. De draaiing van de foto (oriëntatie) wordt eerst toegepast,
  zodat de foto rechtop blijft.
- Toegestaan zijn JPEG, PNG, WebP en HEIC/HEIF. Bij HEIC zet de browser van de
  laptop de foto vooraf om. Lukt dat niet, dan krijgen ze een duidelijke melding.
- Bestandsnamen bepaalt de server zelf, met willekeurige namen. Een naam van de
  gebruiker wordt nooit gebruikt als pad.

### Beveiliging

- Overal HTTPS, met een doorverwijzing van http naar https en HSTS. Het
  certificaat moet via de hosting automatisch vernieuwd worden (Let's Encrypt).
  Dat controleren we bij de oplevering.
- Login met een gebruikersnaam en een wachtwoord. Het wachtwoord wordt versleuteld
  opgeslagen (`password_hash` met Argon2id of bcrypt) in een configuratiebestand
  buiten Git. Er is een script of eenmalige installatiepagina om het wachtwoord in
  te stellen.
- Na 5 foute pogingen per IP-adres is het inloggen 15 minuten geblokkeerd.
  Pogingen worden gelogd.
- De sessie loopt via een cookie met de instellingen `Secure`, `HttpOnly` en
  `SameSite=Strict`, en krijgt een nieuw sessie-id na het inloggen. Je blijft 30
  dagen ingelogd op de vertrouwde laptop, zodat ze niet steeds hoeven in te
  loggen. Er is een knop om uit te loggen.
- Elke beheeractie die iets wijzigt, heeft een CSRF-token (bescherming tegen
  nagemaakte verzoeken).
- Alle invoer wordt bij het tonen ge-escaped. Tekstopmaak gebeurt met een
  beperkte, eigen opmaak (vet, link, alinea), dus er komt nooit ruwe HTML
  binnen.
- Elke upload wordt gecontroleerd op werkelijke inhoud (`getimagesize` of
  `finfo`), met een maximale grootte en maximale afmetingen in pixels. Daarna
  wordt het bestand opnieuw opgeslagen (zie Foto's). In de mediamap kan geen PHP
  worden uitgevoerd.
- Beveiligingsheaders: een Content-Security-Policy die alleen bronnen van de eigen
  site toestaat, `X-Content-Type-Options`, `Referrer-Policy`, en
  `frame-ancestors 'none'`.
- Zoekmachines indexeren `/beheer` niet, en de mappen `data/`, `config/` en `src/`
  zijn niet via het web bereikbaar.

### Code en deploy

- Er komt een GitHub-repository. De `main`-branch is wat live staat.
- Deploy via de Git-koppeling van de hosting. Hoe dat precies werkt (pull bij een
  push, of handmatig) zoeken we uit zodra we toegang hebben.
- Een README beschrijft lokaal draaien, het instellen van het wachtwoord, de
  deploy en het maken van back-ups.
- Er zijn geautomatiseerde tests voor de kritieke onderdelen: de login en de
  blokkade, CSRF, uploadvalidatie en EXIF-verwijdering, het veilig wegschrijven van
  JSON, en de dagberekening.

## Besluiten van de opdrachtgever

- Naam: **Kennel Of The Three Turnips**.
- Alleen een Nederlandse site.
- Per nest één tekst, geen aparte kaartjes per pup.
- De code komt op GitHub onder het persoonlijke account van de opdrachtgever
  (het account dat aan Claude gekoppeld is).

## Randvoorwaarden en open punten

- **De hosting is nog onbekend:** de PHP-versie, of GD aanwezig is, of de
  documentroot gekozen kan worden, de uploadlimieten, cron en de werking van de
  Git-koppeling. Het ontwerp gaat uit van gangbare Nederlandse shared hosting en
  werkt zonder aanpassingen aan PHP-instellingen, dankzij het één-voor-één
  uploaden.
- **Inhoud:** de oude site is niet bereikbaar, dus teksten, hondengegevens en
  bestaande foto's moeten van het stel of van de helper komen. Tot die tijd vullen
  we de site met duidelijke voorbeeldinhoud.
- **Uitstraling:** kiezen we met mockups voordat de pagina's gebouwd worden.

## Overgelaten aan de bouwer

- De mapstructuur van de code, de routing en de sjablonen.
- De exacte velden in het JSON-formaat.
- Welke lightbox gebruikt wordt (zelf gebouwd of een kleine, lokaal opgeslagen
  bibliotheek zonder externe afhankelijkheden).
- De exacte grenswaarden: maximale uploadgrootte en pixellimieten.
