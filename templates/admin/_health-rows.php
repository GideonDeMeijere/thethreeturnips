<?php
/**
 * Gezondheidsregels: links het onderzoek, rechts de uitslag. Met "+ Regel toevoegen" (health-rows.js) komt er een lege regel bij.
 * @var string $prefix health of father_health
 * @var array $rows
 */
$row = fn(string $label, string $value): string => '<div class="health-row">'
    . '<input name="' . $prefix . '_label[]" value="' . e($label) . '" aria-label="Onderzoek" placeholder="Bijv. ED">'
    . '<input name="' . $prefix . '_value[]" value="' . e($value) . '" aria-label="Uitslag" placeholder="Uitslag"></div>';
?>
<div class="health-rows" data-health-rows>
  <?php foreach ($rows as $h): ?><?= $row((string) $h['label'], (string) $h['value']) ?><?php endforeach ?>
  <?php if (!$rows): ?><noscript><?= $row('', '') ?></noscript><?php endif ?>
  <template><?= $row('', '') ?></template>
  <button type="button" class="btn light small add-row" hidden>+ Regel toevoegen</button>
</div>
