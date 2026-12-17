<?php
use Kennel\Content\Breeds;
use Kennel\Controller\PublicController;
use Kennel\Media\MediaStore;
use Kennel\Util\Dates;
/** @var array $l @var \Kennel\App $app */
$cover = $l['cover'] ?? ($app->litters()->latestPhotos($l, 1)[0] ?? null);
$d = $l['born'] ?? $l['expected'];
?>
<a class="dog-card" href="/nesten/<?= e($l['slug']) ?>"><div class="card-img"><img src="<?= e($cover ? MediaStore::url('litters', $l['slug'], $cover, 'l') : '/assets/img/cards/nesten.svg') ?>" alt="" loading="lazy"></div><div class="card-txt"><h3><?= e(PublicController::litterTitle($l)) ?></h3><p><?= $l['born'] ? 'Geboren ' : 'Verwacht rond ' ?><?= e($d ? Dates::dutch($d) : '') ?></p><span class="tag"><?= e(Breeds::label($l['breed'])) ?> · <?= e(Breeds::STATUSES[$l['status']]) ?></span></div></a>
