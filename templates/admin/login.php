<?php use Kennel\Auth\Csrf; ?>
<div class="login-box">
  <h1>Inloggen</h1>
  <?php if ($error !== ''): ?><div class="errors" role="alert"><?= e($error) ?></div><?php endif ?>
  <form method="post" action="/beheer/inloggen">
    <?= Csrf::field() ?>
    <label for="user">Gebruikersnaam</label>
    <input id="user" name="user" value="<?= e($user) ?>" autocomplete="username" autocapitalize="none" required autofocus>
    <label for="pass">Wachtwoord</label>
    <input id="pass" name="pass" type="password" autocomplete="current-password" required>
    <button class="btn big" type="submit">Inloggen</button>
  </form>
</div>
