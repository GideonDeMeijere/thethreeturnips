<?php
use Kennel\Content\Breeds;
?>
<p class="crumbs"><a href="/beheer">← Terug naar het begin</a></p>
<h1>Honden</h1>
<a class="btn big" href="/beheer/honden/nieuw">+ Nieuwe hond toevoegen</a>
<?php if (!$dogs): ?><p class="lead">Er zijn nog geen honden.</p><?php endif ?>
<ul class="list">
  <?php foreach ($dogs as $d): ?>
  <li>
    <div><div class="name"><?= e($d['call_name']) ?><?= $d['past'] ? ' <span class="meta">(uit het verleden)</span>' : '' ?></div>
      <div class="meta"><?= e(Breeds::label($d['breed'])) ?> · <?= e(Breeds::SEXES[$d['sex']] ?? '') ?> · <?= count($d['photos']) ?> foto<?= count($d['photos']) === 1 ? '' : "'s" ?></div></div>
    <div class="actions"><a class="btn" href="/beheer/honden/<?= e($d['slug']) ?>">Aanpassen</a></div>
  </li>
  <?php endforeach ?>
</ul>
