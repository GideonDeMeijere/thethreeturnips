<?php
use Kennel\Content\Breeds;
use Kennel\Media\MediaStore;
// Zelfde indeling als "Onze honden" op de website.
$groups = ['dalmatier' => ['Dalmatiërs', []], 'whippet' => ['Whippets', []], 'verleden' => ['Uit het verleden', []]];
foreach ($dogs as $d) {
    $key = $d['past'] || !isset($groups[$d['breed']]) ? 'verleden' : $d['breed'];
    $groups[$key][1][] = $d;
}
?>
<p class="crumbs"><a href="/beheer">← Terug naar het begin</a></p>
<h1>Honden</h1>
<?php foreach ($groups as $key => [$title, $list]): if ($key === 'verleden' && !$list) continue; ?>
<section class="dog-group">
  <div class="group-head">
    <h2><?= e($title) ?> <span class="count">(<?= count($list) ?>)</span></h2>
    <?php if ($key !== 'verleden'): ?><a class="btn" href="/beheer/honden/nieuw?ras=<?= $key ?>">+ Nieuwe <?= $key === 'dalmatier' ? 'dalmatiër' : 'whippet' ?> toevoegen</a><?php endif ?>
  </div>
  <?php if (!$list): ?><p class="help">Nog geen <?= e(strtolower($title)) ?>.</p><?php endif ?>
  <ul class="list">
    <?php foreach ($list as $d): $pic = $d['profile_photo'] ?? $d['photos'][0] ?? null; ?>
    <li>
      <div class="dog-row"><img class="dog-thumb" src="<?= e($pic ? MediaStore::url('dogs', $d['slug'], $pic, 's') : '/assets/img/cards/honden.svg') ?>" alt="" loading="lazy" width="64" height="64">
      <div><div class="name"><?= e($d['call_name']) ?></div>
        <div class="meta"><?= $key === 'verleden' ? e(Breeds::label($d['breed'])) . ' · ' : '' ?><?= count($d['photos']) ?> foto<?= count($d['photos']) === 1 ? '' : "'s" ?></div></div></div>
      <div class="actions"><a class="btn" href="/beheer/honden/<?= e($d['slug']) ?>">Aanpassen</a></div>
    </li>
    <?php endforeach ?>
  </ul>
</section>
<?php endforeach ?>
