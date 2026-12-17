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
    <?php
    // Dagen per week groeperen (nieuwste eerst); foto's van voor de geboorte apart.
    $weeks = [];
    foreach ($days as $d) {
        $weeks[$d['week'] ?? 0][] = $d;
    }
    $todayDay = $litter['born'] ? Dates::dayNumber($litter['born'], Dates::today()) : null;
    ?>
    <?php foreach ($weeks as $w => $wDays): ?>
    <section class="week" aria-labelledby="week-<?= $w ?>">
      <?php if ($w > 0): $first = ($w - 1) * 7 + 1; $withPhotos = array_column($wDays, 'day'); ?>
      <header class="week-head">
        <h3 class="week-nr" id="week-<?= $w ?>">Week <?= $w ?></h3>
        <p class="week-span">dag <?= $first ?> t/m <?= $first + 6 ?></p>
        <ol class="week-strip" aria-hidden="true">
          <?php for ($n = $first; $n < $first + 7; $n++): ?>
          <li class="<?= in_array($n, $withPhotos, true) ? 'has' : '' ?><?= $n === $todayDay ? ' now' : '' ?><?= $todayDay !== null && $n > $todayDay ? ' later' : '' ?>"><?= $n ?></li>
          <?php endfor ?>
        </ol>
      </header>
      <?php else: ?>
      <header class="week-head"><h3 class="week-nr" id="week-0">Voor de geboorte</h3></header>
      <?php endif ?>
      <?php foreach ($wDays as $d): $n = count($d['photos']); ?>
      <article class="day" id="dag-<?= e($d['date']) ?>">
        <h4><?= e($d['label']) ?> <small><?= e(Dates::dutch($d['date'])) ?>, <?= $n ?> foto<?= $n === 1 ? '' : "'s" ?></small></h4>
        <?= $view->partial('public/_grid', ['kind' => 'litters', 'slug' => $litter['slug'], 'ids' => $d['photos'], 'group' => 'dag-' . $d['date'], 'alt' => $t . ', ' . $d['label']]) ?>
      </article>
      <?php endforeach ?>
    </section>
    <?php endforeach ?>
    <?php if ($moreDays > 0): ?>
    <p class="center"><a class="btn" href="/nesten/<?= e($litter['slug']) ?>?dagen=alle#dag-<?= e($days[count($days) - 1]['date']) ?>">Meer dagen tonen (nog <?= $moreDays ?>)</a></p>
    <?php endif ?>
  </div>
</section>
