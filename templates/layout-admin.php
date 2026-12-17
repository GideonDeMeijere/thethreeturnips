<?php use Kennel\Auth\Csrf; ?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> – Beheer – <?= e(KENNEL_NAME) ?></title>
<link rel="icon" href="/assets/img/mark.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/css/admin.css">
<script type="module" src="/assets/js/keep-changes.js"></script>
<script type="module" src="/assets/js/simple-upload.js"></script>
<?php foreach ($scripts ?? [] as $s): ?><script type="module" src="<?= e($s) ?>"></script>
<?php endforeach ?>
</head>
<body>
<header class="adm-header">
  <div class="adm-wrap">
    <a class="adm-logo" href="/beheer"><img src="/assets/img/mark.svg" alt="" width="44" height="44"> Beheer</a>
    <?php if (!empty($loggedIn)): ?>
    <div class="adm-top-links">
      <a href="/" target="_blank" rel="noopener">Bekijk de website</a>
      <form method="post" action="/beheer/uitloggen"><?= Csrf::field() ?><button type="submit" class="linkbtn">Uitloggen</button></form>
    </div>
    <?php endif ?>
  </div>
</header>
<main class="adm-wrap">
  <?php if (!empty($flash)): ?><div class="flash" role="status"><?= e($flash) ?></div><?php endif ?>
  <?php if (!empty($errors)): ?><div class="errors" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach ?></ul></div><?php endif ?>
  <?= $content ?>
</main>
</body>
</html>
