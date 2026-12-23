<?php
// Teksten: eerst kiezen welke tekst, daarna alleen die tekst aanpassen.
$groups = [];
foreach ($parts as $slug => $p) { $groups[$p['group']][$slug] = $p; }
?>
<p class="crumbs"><a href="/beheer">← Terug naar het begin</a></p>
<h1>Teksten</h1>
<p class="lead">Welke tekst wilt u aanpassen?</p>
<?php foreach ($groups as $group => $list): ?>
<section class="text-group" id="<?= e(strtolower(str_replace("'", '', $group))) ?>">
  <h2><?= e($group) ?></h2>
  <ul class="list">
    <?php foreach ($list as $slug => $p): ?>
    <li>
      <div><div class="name"><?= e($p['title']) ?></div></div>
      <div class="actions"><a class="btn" href="/beheer/teksten/<?= e($slug) ?>">Aanpassen</a></div>
    </li>
    <?php endforeach ?>
  </ul>
</section>
<?php endforeach ?>
<section class="text-group">
  <h2>Herplaatsers</h2>
  <ul class="list">
    <li>
      <div><div class="name">Tekst en honden van de pagina Herplaatsers</div></div>
      <div class="actions"><a class="btn" href="/beheer/herplaatsers">Naar Herplaatsers</a></div>
    </li>
  </ul>
</section>
