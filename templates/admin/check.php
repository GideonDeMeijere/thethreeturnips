<div class="panel">
  <h1>Controle van de hosting</h1>
  <p class="lead">Hier ziet u of de website foto's mag opslaan en of de hosting veilig is ingesteld. Staat er ergens ✖, stuur dan een schermafdruk van deze pagina naar uw helper.</p>
  <table class="check-table">
    <?php foreach ($checks as [$label, $ok, $info]): ?>
      <tr><th><?= $ok ? '✔' : '✖' ?> <?= e($label) ?></th><td><?= e($info) ?></td></tr>
    <?php endforeach ?>
  </table>
  <p><a class="btn" href="/beheer">Terug</a></p>
</div>
