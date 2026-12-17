<?php
use Kennel\Content\Breeds;
use Kennel\Media\MediaStore;
?>
<section class="block">
  <div class="wrap">
    <h1>Onze honden</h1><div class="bar"></div>
    <nav class="breed-tabs" aria-label="Kies een ras">
      <a href="/honden"<?= $chosen === null ? ' class="on" aria-current="page"' : '' ?>>Alle honden</a>
      <?php foreach (Breeds::PAGES as $page => $breed): ?><a href="/honden/<?= $page ?>"<?= $chosen === $page ? ' class="on" aria-current="page"' : '' ?>><?= e(Breeds::PLURAL[$breed]) ?></a><?php endforeach ?>
    </nav>
    <?php if (!$groups): ?><p>Binnenkort stellen we hier onze honden voor.</p><?php endif ?>
    <?php foreach ($groups as $label => $dogs): ?>
    <?php if ($chosen === null || $label === 'Uit het verleden'): ?><h2 class="group"><?= e($label) ?></h2><?php endif ?>
    <div class="dog-grid">
      <?php foreach ($dogs as $d): $img = $d['profile_photo'] ?? ($d['photos'][0] ?? null); ?>
      <a class="dog-card" href="/honden/<?= e($d['slug']) ?>">
        <div class="card-img"><img src="<?= e($img ? MediaStore::url('dogs', $d['slug'], $img, 'l') : '/assets/img/placeholder.svg') ?>" alt="<?= e($d['call_name']) ?>" loading="lazy"></div>
        <div class="card-txt"><h3><?= e($d['call_name']) ?></h3><p><?= e($d['registered_name'] !== '' ? $d['registered_name'] : Breeds::label($d['breed'])) ?></p><span class="tag"><?= e(Breeds::label($d['breed'])) ?> · <?= e(Breeds::SEXES[$d['sex']] ?? '') ?></span></div>
      </a>
      <?php endforeach ?>
    </div>
    <?php endforeach ?>
  </div>
</section>
