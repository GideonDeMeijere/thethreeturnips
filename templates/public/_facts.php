<?php
use Kennel\Content\Breeds;
use Kennel\Util\Dates;
/** @var array $l @var ?array $parents */
?>
<ul class="facts">
  <li><b>Ras:</b> <?= e(Breeds::label($l['breed'])) ?></li>
  <?php if ($l['born']): ?>
  <li><b>Geboren:</b> <?= e(Dates::dutch($l['born'])) ?></li>
  <?php if ($l['status'] !== 'geplaatst'): $w = Dates::ageInWeeks($l['born'], Dates::today()); ?>
  <li><b>Leeftijd:</b> <?= $w === 0 ? e(Dates::dayLabel($l['born'], Dates::today())) : $w . ' ' . ($w === 1 ? 'week' : 'weken') ?></li>
  <?php endif ?>
  <?php elseif ($l['expected']): ?>
  <li><b>Verwacht:</b> rond <?= e(Dates::dutch($l['expected'])) ?></li>
  <?php endif ?>
  <?php foreach ($parents ?? ['Moeder' => ['name' => $l['mother']['name'], 'url' => null, 'registered' => '', 'health' => []], 'Vader' => ['name' => $l['father']['name'], 'url' => null, 'registered' => $l['father']['registered_name'] ?? '', 'health' => []]] as $label => $p): if ($p['name'] === '') continue; ?>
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
