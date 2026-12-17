<?php
use Kennel\Content\Breeds;
use Kennel\Controller\PublicController;
use Kennel\Util\Dates;
?>
<p class="crumbs"><a href="/beheer">← Terug naar het begin</a></p>
<h1>Nesten</h1>
<a class="btn big" href="/beheer/nesten/nieuw">+ Nieuw nest toevoegen</a>
<?php if (!$litters): ?><p class="lead">Er zijn nog geen nesten.</p><?php endif ?>
<ul class="list">
  <?php foreach ($litters as $l): $d = $l['born'] ?? $l['expected']; $n = array_sum(array_map('count', $l['days'])); ?>
  <li>
    <div><div class="name"><?= e(PublicController::litterTitle($l)) ?><?= $l['hidden'] ? ' <span class="meta">(verborgen)</span>' : '' ?><?= !$l['hidden'] && \Kennel\Content\LitterRepo::isCurrent($l, Dates::today()) ? ' <span class="badge-current">actueel op de voorpagina</span>' : '' ?></div>
      <div class="meta"><?= e(Breeds::label($l['breed'])) ?> · <?= $l['born'] ? 'geboren' : 'verwacht' ?> <?= e($d ? Dates::dutch($d) : '') ?> · <?= e(Breeds::STATUSES[$l['status']]) ?> · moeder: <?= e($dogNames[$l['mother']['dog'] ?? ''] ?? 'onbekend') ?> · <?= $n ?> foto<?= $n === 1 ? '' : "'s" ?></div></div>
    <div class="actions">
      <a class="btn green" href="/beheer/fotos?nest=<?= e($l['slug']) ?>">Foto's toevoegen</a>
      <a class="btn light" href="/beheer/nesten/<?= e($l['slug']) ?>/fotos">Foto's bekijken of verwijderen</a>
      <a class="btn" href="/beheer/nesten/<?= e($l['slug']) ?>">Gegevens aanpassen</a>
    </div>
  </li>
  <?php endforeach ?>
</ul>
