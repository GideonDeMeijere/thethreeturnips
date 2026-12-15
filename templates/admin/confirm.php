<?php use Kennel\Auth\Csrf; ?>
<div class="panel">
  <h1>Weet u het zeker?</h1>
  <p class="lead"><?= e($question) ?></p>
  <p>U kunt het 30 dagen terugzetten via de prullenbak.</p>
  <form method="post" action="<?= e($action) ?>" class="inline"><?= Csrf::field() ?><button class="btn danger big" type="submit">Ja, verwijderen</button></form>
  &nbsp; <a class="btn light big" href="<?= e($back) ?>">Nee, terug</a>
</div>
