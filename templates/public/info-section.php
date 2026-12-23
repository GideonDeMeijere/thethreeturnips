<?php /** Overzicht met een kaart per pagina. */ ?>
<section class="block">
  <div class="wrap">
    <?php if ($node['trail']): ?><p class="crumbs"><?php foreach ($node['trail'] as $href => $t): ?><a href="<?= e($href) ?>"><?= e($t) ?></a> › <?php endforeach ?><?= e($node['title']) ?></p><?php endif ?>
    <h1><?= e($node['long']) ?></h1><div class="bar"></div>
    <?= $view->partial('public/_tabs', ['tabs' => $tabs, 'current' => $node['url'], 'label' => $node['title']]) ?>
    <?php if (!empty($node['intro'])): ?><p class="lead info-lead"><?= e($node['intro']) ?></p><?php endif ?>
    <div class="info-cards">
      <?php foreach ($cards as $c): ?>
      <a class="info-card" href="<?= e($c['url']) ?>">
        <h2><?= e($c['title']) ?></h2>
        <p><?= $c['summary'] !== '' ? e($c['summary']) : 'Hier komt binnenkort meer informatie.' ?></p>
        <span class="more">Lees meer</span>
      </a>
      <?php endforeach ?>
    </div>
  </div>
</section>
