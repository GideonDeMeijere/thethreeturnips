<?php
use Kennel\Auth\Csrf;
use Kennel\Content\Breeds;
use Kennel\Media\MediaStore;
// Zelfde indeling als op de website: eerst wie nog een thuis zoekt, daarna wie al geplaatst is.
$groups = ['zoekt' => ['Zoekt een nieuw thuis', []], 'geplaatst' => ['Nieuw thuis gevonden', []]];
foreach ($dogs as $d) {
    $groups[$d['past'] ? 'geplaatst' : 'zoekt'][1][] = $d;
}
?>
<p class="crumbs"><a href="/beheer">← Terug naar het begin</a></p>
<h1>Herplaatsers</h1>
<p class="help">Honden die via ons een nieuw thuis zoeken. Ze staan op de website onder Over ons › Herplaatsers (<a href="/over-ons/herplaatsers" target="_blank" rel="noopener">bekijk de pagina</a>). Heeft een hond een thuis gevonden, zet dan bij de hond het vinkje „Heeft een nieuw thuis gevonden”.</p>
<form method="post" action="/beheer/herplaatsers/tekst" class="form" data-autosave="ja">
  <?= Csrf::field() ?>
  <fieldset>
    <legend>Tekst boven aan de pagina</legend>
    <p class="hint">Een witregel begint een nieuwe alinea. Een link: [tekst](https://www.voorbeeld.nl)</p>
    <textarea id="rehome_text" name="rehome_text" rows="6" aria-label="Tekst boven aan de pagina Herplaatsers"><?= e($text) ?></textarea>
  </fieldset>
  <button class="btn big save" type="submit">Tekst opslaan</button>
</form>
<?php foreach ($groups as $key => [$title, $list]): if ($key === 'geplaatst' && !$list) continue; ?>
<section class="dog-group">
  <div class="group-head">
    <h2><?= e($title) ?> <span class="count">(<?= count($list) ?>)</span></h2>
    <?php if ($key === 'zoekt'): ?><a class="btn" href="/beheer/honden/nieuw?soort=herplaatser">+ Nieuwe herplaatser toevoegen</a><?php endif ?>
  </div>
  <?php if (!$list): ?><p class="help">Er zoekt nu geen hond een nieuw thuis.</p><?php endif ?>
  <ul class="list">
    <?php foreach ($list as $d): $pic = $d['profile_photo'] ?? $d['photos'][0] ?? null; ?>
    <li>
      <div class="dog-row"><img class="dog-thumb" src="<?= e($pic ? MediaStore::url('dogs', $d['slug'], $pic, 's') : '/assets/img/cards/honden.svg') ?>" alt="" loading="lazy" width="64" height="64">
      <div><div class="name"><?= e($d['call_name']) ?></div>
        <div class="meta"><?= e(Breeds::label($d['breed'])) ?> · <?= e(Breeds::SEXES[$d['sex']] ?? '') ?> · <?= count($d['photos']) ?> foto<?= count($d['photos']) === 1 ? '' : "'s" ?></div></div></div>
      <div class="actions"><a class="btn" href="/beheer/honden/<?= e($d['slug']) ?>">Aanpassen</a></div>
    </li>
    <?php endforeach ?>
  </ul>
</section>
<?php endforeach ?>
