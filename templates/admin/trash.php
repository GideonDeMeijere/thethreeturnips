<?php use Kennel\Auth\Csrf; ?>
<p class="crumbs"><a href="/beheer">← Terug naar het begin</a></p>
<h1>Prullenbak</h1>
<p class="lead">Wat u verwijdert, blijft hier 30 dagen staan. Daarna wordt het echt weggegooid.</p>
<?php if (!$items): ?><p>De prullenbak is leeg.</p><?php endif ?>
<ul class="list">
  <?php foreach ($items as $it): $daysLeft = max(0, 30 - intdiv(time() - (int) $it['created'], 86400)); ?>
  <li>
    <div><div class="name"><?= e($it['title'] ?? 'Item') ?></div>
      <div class="meta">Verwijderd op <?= e(date('d-m-Y \o\m H:i', (int) $it['created'])) ?> · nog <?= $daysLeft ?> dag<?= $daysLeft === 1 ? '' : 'en' ?></div></div>
    <form method="post" action="/beheer/prullenbak/<?= e($it['entry']) ?>/terugzetten"><?= Csrf::field() ?><button class="btn" type="submit">Terugzetten</button></form>
  </li>
  <?php endforeach ?>
</ul>
