<?php
use Kennel\Auth\Csrf;
use Kennel\Controller\PublicController;
?>
<p class="crumbs"><a href="/beheer">← Terug naar het begin</a></p>
<h1>Foto's toevoegen</h1>
<?php if (!$litters): ?>
<div class="panel"><p class="lead">Maak eerst een nest aan.</p><a class="btn big" href="/beheer/nesten/nieuw">+ Nieuw nest</a></div>
<?php else: ?>
<form id="uploader" class="form" method="post" action="/beheer/fotos/upload" enctype="multipart/form-data">
  <?= Csrf::field() ?>
  <fieldset>
    <legend>1. Bij welk nest en welke dag?</legend>
    <label for="litter">Nest</label>
    <select id="litter" name="litter">
      <?php foreach ($litters as $l): ?>
      <option value="<?= e($l['slug']) ?>"<?= $l['slug'] === $chosen ? ' selected' : '' ?> data-born="<?= e((string) $l['born']) ?>"><?= e(PublicController::litterTitle($l)) ?><?= $l['hidden'] ? ' (verborgen)' : '' ?></option>
      <?php endforeach ?>
    </select>
    <p class="field-title">Welke datum krijgen de foto's?</p>
    <div class="choice-list">
      <label class="choice"><input type="radio" name="date_mode" value="foto" checked>
        <span><b>De datum waarop de foto is gemaakt</b><small>Die staat in de foto zelf. De site leest hem per foto uit.</small></span></label>
      <label class="choice"><input type="radio" name="date_mode" value="zelf">
        <span><b>Ik kies zelf een datum</b><small>Alle foto's van deze keer krijgen dezelfde dag.</small></span></label>
    </div>
    <label for="date" id="date-title">Datum als de foto geen datum heeft</label>
    <input id="date" name="date" type="date" value="<?= e($today) ?>" max="<?= e($today) ?>">
    <div class="day-label" id="day-label" aria-live="polite"></div>
  </fieldset>
  <fieldset>
    <legend>2. Kies de foto's</legend>
    <div class="dropzone" id="dropzone">
      <span>Sleep hier uw foto's naartoe</span>
      <span class="hint">of</span>
      <label class="btn big" for="photo">Foto's kiezen</label>
      <input id="photo" name="photo[]" type="file" accept="image/*" multiple hidden>
    </div>
    <noscript><p class="errors">Zet JavaScript aan in uw browser om foto's te kunnen uploaden.</p></noscript>
  </fieldset>
  <div id="progress-box" hidden>
    <div class="progress"><span id="progress-bar"></span></div>
    <p class="status-line" id="status-line" aria-live="polite"></p>
    <ul class="fail-list" id="fail-list"></ul>
    <p id="done-actions" hidden>
      <a class="btn green big" id="view-link" href="#" target="_blank" rel="noopener">Bekijk op de website</a>
      <button type="button" class="btn light big" id="more-btn">Nog meer foto's toevoegen</button>
    </p>
    <div class="thumbs" id="thumbs"></div>
  </div>
</form>
<?php endif ?>
