<?php
use Kennel\Content\Breeds;
use Kennel\Controller\PublicController;
use Kennel\Media\MediaStore;
use Kennel\Util\Dates;
use Kennel\View\Markup;
$img = $dog['profile_photo'] ?? ($dog['photos'][0] ?? null);
$health = array_values(array_filter($dog['health'], fn($h) => $h['value'] !== ''));
$gallery = array_values(array_filter($dog['photos'], fn($id) => $id !== $img));
?>
<section class="block">
  <div class="wrap">
    <p class="crumbs"><a href="/honden">Onze honden</a><?php if (($bp = array_search($dog['breed'], \Kennel\Content\Breeds::PAGES, true)) !== false && !$dog['past']): ?> › <a href="/honden/<?= $bp ?>"><?= e(\Kennel\Content\Breeds::PLURAL[$dog['breed']]) ?></a><?php endif ?> › <?= e($dog['call_name']) ?></p>
    <div class="profile">
      <div class="profile-img">
        <?php if ($img): ?><a href="<?= e(MediaStore::url('dogs', $dog['slug'], $img, 'l')) ?>" data-lightbox="dog"><img src="<?= e(MediaStore::url('dogs', $dog['slug'], $img, 'l')) ?>" alt="<?= e($dog['call_name']) ?>"></a>
        <?php else: ?><img src="/assets/img/placeholder.svg" alt=""><?php endif ?>
      </div>
      <div>
        <h1><?= e($dog['call_name']) ?></h1>
        <?php if ($dog['registered_name'] !== ''): ?><p class="sub"><?= e($dog['registered_name']) ?></p><?php endif ?>
        <div class="bar"></div>
        <table class="data">
          <tr><th>Ras</th><td><?= e(Breeds::label($dog['breed'])) ?></td></tr>
          <tr><th>Geslacht</th><td><?= e(Breeds::SEXES[$dog['sex']] ?? '') ?></td></tr>
          <?php if ($dog['born']): ?><tr><th>Geboren</th><td><?= e(Dates::dutch($dog['born'])) ?></td></tr><?php endif ?>
          <?php if ($dog['color'] !== ''): ?><tr><th>Kleur</th><td><?= e($dog['color']) ?></td></tr><?php endif ?>
        </table>
        <?php if ($health): ?>
        <h2 class="small">Gezondheid</h2>
        <table class="data">
          <?php foreach ($health as $h): ?><tr><th><?= e($h['label']) ?></th><td><?= e($h['value']) ?></td></tr><?php endforeach ?>
        </table>
        <?php endif ?>
      </div>
    </div>
    <?php if ($dog['text'] !== ''): ?><div class="prose wide"><?= Markup::toHtml($dog['text']) ?></div><?php endif ?>
    <?php if ($gallery): ?>
    <h2>Foto's</h2>
    <?= $view->partial('public/_grid', ['kind' => 'dogs', 'slug' => $dog['slug'], 'ids' => $gallery, 'group' => 'dog', 'alt' => $dog['call_name']]) ?>
    <?php endif ?>
    <?php if ($litters): ?>
    <h2>Nesten</h2>
    <ul class="list"><?php foreach ($litters as $l): ?><li><a href="/nesten/<?= e($l['slug']) ?>"><?= e(PublicController::litterTitle($l)) ?></a></li><?php endforeach ?></ul>
    <?php endif ?>
  </div>
</section>
