<?php
use Kennel\Auth\Csrf;
use Kennel\Content\Breeds;
use Kennel\Content\DogRepo;
use Kennel\Media\MediaStore;
$action = $dog ? '/beheer/honden/' . $dog['slug'] : '/beheer/honden/nieuw';
$health = $v['health'] ?? [];
while (count($health) < 5) { $health[] = ['label' => '', 'value' => '']; }
// Eigen honden zijn altijd teven: de kennelnaam staat vast achter het vak.
$regName = DogRepo::ownPart($v['registered_name'] ?? '');
?>
<p class="crumbs"><a href="/beheer/honden">← Terug naar de honden</a></p>
<h1><?= $dog ? e($dog['call_name']) : 'Nieuwe hond' ?></h1>
<?php if ($dog): ?><p><a href="/honden/<?= e($dog['slug']) ?>" target="_blank" rel="noopener">Bekijk op de website</a></p><?php endif ?>
<form method="post" action="<?= e($action) ?>" class="form" data-autosave="<?= $dog ? 'ja' : 'nieuw' ?>">
  <?= Csrf::field() ?>
  <fieldset>
    <legend>Gegevens</legend>
    <label for="call_name">Roepnaam</label>
    <input id="call_name" name="call_name" value="<?= e($v['call_name'] ?? '') ?>" required>
    <label for="registered_name">Stamboomnaam (optioneel)</label>
    <p class="hint">U vult alleen het eerste deel in. „<?= e(DogRepo::KENNEL_SUFFIX) ?>” zet de site er zelf achter.</p>
    <div class="name-row">
      <input id="registered_name" name="registered_name" value="<?= e($regName) ?>">
      <span class="suffix"><?= e(DogRepo::KENNEL_SUFFIX) ?></span>
    </div>
    <label>Ras</label>
    <div class="radio-row">
      <?php foreach (Breeds::choices($v['breed'] ?? null) as $k => $label): ?><label><input type="radio" name="breed" value="<?= $k ?>"<?= ($v['breed'] ?? '') === $k ? ' checked' : '' ?>> <?= e($label) ?></label><?php endforeach ?>
    </div>
    <label for="born">Geboortedatum (optioneel)</label>
    <input id="born" name="born" type="date" value="<?= e($v['born'] ?? '') ?>">
    <label for="color">Kleur (optioneel)</label>
    <input id="color" name="color" value="<?= e($v['color'] ?? '') ?>">
    <div class="check"><label><input type="checkbox" name="past" value="1"<?= !empty($v['past']) ? ' checked' : '' ?>> Uit het verleden (overleden of niet meer bij ons)</label></div>
  </fieldset>
  <fieldset>
    <legend>Gezondheid</legend>
    <p class="hint">Links wat er getest is, rechts de uitslag. Lege regels worden niet getoond.</p>
    <?php foreach ($health as $h): ?>
    <div class="health-row">
      <input name="health_label[]" value="<?= e($h['label']) ?>" aria-label="Onderzoek" placeholder="Bijv. HD">
      <input name="health_value[]" value="<?= e($h['value']) ?>" aria-label="Uitslag" placeholder="Bijv. A">
    </div>
    <?php endforeach ?>
  </fieldset>
  <fieldset>
    <legend id="omschrijving"><?= $dog ? 'Omschrijving van ' . e($dog['call_name']) : 'Omschrijving' ?></legend>
    <p class="hint">Deze tekst staat op de pagina van de hond op de website (optioneel). Een witregel begint een nieuwe alinea.</p>
    <textarea name="text" rows="6" aria-label="Omschrijving van de hond"><?= e($v['text'] ?? '') ?></textarea>
  </fieldset>
  <button class="btn big save" type="submit">Opslaan</button>
</form>

