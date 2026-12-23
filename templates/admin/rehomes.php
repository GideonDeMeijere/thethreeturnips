<?php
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
<p class="help">Honden die via ons een nieuw thuis zoeken. Ze staan op de website onder Over ons › Herplaatsers. Heeft een hond een thuis gevonden, zet dan bij de hond het vinkje „Heeft een nieuw thuis gevonden”. De tekst boven aan die pagina past u aan bij <a href="/beheer/teksten#herplaatsers">Teksten</a>.</p>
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
