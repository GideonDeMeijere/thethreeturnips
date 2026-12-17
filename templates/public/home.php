<?php
use Kennel\Controller\PublicController;
use Kennel\Content\Breeds;
use Kennel\Media\MediaStore;
use Kennel\Util\Dates;
use Kennel\View\Markup;
$hero = $site['home']['hero'];
$cards = [
  ['/honden', 'Onze honden', 'Maak kennis met onze dalmatiërs en whippets, met hun gezondheidsuitslagen.', 'dalmatier'],
  ['/nesten', 'Nesten', 'Het actuele nest en al onze eerdere nesten, ook de bassets van vroeger.', null],
  ['/over-ons', 'Over ons', 'Wie wij zijn en hoe onze pups opgroeien.', null],
  ['/contact', 'Interesse in een pup?', 'Neem gerust contact met ons op.', null],
];
$dogPhoto = function (?string $breed) use ($dogs) {
  foreach ($dogs as $d) {
    if (($breed === null || $d['breed'] === $breed) && ($d['profile_photo'] ?? $d['photos'][0] ?? null)) {
      return MediaStore::url('dogs', $d['slug'], $d['profile_photo'] ?? $d['photos'][0], 'l');
    }
  }
  return null;
};
?>
<section class="hero">
  <div class="hero-img"><?php if ($hero): ?><img src="<?= e(MediaStore::url('site', 'site', $hero, 'l')) ?>" alt="Onze honden" fetchpriority="high"><?php else: ?><img src="/assets/img/placeholder.svg" alt=""><?php endif ?></div>
  <div class="hero-txt">
    <h1>Welkom</h1>
    <p class="sub"><?= e(KENNEL_NAME) ?> · Dalmatiërs &amp; Whippets</p>
    <div class="prose"><?= Markup::toHtml($site['home']['intro']) ?></div>
    <a class="btn" href="/over-ons">Lees meer over ons</a>
  </div>
</section>

<?php if ($current): ?>
<section class="block">
  <div class="wrap">
    <h2>Actueel nest</h2><div class="bar"></div>
    <div class="nest-card">
      <div>
        <h3><?= e(PublicController::litterTitle($current)) ?></h3>
        <?= $view->partial('public/_facts', ['l' => $current, 'parents' => $parents]) ?>
        <a class="btn" href="/nesten/<?= e($current['slug']) ?>">Volg het nest dag voor dag</a>
      </div>
      <?php if ($latest): ?><?= $view->partial('public/_grid', ['kind' => 'litters', 'slug' => $current['slug'], 'ids' => $latest, 'group' => 'home', 'alt' => PublicController::litterTitle($current)]) ?><?php else: ?><p class="muted">Foto's volgen binnenkort.</p><?php endif ?>
    </div>
  </div>
</section>
<?php endif ?>

<section class="block<?= $current ? ' tight' : '' ?>">
  <div class="wrap">
    <h2>Direct naar</h2><div class="bar"></div>
    <div class="cards">
      <?php foreach ($cards as $i => [$href, $t, $txt, $breed]):
        // Zonder foto (en altijd bij "Over ons") een eigen icoon in de stijl van het logo.
        $img = match ($i) { 0 => $dogPhoto('dalmatier') ?? $dogPhoto(null), 1 => ($current && $latest) ? MediaStore::url('litters', $current['slug'], $latest[0], 'l') : null, 2 => null, default => ($current && count($latest) > 1) ? MediaStore::url('litters', $current['slug'], $latest[1], 'l') : null }
          ?? '/assets/img/cards/' . ['honden', 'nesten', 'over-ons', 'pup'][$i] . '.svg'; ?>
      <a class="card" href="<?= $href ?>">
        <div class="card-img"><img src="<?= e($img) ?>" alt="" loading="lazy"></div>
        <div class="card-txt"><h3><?= e($t) ?></h3><p><?= e($txt) ?></p><span class="more">Bekijk →</span></div>
      </a>
      <?php endforeach ?>
    </div>
  </div>
</section>
