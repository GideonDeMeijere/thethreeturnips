<?php
$tabs = ["/$section" => 'Overzicht'];
foreach ($sec['pages'] as $key => $p) { $tabs["/$section/$key"] = $p['title']; }
?>
<section class="block">
  <div class="wrap">
    <h1><?= e($sec['title']) ?></h1><div class="bar"></div>
    <?= $view->partial('public/_tabs', ['tabs' => $tabs, 'current' => "/$section", 'label' => $sec['title']]) ?>
    <p class="lead info-lead"><?= e($sec['intro']) ?></p>
    <div class="info-cards">
      <?php foreach ($pages as $key => $p): ?>
      <a class="info-card" href="/<?= e($section) ?>/<?= e($key) ?>">
        <h2><?= e($p['long'] ?? $p['title']) ?></h2>
        <p><?= $p['summary'] !== '' ? e($p['summary']) : 'Hier komt binnenkort meer informatie.' ?></p>
        <span class="more">Lees meer</span>
      </a>
      <?php endforeach ?>
    </div>
  </div>
</section>
