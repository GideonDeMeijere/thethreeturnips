<?php
use Kennel\Content\Breeds;
use Kennel\Controller\PublicController;
use Kennel\Media\MediaStore;
use Kennel\Util\Dates;
$card = fn(array $l) => $view->partial('public/_litter-card', ['l' => $l, 'app' => $app]);
?>
<section class="block">
  <div class="wrap">
    <h1>Nesten</h1><div class="bar"></div>
    <?php if ($current): ?>
    <h2 class="group">Actueel</h2>
    <div class="dog-grid"><?php foreach ($current as $l) echo $card($l); ?></div>
    <?php else: ?>
    <p>Op dit moment is er geen nest. Neem gerust <a href="/contact">contact</a> met ons op als u interesse heeft in een pup.</p>
    <?php endif ?>
    <?php if ($archive): ?>
    <h2 class="group">Eerdere nesten</h2>
    <?php foreach ($archive as $year => $ls): ?>
    <h3 class="year"><?= (int) $year ?></h3>
    <div class="dog-grid"><?php foreach ($ls as $l) echo $card($l); ?></div>
    <?php endforeach ?>
    <?php endif ?>
  </div>
</section>
