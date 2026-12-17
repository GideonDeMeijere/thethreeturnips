<?php
use Kennel\Controller\PublicController;
use Kennel\Content\Breeds;
use Kennel\Media\MediaStore;
use Kennel\Util\Dates;
use Kennel\View\Markup;
$cards = [
  ['/honden', 'Onze honden', 'Maak kennis met onze dalmatiërs en whippets, met hun gezondheidsuitslagen.', 'dalmatier'],
  ['/nesten', 'Nesten', 'Het actuele nest en al onze eerdere nesten, ook de bassets van vroeger.', null],
  ['/over-ons', 'Over ons', 'Wie wij zijn en hoe onze pups opgroeien.', null],
  ['/contact', 'Interesse in een pup?', 'Neem gerust contact met ons op.', null],
];
?>
<section class="welcome">
  <div class="wrap welcome-in">
    <div class="welcome-txt">
      <h1>Welkom</h1><div class="bar"></div>
      <p class="sub"><?= e(KENNEL_NAME) ?> · Dalmatiërs &amp; Whippets</p>
      <div class="prose"><?= Markup::toHtml($site['home']['intro']) ?></div>
      <a class="btn" href="/over-ons">Lees meer over ons</a>
    </div>
    <img class="welcome-logo" src="/assets/img/logo.webp" alt="Logo van Kennel The Three Turnip's: een whippet en een dalmatiër" width="1000" height="1000" fetchpriority="high">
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
    <div class="cards">
      <?php foreach ($cards as $i => [$href, $t, $txt, $breed]):
        $img = '/assets/img/cards/' . ['honden', 'nesten', 'over-ons', 'pup'][$i] . '.svg'; ?>
      <a class="card" href="<?= $href ?>">
        <div class="card-img"><img src="<?= e($img) ?>" alt="" loading="lazy"></div>
        <div class="card-txt"><h3><?= e($t) ?></h3><p><?= e($txt) ?></p><span class="more">Bekijk →</span></div>
      </a>
      <?php endforeach ?>
    </div>
  </div>
</section>
