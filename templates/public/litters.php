<?php
use Kennel\Content\Breeds;
use Kennel\Controller\PublicController;
use Kennel\Media\MediaStore;
use Kennel\Util\Dates;
$card = function (array $l) use ($app) {
  $cover = $l['cover'] ?? ($app->litters()->latestPhotos($l, 1)[0] ?? null);
  $d = $l['born'] ?? $l['expected'];
  return '<a class="dog-card" href="/nesten/' . e($l['slug']) . '"><div class="card-img"><img src="' . e($cover ? MediaStore::url('litters', $l['slug'], $cover, 'l') : '/assets/img/placeholder.svg') . '" alt="" loading="lazy"></div>'
    . '<div class="card-txt"><h3>' . e(PublicController::litterTitle($l)) . '</h3><p>' . ($l['born'] ? 'Geboren ' : 'Verwacht rond ') . e($d ? Dates::dutch($d) : '') . '</p>'
    . '<span class="tag">' . e(Breeds::label($l['breed'])) . ' · ' . e(Breeds::STATUSES[$l['status']]) . '</span></div></a>';
};
?>
<section class="block">
  <div class="wrap">
    <h1>Nesten</h1><div class="bar"></div>
    <?php if ($current): ?>
    <h2 class="group">Actueel</h2>
    <div class="dog-grid"><?php foreach ($current as $l) echo $card($l); ?></div>
    <?php else: ?>
    <p>Op dit moment is er geen nest. Neem gerust <a href="/contact">contact</a> met ons op als u interesse heeft in een pup.</p>
    <?php endif ?>
    <?php if ($archive): ?>
    <h2 class="group">Eerdere nesten</h2>
    <?php foreach ($archive as $year => $ls): ?>
    <h3 class="year"><?= (int) $year ?></h3>
    <div class="dog-grid"><?php foreach ($ls as $l) echo $card($l); ?></div>
    <?php endforeach ?>
    <?php endif ?>
  </div>
</section>
