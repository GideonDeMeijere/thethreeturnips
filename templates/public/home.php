<?php
use Kennel\Controller\PublicController;
use Kennel\Content\Breeds;
use Kennel\Media\MediaStore;
use Kennel\Util\Dates;
use Kennel\View\Markup;
$cards = [
  ['/honden', 'honden', 'Onze honden', 'Maak kennis met onze dalmatiërs en whippets, met hun gezondheidsuitslagen.'],
  ['/nesten', 'nesten', 'Nesten', 'Het actuele nest en al onze eerdere nesten, ook de bassets van vroeger.'],
  ['/over-ons', 'over-ons', 'Over ons', 'Wie wij zijn en hoe onze pups opgroeien.'],
  ['/contact', 'pup', 'Interesse in een pup?', 'Neem gerust contact met ons op.'],
];
?>
<section class="welcome">
  <div class="wrap welcome-in">
    <div class="welcome-txt">
      <?= $view->partial('public/_spots', ['size' => 'sm']) ?>
      <h1>Welkom</h1><div class="bar"></div>
      <p class="sub">Dalmatiërs en whippets. Kennel sinds 1966.</p>
      <div class="prose"><?= Markup::toHtml($site['home']['intro']) ?></div>
      <div class="actions">
        <a class="btn" href="/nesten">Bekijk de nesten</a>
        <a class="btn ghost" href="/over-ons">Over ons</a>
      </div>
    </div>
    <div class="welcome-art">
      <?= $view->partial('public/_spots', ['size' => 'lg']) ?>
      <img class="welcome-logo" src="/assets/img/logo-1966.webp" alt="Logo van Kennel Of The Three Turnip's: een whippet en een dalmatiër, opgericht 22 november 1966" width="1000" height="1000" fetchpriority="high">
    </div>
  </div>
</section>

<?php if ($currents): $many = count($currents) > 1; ?>
<section class="block">
  <div class="wrap">
    <h2><?= $many ? 'Actuele nesten' : 'Actueel nest' ?></h2><div class="bar"></div>
    <?php if ($many): ?>
    <div class="nest-slider" data-slider>
      <div class="slider-nav">
        <button class="slider-arrow" type="button" data-prev aria-label="Vorig nest">‹</button>
        <div class="slider-tabs">
          <?php foreach ($currents as $i => ['litter' => $l]): ?><button class="slider-tab" type="button" data-go="<?= $i ?>" aria-controls="nest-<?= e($l['slug']) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><?= e(PublicController::litterTitle($l)) ?></button><?php endforeach ?>
        </div>
        <span class="slider-count" aria-live="polite">Nest 1 van <?= count($currents) ?></span>
        <button class="slider-arrow" type="button" data-next aria-label="Volgend nest">›</button>
      </div>
      <div class="nest-track" tabindex="0" aria-label="Actuele nesten">
    <?php endif ?>
    <?php foreach ($currents as $i => ['litter' => $current, 'latest' => $latest, 'parents' => $parents]): ?>
    <div class="nest-card<?= $many ? ' slide' : '' ?>"<?= $many ? ' id="nest-' . e($current['slug']) . '" role="group" aria-roledescription="dia" aria-label="' . ($i + 1) . ' van ' . count($currents) . ': ' . e(PublicController::litterTitle($current)) . '"' : '' ?>>
      <div>
        <h3><?= e(PublicController::litterTitle($current)) ?></h3>
        <?= $view->partial('public/_facts', ['l' => $current, 'parents' => $parents]) ?>
        <a class="btn" href="/nesten/<?= e($current['slug']) ?>">Volg het nest dag voor dag</a>
      </div>
      <?php if ($latest): ?><?= $view->partial('public/_grid', ['kind' => 'litters', 'slug' => $current['slug'], 'ids' => $latest, 'group' => 'home-' . $current['slug'], 'alt' => PublicController::litterTitle($current)]) ?><?php else: ?><p class="muted">Foto's volgen binnenkort.</p><?php endif ?>
    </div>
    <?php endforeach ?>
    <?php if ($many): ?>
      </div>
    </div>
    <script type="module" src="/assets/js/nest-slider.js"></script>
    <?php endif ?>
  </div>
</section>
<?php endif ?>

<section class="block<?= $currents ? ' tight' : '' ?>">
  <div class="wrap">
    <h2>Direct naar</h2><div class="bar"></div>
    <div class="jumps">
      <?php foreach ($cards as [$href, $icon, $t, $txt]): ?>
      <a class="jump" href="<?= $href ?>">
        <img class="jump-icon" src="/assets/img/cards/<?= $icon ?>-icoon.svg" alt="" width="84" height="84" loading="lazy">
        <div class="jump-txt"><h3><?= e($t) ?></h3><p><?= e($txt) ?></p></div>
      </a>
      <?php endforeach ?>
    </div>
  </div>
</section>
