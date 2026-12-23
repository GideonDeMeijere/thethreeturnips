<?php
use Kennel\Auth\Csrf;
use Kennel\Content\InfoPages;
use Kennel\Media\MediaStore;
?>
<p class="crumbs"><a href="/beheer">← Terug naar het begin</a></p>
<h1>Teksten</h1>
<p class="help">Een witregel begint een nieuwe alinea. **vet** maakt tekst vet. Een link: [tekst](https://www.voorbeeld.nl)<br>Een regel die begint met ## wordt een tussenkop. Regels die beginnen met * worden een opsomming.</p>
<form method="post" action="/beheer/teksten" class="form" data-autosave="ja">
  <?= Csrf::field() ?>
  <fieldset>
    <legend>Homepagina</legend>
    <label for="intro">Welkomsttekst</label>
    <textarea id="intro" name="intro" rows="7"><?= e($site['home']['intro']) ?></textarea>
  </fieldset>
  <fieldset>
    <legend>Over ons</legend>
    <label for="about">Tekst</label>
    <textarea id="about" name="about" rows="9"><?= e($site['about']['text']) ?></textarea>
  </fieldset>
  <p class="hint">De tekst van de pagina Herplaatsers past u aan bij <a href="/beheer/herplaatsers">Herplaatsers</a>, samen met de honden.</p>
  <?php foreach (InfoPages::SECTIONS as $section => $sec): ?>
  <fieldset id="<?= $section ?>">
    <legend><?= e($sec['title']) ?></legend>
    <?php foreach (InfoPages::texts() as $key => $page): if (!str_starts_with($page['url'], "/$section/")) continue;
      // Naam zoals in het menu, bijv. "Dalmatiër › HD (heupdysplasie)".
      $name = implode(' › ', array_merge(array_slice(array_values($page['trail']), 1), [$page['long']])); ?>
    <label for="info_<?= $key ?>"><?= e($name) ?></label>
    <?php if ($site['info'][$key] === ''): ?><p class="hint">Nog leeg: op de website staat dan „Hier komt binnenkort meer informatie”.</p><?php endif ?>
    <textarea id="info_<?= $key ?>" name="info_<?= $key ?>" rows="10"><?= e($site['info'][$key]) ?></textarea>
    <?php endforeach ?>
  </fieldset>
  <?php endforeach ?>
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
  <button class="btn big save" type="submit">Opslaan</button>
</form>
<h2>Foto's bij Over ons</h2>
<form method="post" action="/beheer/teksten/fotos" enctype="multipart/form-data" class="panel" data-upload="/beheer/teksten/fotos">
  <?= Csrf::field() ?>
  <label for="about_photos">Foto's kiezen (u kunt er meerdere tegelijk kiezen)</label>
  <input id="about_photos" name="photo[]" type="file" accept="image/*" multiple>
  <button class="btn" type="submit">Foto's toevoegen</button>
  <p class="upload-status" aria-live="polite"></p>
</form>
<?php if ($site['about']['photos']): ?>
<div class="thumbs">
  <?php foreach ($site['about']['photos'] as $id): ?>
  <div class="thumb"><img src="<?= e(MediaStore::url('site', 'site', $id, 's')) ?>" alt="">
    <a class="btn small light" href="/beheer/bijsnijden/site/site/<?= e($id) ?>">Bijsnijden</a>
    <form method="post" action="/beheer/teksten/foto/<?= e($id) ?>/verwijder"><?= Csrf::field() ?><button class="btn small danger" type="submit">Verwijderen</button></form>
  </div>
  <?php endforeach ?>
</div>
<?php endif ?>
