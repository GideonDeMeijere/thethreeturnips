<?php
use Kennel\Content\Breeds;
use Kennel\Media\MediaStore;
use Kennel\View\Markup;
$card = function (array $d): string {
    $img = $d['profile_photo'] ?? ($d['photos'][0] ?? null);
    $meta = trim(Breeds::label($d['breed']) . ($d['sex'] !== '' ? ' · ' . (Breeds::SEXES[$d['sex']] ?? '') : ''), ' ·');
    return '<a class="dog-card" href="/over-ons/herplaatsers/' . e($d['slug']) . '">'
        . '<div class="card-img"><img src="' . e($img ? MediaStore::url('dogs', $d['slug'], $img, 'l') : '/assets/img/cards/honden.svg') . '" alt="' . e($d['call_name']) . '" loading="lazy"></div>'
        . '<div class="card-txt"><h3>' . e($d['call_name']) . '</h3><p>' . e($d['registered_name'] !== '' ? $d['registered_name'] : $meta) . '</p>'
        . '<span class="tag">' . e($meta) . '</span></div></a>';
};
?>
<section class="block">
  <div class="wrap">
    <h1>Herplaatsers</h1><div class="bar"></div>
    <?= $view->partial('public/_tabs', ['tabs' => ['/over-ons' => 'Over ons', '/over-ons/herplaatsers' => 'Herplaatsers'], 'current' => '/over-ons/herplaatsers', 'label' => 'Over ons']) ?>
    <?php if ($site['rehome']['text'] !== ''): ?><div class="prose rehome-intro"><?= Markup::toHtml($site['rehome']['text']) ?></div><?php endif ?>
    <h2 class="group">Zoekt een nieuw thuis</h2>
    <?php if (!$looking): ?><p>Op dit moment zoeken er geen honden via ons een nieuw thuis.</p>
    <?php else: ?><div class="dog-grid"><?php foreach ($looking as $d): ?><?= $card($d) ?><?php endforeach ?></div><?php endif ?>
    <?php if ($placed): ?>
    <h2 class="group">Nieuw thuis gevonden</h2>
    <div class="dog-grid"><?php foreach ($placed as $d): ?><?= $card($d) ?><?php endforeach ?></div>
    <?php endif ?>
  </div>
</section>
