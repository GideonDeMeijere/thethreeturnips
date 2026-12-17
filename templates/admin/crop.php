<?php
use Kennel\Auth\Csrf;
use Kennel\Controller\AdminCropController;
?>
<p class="crumbs"><a href="<?= e($back) ?>">← Terug zonder bijsnijden</a></p>
<h1>Foto bijsnijden</h1>
<p class="lead"><?= e($what) ?></p>
<?php if ($error): ?><div class="errors" role="alert"><?= e($error) ?></div><?php endif ?>
<p class="help">Sleep het kader naar wat u in beeld wilt hebben. Trek aan een hoek om het kader groter of kleiner te maken.
Alles buiten het kader wordt weggesneden. <strong>Dat kan daarna niet meer terug.</strong></p>
<noscript><p class="errors">Zet JavaScript aan in uw browser om foto's te kunnen bijsnijden.</p></noscript>
<form method="post" action="<?= e($action) ?>" class="crop-form" id="crop-form">
  <?= Csrf::field() ?>
  <fieldset class="ratios">
    <legend>Vorm van het kader</legend>
    <?php foreach (AdminCropController::RATIOS as $value => $label): ?>
    <label><input type="radio" name="ratio" value="<?= e($value) ?>"<?= $value === $ratio ? ' checked' : '' ?>> <?= e($label) ?></label>
    <?php endforeach ?>
  </fieldset>
  <div class="crop" id="crop">
    <img id="crop-img" src="<?= e($src) ?>" alt="De foto die u bijsnijdt" draggable="false">
    <div class="crop-box" id="crop-box" tabindex="0" role="group"
         aria-label="Uitsnede. Verschuif met de pijltjestoetsen; met Shift en de pijltjestoetsen maakt u hem groter of kleiner.">
      <span class="h nw" data-h="nw"></span><span class="h ne" data-h="ne"></span>
      <span class="h sw" data-h="sw"></span><span class="h se" data-h="se"></span>
    </div>
  </div>
  <input type="hidden" name="x" id="crop-x" value="0">
  <input type="hidden" name="y" id="crop-y" value="0">
  <input type="hidden" name="w" id="crop-w" value="1">
  <input type="hidden" name="h" id="crop-h" value="1">
  <p class="actions">
    <button class="btn big" type="submit">Bijsnijden en opslaan</button>
    <a class="btn light" href="<?= e($back) ?>">Annuleren</a>
  </p>
</form>
