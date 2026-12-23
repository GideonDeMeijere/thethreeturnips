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
    <?php if ($dog['rehome']): ?>
    <p class="crumbs"><a href="/over-ons">Over ons</a> › <a href="/over-ons/herplaatsers">Herplaatsers</a> › <?= e($dog['call_name']) ?></p>
    <?php else: ?>
    <p class="crumbs"><a href="/honden">Onze honden</a><?php if (($bp = array_search($dog['breed'], \Kennel\Content\Breeds::PAGES, true)) !== false && !$dog['past']): ?> › <a href="/honden/<?= $bp ?>"><?= e(\Kennel\Content\Breeds::PLURAL[$dog['breed']]) ?></a><?php endif ?> › <?= e($dog['call_name']) ?></p>
    <?php endif ?>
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
          <?php if ($dog['rehome']): ?><tr><th>Reu of teef</th><td><?= e(Breeds::SEXES[$dog['sex']] ?? '') ?></td></tr>
          <tr><th>Status</th><td><?= $dog['past'] ? 'Heeft een nieuw thuis gevonden' : 'Zoekt een nieuw thuis' ?></td></tr><?php endif ?>
          <?php if ($dog['born']): ?><tr><th>Geboren</th><td><?= e(Dates::dutch($dog['born'])) ?></td></tr><?php endif ?>
          <?php if ($dog['color'] !== ''): ?><tr><th>Kleur</th><td><?= e($dog['color']) ?></td></tr><?php endif ?>
        </table>
        <?php if ($health): ?>
        <h2 class="small">Gezondheid</h2>
        <table class="data">
          <?php foreach ($health as $h): ?><tr><th><?= e($h['label']) ?></th><td><?= e($h['value']) ?></td></tr><?php endforeach ?>
        </table>
        <?php endif ?>
        <?php if ($dog['text'] !== ''): ?><div class="prose profile-txt"><?= Markup::toHtml($dog['text']) ?></div><?php endif ?>
      </div>
    </div>
    <?php if ($gallery): ?>
    <h2 class="section">Foto's</h2>
    <?= $view->partial('public/_grid', ['kind' => 'dogs', 'slug' => $dog['slug'], 'ids' => $gallery, 'group' => 'dog', 'alt' => $dog['call_name']]) ?>
    <?php endif ?>
    <?php if ($dog['rehome']): ?>
    <?php if (!$dog['past']): ?><p class="rehome-cta"><a class="btn" href="/contact">Interesse in <?= e($dog['call_name']) ?>? Neem contact op</a></p><?php endif ?>
    <?php else: ?>
    <h2 class="section">Nesten van <?= e($dog['call_name']) ?></h2>
    <?php if (!$litters): ?><p>Nog geen nest gehad.</p><?php else: ?>
    <div class="dog-grid litters"><?php foreach ($litters as $l): ?><?= $view->partial('public/_litter-card', ['l' => $l, 'app' => $app]) ?><?php endforeach ?></div>
    <?php endif ?>
    <?php endif ?>
  </div>
</section>
