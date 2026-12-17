<?php
use Kennel\Content\Breeds;
use Kennel\Util\Dates;
/** @var array $l @var ?array $parents */
?>
<ul class="facts">
  <li><b>Ras:</b> <?= e(Breeds::label($l['breed'])) ?></li>
  <?php if ($l['born']): ?>
  <li><b>Geboren:</b> <?= e(Dates::dutch($l['born'])) ?></li>
  <?php if ($l['status'] !== 'geplaatst' && ($day = Dates::dayNumber($l['born'], Dates::today())) !== null): ?>
  <li><b>Leeftijd:</b> <?= e(Dates::ageText($l['born'], Dates::today())) ?> (dag <?= $day ?>, week <?= Dates::weekNumber($l['born'], Dates::today()) ?>)</li>
  <?php endif ?>
  <?php elseif ($l['expected']): ?>
  <li><b>Verwacht:</b> rond <?= e(Dates::dutch($l['expected'])) ?></li>
  <?php endif ?>
  <?php foreach ($parents as $label => $p): ?>
  <li><b><?= e($label) ?>:</b> <?= $p['url'] ? '<a href="' . e($p['url']) . '">' . e($p['name']) . '</a>' : e($p['name']) ?><?= $p['registered'] !== '' ? ' (' . e($p['registered']) . ')' : '' ?></li>
  <?php if ($p['health']): ?>
  <li><b>Gezondheid <?= e(strtolower($label)) ?>:</b> <?= implode(' · ', array_map(fn($h) => e($h['label'] !== '' ? $h['label'] . ': ' . $h['value'] : $h['value']), $p['health'])) ?></li>
  <?php endif ?>
  <?php endforeach ?>
  <?php if ($l['males'] + $l['females'] > 0): ?>
  <li><b>Pups:</b> <?= $l['males'] ?> <?= $l['males'] === 1 ? 'reutje' : 'reutjes' ?>, <?= $l['females'] ?> <?= $l['females'] === 1 ? 'teefje' : 'teefjes' ?></li>
  <?php endif ?>
  <li><b>Status:</b> <?= e(Breeds::STATUSES[$l['status']]) ?></li>
</ul>
