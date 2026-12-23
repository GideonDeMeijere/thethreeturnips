<?php use Kennel\Auth\Csrf; use Kennel\Controller\PublicController; ?>
<h1>Wat wilt u doen?</h1>
<p class="lead"><?php if ($currents): ?><?= count($currents) === 1 ? 'Actueel nest' : 'Actuele nesten' ?>: <?= implode(' en ', array_map(fn($l) => '<strong>' . e(PublicController::litterTitle($l)) . '</strong>', $currents)) ?><?php else: ?>Er staat nu geen actueel nest op de voorpagina.<?php endif ?></p>
<div class="tiles">
  <a class="tile primary" href="/beheer/fotos"><span class="ico" aria-hidden="true">📷</span>Foto's toevoegen</a>
  <a class="tile" href="/beheer/nesten"><span class="ico" aria-hidden="true">🐾</span>Nesten</a>
  <a class="tile" href="/beheer/honden"><span class="ico" aria-hidden="true">🐕</span>Honden</a>
  <a class="tile" href="/beheer/herplaatsers"><span class="ico" aria-hidden="true">🏡</span>Herplaatsers</a>
  <a class="tile" href="/beheer/teksten"><span class="ico" aria-hidden="true">✏️</span>Teksten</a>
  <a class="tile" href="/beheer/teksten#rasinformatie"><span class="ico" aria-hidden="true">📖</span>Rasinformatie &amp; gezondheid</a>
</div>
<div class="small-links">
  <a href="/beheer/prullenbak">Prullenbak</a> ·
  <a href="/beheer/backup">Download back-up</a> ·
  <a href="/beheer/controle">Controle hosting</a> ·
  <a href="/" target="_blank" rel="noopener">Bekijk de website</a> ·
  <form method="post" action="/beheer/uitloggen" class="inline"><?= Csrf::field() ?><button type="submit" class="linkbtn">Uitloggen</button></form>
</div>
