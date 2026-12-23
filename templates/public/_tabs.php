<?php
/** Knoppen naar de pagina's van een onderdeel (zoals bij Onze honden); ook op de telefoon, waar het submenu ontbreekt. */
?>
<nav class="breed-tabs" aria-label="<?= e($label) ?>">
  <?php foreach ($tabs as $href => $text): ?><a href="<?= e($href) ?>"<?= $href === $current ? ' class="on" aria-current="page"' : '' ?>><?= e($text) ?></a><?php endforeach ?>
</nav>
