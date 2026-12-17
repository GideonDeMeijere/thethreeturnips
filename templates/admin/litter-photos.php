<?php
use Kennel\Auth\Csrf;
use Kennel\Controller\PublicController;
use Kennel\Media\MediaStore;
use Kennel\Util\Dates;
?>
<p class="crumbs"><a href="/beheer/nesten/<?= e($litter['slug']) ?>">← Terug naar het nest</a></p>
<h1>Foto's: <?= e(PublicController::litterTitle($litter)) ?></h1>
<p><a class="btn green big" href="/beheer/fotos?nest=<?= e($litter['slug']) ?>">+ Foto's toevoegen</a></p>
<?php if (!$days): ?><p class="lead">Er zijn nog geen foto's.</p><?php endif ?>
<?php foreach ($days as $d): ?>
<h2 id="dag-<?= e($d['date']) ?>"><?= e($d['label']) ?> · <?= e(Dates::dutch($d['date'])) ?></h2>
<div class="thumbs">
  <?php foreach ($d['photos'] as $id): $isCover = $litter['cover'] === $id; ?>
  <div class="thumb<?= $isCover ? ' cover' : '' ?>">
    <img src="<?= e(MediaStore::url('litters', $litter['slug'], $id, 's')) ?>" alt="" loading="lazy">
    <?php if ($isCover): ?><span class="badge">✔ Omslagfoto</span><?php else: ?>
    <form method="post" action="/beheer/nesten/<?= e($litter['slug']) ?>/foto/<?= e($id) ?>/omslag"><?= Csrf::field() ?><button class="btn small light" type="submit">Omslagfoto</button></form>
    <?php endif ?>
    <a class="btn small light" href="/beheer/bijsnijden/litters/<?= e($litter['slug']) ?>/<?= e($id) ?>">Bijsnijden</a>
    <form method="post" action="/beheer/nesten/<?= e($litter['slug']) ?>/foto/<?= e($id) ?>/verwijder"><?= Csrf::field() ?><button class="btn small danger" type="submit">Verwijderen</button></form>
  </div>
  <?php endforeach ?>
</div>
<?php endforeach ?>
