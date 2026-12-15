<?php
use Kennel\View\Markup;
$c = $site['contact'];
?>
<section class="block">
  <div class="wrap narrow">
    <h1>Contact</h1><div class="bar"></div>
    <div class="contact-box">
      <?php if ($c['phone'] !== ''): ?><p><span class="lbl">Telefoon</span><a href="<?= e(tel_href($c['phone'])) ?>"><?= e($c['phone']) ?></a></p><?php endif ?>
      <?php if ($c['email'] !== ''): ?><p><span class="lbl">E-mail</span><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></p><?php endif ?>
      <?php if ($c['place'] !== ''): ?><p><span class="lbl">Plaats</span><?= e($c['place']) ?></p><?php endif ?>
    </div>
    <?php if ($c['puppy_text'] !== ''): ?>
    <h2>Interesse in een pup?</h2>
    <div class="prose"><?= Markup::toHtml($c['puppy_text']) ?></div>
    <?php endif ?>
  </div>
</section>
