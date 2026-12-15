<?php
use Kennel\Controller\PublicController;
use Kennel\Util\Dates;
use Kennel\View\Markup;
$t = PublicController::litterTitle($litter);
?>
<section class="block">
  <div class="wrap">
    <p class="crumbs"><a href="/nesten">Nesten</a> › <?= e($t) ?></p>
    <h1><?= e($t) ?></h1><div class="bar"></div>
    <div class="nest-intro">
      <?= $view->partial('public/_facts', ['l' => $litter, 'parents' => $parents]) ?>
      <div class="prose"><?= Markup::toHtml($litter['text']) ?></div>
    </div>
  </div>
</section>
<section class="block days">
  <div class="wrap">
    <h2>Fototijdlijn</h2><div class="bar"></div>
    <?php if (!$days): ?><p class="muted">Er zijn nog geen foto's. Kom snel terug!</p><?php endif ?>
    <?php foreach ($days as $d): ?>
    <article class="day" id="dag-<?= e($d['date']) ?>">
      <h3><?= e($d['label']) ?> <small>· <?= e(Dates::dutch($d['date'])) ?> · <?= count($d['photos']) ?> foto<?= count($d['photos']) === 1 ? '' : "'s" ?></small></h3>
      <?= $view->partial('public/_grid', ['kind' => 'litters', 'slug' => $litter['slug'], 'ids' => $d['photos'], 'group' => 'dag-' . $d['date'], 'alt' => $t . ', ' . $d['label']]) ?>
    </article>
    <?php endforeach ?>
    <?php if ($moreDays > 0): ?>
    <p class="center"><a class="btn" href="/nesten/<?= e($litter['slug']) ?>?dagen=alle#dag-<?= e($days[count($days) - 1]['date']) ?>">Meer dagen tonen (nog <?= $moreDays ?>)</a></p>
    <?php endif ?>
  </div>
</section>
