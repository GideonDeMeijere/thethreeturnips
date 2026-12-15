<?php
use Kennel\Media\MediaStore;
use Kennel\View\Markup;
?>
<section class="block">
  <div class="wrap narrow">
    <h1>Over ons</h1><div class="bar"></div>
    <div class="prose"><?= Markup::toHtml($site['about']['text']) ?: '<p>Binnenkort vertellen wij hier meer over onszelf.</p>' ?></div>
    <?php if ($site['about']['photos']): ?>
    <?= $view->partial('public/_grid', ['kind' => 'site', 'slug' => 'site', 'ids' => $site['about']['photos'], 'group' => 'over', 'alt' => 'Over ons']) ?>
    <?php endif ?>
  </div>
</section>