<?php if ($dog): ?>
<h2 id="nesten">Nesten van <?= e($dog['call_name']) ?></h2>
<p class="hint">Een gekoppeld nest staat op de pagina van <?= e($dog['call_name']) ?> op de website, en <?= e($dog['call_name']) ?> staat bij dat nest als moeder.</p>
<?php if ($linked): ?>
<ul class="list">
  <?php foreach ($linked as $l): ?>
  <li>
    <div><div class="name"><?= e(\Kennel\Controller\PublicController::litterTitle($l)) ?></div></div>
    <div class="actions">
      <a class="btn light" href="/beheer/nesten/<?= e($l['slug']) ?>">Nest aanpassen</a>
      <form method="post" action="/beheer/honden/<?= e($dog['slug']) ?>/nest/<?= e($l['slug']) ?>/los" class="inline"><?= Csrf::field() ?><button class="btn light" type="submit">Loskoppelen</button></form>
    </div>
  </li>
  <?php endforeach ?>
</ul>
<?php else: ?><p>Er is nog geen nest gekoppeld.</p><?php endif ?>
<?php if ($others): ?>
<form method="post" action="/beheer/honden/<?= e($dog['slug']) ?>/nest" class="panel">
  <?= Csrf::field() ?>
  <label for="litter">Nest koppelen</label>
  <select id="litter" name="litter">
    <?php foreach ($others as $l): ?><option value="<?= e($l['slug']) ?>"><?= e(\Kennel\Controller\PublicController::litterTitle($l)) ?><?= $l['mother']['name'] !== '' ? ' – moeder nu: ' . e($l['mother']['name']) : '' ?></option><?php endforeach ?>
  </select>
  <p class="hint">Na koppelen is <?= e($dog['call_name']) ?> de moeder van dat nest.</p>
  <button class="btn" type="submit">Koppelen</button>
</form>
<?php endif ?>
<h2 id="fotos">Foto's van <?= e($dog['call_name']) ?></h2>
<p class="help">De <strong>profielfoto</strong> (groene rand) staat op de kaart van <?= e($dog['call_name']) ?> en bovenaan haar pagina. Kiest u er zelf geen, dan neemt de site de eerste foto.</p>
<form method="post" action="/beheer/honden/<?= e($dog['slug']) ?>/foto" enctype="multipart/form-data" class="panel" data-upload="/beheer/honden/<?= e($dog['slug']) ?>/foto">
  <?= Csrf::field() ?>
  <label for="photo">Foto's kiezen (u kunt er meerdere tegelijk kiezen)</label>
  <input id="photo" name="photo[]" type="file" accept="image/*" multiple>
  <button class="btn" type="submit">Foto's toevoegen</button>
  <p class="upload-status" aria-live="polite"></p>
</form>
<div class="thumbs">
  <?php foreach ($dog['photos'] as $id): $isProfile = ($dog['profile_photo'] ?? ($dog['photos'][0] ?? null)) === $id; ?>
  <div class="thumb<?= $isProfile ? ' cover' : '' ?>">
    <img src="<?= e(MediaStore::url('dogs', $dog['slug'], $id, 's')) ?>" alt="" loading="lazy">
    <?php if ($isProfile): ?><span class="badge">✔ Profielfoto<?= $dog['profile_photo'] === null ? ' (eerste foto)' : '' ?></span><?php else: ?>
    <form method="post" action="/beheer/honden/<?= e($dog['slug']) ?>/foto/<?= e($id) ?>/profiel"><?= Csrf::field() ?><button class="btn small light" type="submit">Maak profielfoto</button></form>
    <?php endif ?>
    <a class="btn small light" href="/beheer/bijsnijden/dogs/<?= e($dog['slug']) ?>/<?= e($id) ?>">Bijsnijden</a>
    <form method="post" action="/beheer/honden/<?= e($dog['slug']) ?>/foto/<?= e($id) ?>/verwijder"><?= Csrf::field() ?><button class="btn small danger-light" type="submit">Verwijderen</button></form>
  </div>
  <?php endforeach ?>
</div>
<h2>Hond verwijderen</h2>
<p><a class="btn danger" href="/beheer/honden/<?= e($dog['slug']) ?>/verwijder">Deze hond verwijderen…</a></p>
<?php endif ?>
