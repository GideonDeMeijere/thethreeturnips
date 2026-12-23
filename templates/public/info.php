<?php
use Kennel\View\Markup;
$section = $page['section'];
$tabs = ["/$section" => 'Overzicht'];
foreach ($sec['pages'] as $k => $p) { $tabs["/$section/$k"] = $p['title']; }
?>
<section class="block">
  <div class="wrap narrow">
    <p class="crumbs"><a href="/<?= e($section) ?>"><?= e($sec['title']) ?></a> › <?= e($page['title']) ?></p>
    <h1><?= e($page['long']) ?></h1><div class="bar"></div>
    <?= $view->partial('public/_tabs', ['tabs' => $tabs, 'current' => "/$section/$key", 'label' => $sec['title']]) ?>
    <div class="prose"><?= Markup::toHtml($text) ?: '<p>Hier komt binnenkort meer informatie over de ' . e(mb_strtolower($page['title'])) . '.</p>' ?></div>
  </div>
</section>
