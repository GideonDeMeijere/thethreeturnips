<?php
use Kennel\Media\MediaStore;
use Kennel\View\Markup;
?>
<section class="block">
  <div class="wrap narrow">
    <h1>Over ons</h1><div class="bar"></div>
    <?= $view->partial('public/_tabs', ['tabs' => ['/over-ons' => 'Over ons', '/over-ons/herplaatsers' => 'Herplaatsers'], 'current' => '/over-ons', 'label' => 'Over ons']) ?>
    <div class="prose"><?= Markup::toHtml($site['about']['text']) ?: '<p>Binnenkort vertellen wij hier meer over onszelf.</p>' ?></div>
    <?php if ($site['about']['photos']): ?>
    <?= $view->partial('public/_grid', ['kind' => 'site', 'slug' => 'site', 'ids' => $site['about']['photos'], 'group' => 'over', 'alt' => 'Over ons']) ?>
    <?php endif ?>
  </div>
</section>
