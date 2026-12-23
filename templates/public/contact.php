<?php
use Kennel\View\Markup;
$c = $site['contact'];
?>
<section class="block">
  <div class="wrap">
    <h1>Contact</h1><div class="bar"></div>
    <div class="contact-layout">
      <aside class="contact-box" aria-label="Contactgegevens">
        <?php if ($c['phone'] !== ''): ?><p><span class="lbl">Telefoon</span><a href="<?= e(tel_href($c['phone'])) ?>"><?= e($c['phone']) ?></a></p><?php endif ?>
        <?php if ($c['email'] !== ''): ?><p><span class="lbl">E-mail</span><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></p><?php endif ?>
        <?php $lines = \Kennel\Content\SiteRepo::addressLines($c); if ($lines): ?><p class="address"><span class="lbl"><?= ($c['street'] ?? '') !== '' ? 'Adres' : 'Plaats' ?></span><?= implode('<br>', array_map('e', $lines)) ?></p><?php endif ?>
      </aside>
      <?php if ($c['puppy_text'] !== ''): ?>
      <div class="contact-main">
        <h2>Interesse in een pup?</h2>
        <div class="prose"><?= Markup::toHtml($c['puppy_text']) ?></div>
      </div>
      <?php endif ?>
    </div>
  </div>
</section>
