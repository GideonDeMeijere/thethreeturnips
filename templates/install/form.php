<?php /** Installatiepagina: alleen zichtbaar zolang de site nog niet is ingesteld. */ ?>
<h1>Website installeren</h1>
<p class="lead">De website is nog niet ingesteld op deze hosting. Vul dit formulier één keer in; daarna verdwijnt deze pagina.</p>

<div class="panel">
  <h2>Controle van de hosting</h2>
  <ul class="install-checks">
    <?php foreach ($checks as [$ok, $text]): ?>
    <li class="<?= $ok === true ? 'ok' : ($ok === null ? 'warn' : 'bad') ?>"><span aria-hidden="true"><?= $ok === true ? '✓' : ($ok === null ? '!' : '✗') ?></span> <?= e($text) ?><?= $ok === false ? ' <strong>(nodig)</strong>' : '' ?></li>
    <?php endforeach ?>
  </ul>
</div>

<form method="post" action="/installeren" class="form" autocomplete="off">
  <fieldset>
    <legend>1. Installatiecode</legend>
    <p class="help">Om te bewijzen dat u de hosting beheert, staat er een code op de server. Open met het <strong>bestandsbeheer</strong> van uw hostingpaneel (of via FTP) het bestand <strong><?= e($codeFile) ?></strong> en neem de code over.</p>
    <label for="code">Installatiecode</label>
    <input id="code" name="code" required autocapitalize="characters" spellcheck="false" placeholder="XXXXX-XXXXX-XXXXX-XXXXX">
  </fieldset>

  <fieldset>
    <legend>2. Inloggen in het beheer</legend>
    <label for="user">Gebruikersnaam</label>
    <input id="user" name="user" value="<?= e($form['user']) ?>" required autocapitalize="none" autocomplete="username">
    <label for="pass">Wachtwoord (minstens 12 tekens)</label>
    <input id="pass" name="pass" type="password" required minlength="12" autocomplete="new-password">
    <label for="pass2">Wachtwoord nogmaals</label>
    <input id="pass2" name="pass2" type="password" required minlength="12" autocomplete="new-password">
  </fieldset>

  <fieldset>
    <legend>3. Webadres</legend>
    <label for="base_url">Webadres van de site</label>
    <input id="base_url" name="base_url" value="<?= e($form['base_url']) ?>" required inputmode="url" spellcheck="false">
    <label class="check"><input type="checkbox" name="force_https" value="1"<?= $form['force_https'] ? ' checked' : '' ?>> Altijd een beveiligde verbinding gebruiken (https)</label>
    <?php if (!$https): ?><p class="note">Deze pagina is nu niet beveiligd (geen https). Zet bij voorkeur eerst een certificaat aan in het hostingpaneel en open dan https://… opnieuw.</p><?php endif ?>
  </fieldset>

  <fieldset>
    <legend>4. Opslag</legend>
    <div class="choice-list">
      <label class="check"><input type="radio" name="storage" value="mysql"<?= $form['storage'] === 'mysql' ? ' checked' : '' ?>> <span><strong>MySQL-database</strong><br><span class="help">Teksten, honden, nesten en het beheeraccount staan in de database van de hosting. De foto's blijven in de map voor inhoud en foto's.</span></span></label>
      <label class="check"><input type="radio" name="storage" value="bestanden"<?= $form['storage'] === 'bestanden' ? ' checked' : '' ?>> <span><strong>Bestanden</strong><br><span class="help">Alles als bestanden op de server, zonder database.</span></span></label>
    </div>
    <div class="db-fields">
      <p class="help">Maak in het hostingpaneel een (lege) database met een eigen gebruiker en neem de gegevens hier over.</p>
      <label for="db_host">Databaseserver</label>
      <input id="db_host" name="db_host" value="<?= e($form['db_host']) ?>" spellcheck="false" autocapitalize="none">
      <label for="db_port">Poort</label>
      <input id="db_port" name="db_port" value="<?= e($form['db_port']) ?>" inputmode="numeric">
      <label for="db_name">Naam van de database</label>
      <input id="db_name" name="db_name" value="<?= e($form['db_name']) ?>" spellcheck="false" autocapitalize="none">
      <label for="db_user">Gebruikersnaam van de database</label>
      <input id="db_user" name="db_user" value="<?= e($form['db_user']) ?>" spellcheck="false" autocapitalize="none" autocomplete="off">
      <label for="db_pass">Wachtwoord van de database</label>
      <input id="db_pass" name="db_pass" type="password" autocomplete="new-password">
      <label for="db_prefix">Voorvoegsel voor de tabellen</label>
      <input id="db_prefix" name="db_prefix" value="<?= e($form['db_prefix']) ?>" spellcheck="false" autocapitalize="none">
    </div>
  </fieldset>

  <fieldset>
    <legend>5. Inhoud</legend>
    <div class="choice-list">
      <label class="check"><input type="radio" name="content" value="huidig"<?= $form['content'] !== 'leeg' ? ' checked' : '' ?>> <span><strong>Beginnen met de huidige inhoud</strong><br><span class="help">De honden, nesten, foto's en teksten van de testsite.</span></span></label>
      <label class="check"><input type="radio" name="content" value="leeg"<?= $form['content'] === 'leeg' ? ' checked' : '' ?>> <span><strong>Beginnen met een volledig lege site</strong><br><span class="help">Geen honden, nesten, foto's of teksten; alles vult u zelf in via het beheer.</span></span></label>
    </div>
    <p class="help">Staat er op deze hosting al inhoud (bijvoorbeeld na een herinstallatie), dan blijft die altijd staan.</p>
  </fieldset>

  <button class="btn big" type="submit">Website installeren</button>
</form>
