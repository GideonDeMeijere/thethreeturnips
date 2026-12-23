<?php use Kennel\View\Markup; ?>
<section class="block">
  <div class="wrap narrow">
    <p class="crumbs"><?php foreach ($node['trail'] as $href => $t): ?><a href="<?= e($href) ?>"><?= e($t) ?></a> › <?php endforeach ?><?= e($node['title']) ?></p>
    <h1><?= e($node['long']) ?></h1><div class="bar"></div>
    <?= $view->partial('public/_tabs', ['tabs' => $tabs, 'current' => $node['url'], 'label' => reset($node['trail'])]) ?>
    <div class="prose"><?= Markup::toHtml($text) ?: '<p>Hier komt binnenkort meer informatie.</p>' ?></div>
  </div>
</section>
