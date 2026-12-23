<?php
use Kennel\Auth\Csrf;
use Kennel\Media\MediaStore;
/** Eén tekst (of de contactgegevens) aanpassen. */
$value = function (string $path) use ($site): string {
    [$a, $b] = explode('.', $path);
    return (string) ($site[$a][$b] ?? '');
};
?>
<p class="crumbs"><a href="/beheer/teksten">← Terug naar de teksten</a></p>
<h1><?= e($p['title']) ?></h1>
<p><a href="<?= e($p['view']) ?>" target="_blank" rel="noopener">Bekijk op de website</a></p>
<p class="help">Een witregel begint een nieuwe alinea. **vet** maakt tekst vet. Een link: [tekst](https://www.voorbeeld.nl)<br>Een regel die begint met ## wordt een tussenkop. Regels die beginnen met * worden een opsomming.</p>
<form method="post" action="/beheer/teksten" class="form" data-autosave="ja">
  <?= Csrf::field() ?>
  <input type="hidden" name="terug" value="<?= e($part) ?>">
  <fieldset>
    <legend><?= e($p['title']) ?></legend>
    <?php foreach ($p['fields'] as [$name, $label, $path, $rows]): ?>
    <label for="<?= e($name) ?>"><?= e($label) ?></label>
    <?php if ($rows === 0): ?>
    <input id="<?= e($name) ?>" name="<?= e($name) ?>" value="<?= e($value($path)) ?>"<?= $name === 'email' ? ' type="email"' : ($name === 'phone' ? ' inputmode="tel"' : ($name === 'postcode' ? ' class="short" autocomplete="off"' : '')) ?>>
    <?php else: ?>
    <?php if (str_starts_with($name, 'info_') && $value($path) === ''): ?><p class="hint">Nog leeg: op de website staat dan „Hier komt binnenkort meer informatie”.</p><?php endif ?>
    <textarea id="<?= e($name) ?>" name="<?= e($name) ?>" rows="<?= (int) $rows ?>"><?= e($value($path)) ?></textarea>
    <?php endif ?>
    <?php endforeach ?>
  </fieldset>
  <button class="btn big save" type="submit">Opslaan</button>
</form>
<?php if (!empty($p['photos'])): ?>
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
<?php endif ?>
