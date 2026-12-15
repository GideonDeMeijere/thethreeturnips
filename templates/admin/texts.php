<?php
use Kennel\Auth\Csrf;
use Kennel\Media\MediaStore;
?>
<p class="crumbs"><a href="/beheer">← Terug naar het begin</a></p>
<h1>Teksten</h1>
<p class="help">Een witregel begint een nieuwe alinea. **vet** maakt tekst vet. Een link: [tekst](https://www.voorbeeld.nl)</p>
<form method="post" action="/beheer/teksten" enctype="multipart/form-data" class="form">
  <?= Csrf::field() ?>
  <fieldset>
    <legend>Homepagina</legend>
    <label for="intro">Welkomsttekst</label>
    <textarea id="intro" name="intro" rows="7"><?= e($site['home']['intro']) ?></textarea>
    <label for="hero">Grote foto op de homepagina</label>
    <?php if ($site['home']['hero']): ?><img class="preview" src="<?= e(MediaStore::url('site', 'site', $site['home']['hero'], 's')) ?>" alt="Huidige grote foto"><?php endif ?>
    <input id="hero" name="hero" type="file" accept="image/*">
    <p class="hint">Kies alleen een foto als u de huidige wilt vervangen.</p>
  </fieldset>
  <fieldset>
    <legend>Over ons</legend>
    <label for="about">Tekst</label>
    <textarea id="about" name="about" rows="9"><?= e($site['about']['text']) ?></textarea>
    <label for="about_photos">Foto's toevoegen</label>
    <input id="about_photos" name="about_photos[]" type="file" accept="image/*" multiple>
  </fieldset>
  <fieldset>
    <legend>Contact</legend>
    <label for="phone">Telefoonnummer</label>
    <input id="phone" name="phone" value="<?= e($site['contact']['phone']) ?>" inputmode="tel">
    <label for="email">E-mailadres</label>
    <input id="email" name="email" type="email" value="<?= e($site['contact']['email']) ?>">
    <label for="place">Plaats</label>
    <input id="place" name="place" value="<?= e($site['contact']['place']) ?>">
    <label for="puppy_text">Tekst "Interesse in een pup?"</label>
    <textarea id="puppy_text" name="puppy_text" rows="5"><?= e($site['contact']['puppy_text']) ?></textarea>
  </fieldset>
  <button class="btn big" type="submit">Opslaan</button>
</form>
<?php if ($site['about']['photos']): ?>
<h2>Foto's bij Over ons</h2>
<div class="thumbs">
  <?php foreach ($site['about']['photos'] as $id): ?>
  <div class="thumb"><img src="<?= e(MediaStore::url('site', 'site', $id, 's')) ?>" alt="">
    <form method="post" action="/beheer/teksten/foto/<?= e($id) ?>/verwijder"><?= Csrf::field() ?><button class="btn small danger" type="submit">Verwijderen</button></form>
  </div>
  <?php endforeach ?>
</div>
<?php endif ?>
