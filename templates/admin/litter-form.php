<?php
use Kennel\Auth\Csrf;
use Kennel\Content\Breeds;
$action = $litter ? '/beheer/nesten/' . $litter['slug'] : '/beheer/nesten/nieuw';
$mother = ($v['mother'] ?? []) + ['dog' => null, 'name' => ''];
$father = ($v['father'] ?? []) + ['name' => '', 'registered_name' => '', 'health' => []];
$fHealth = $father['health'] ?: array_map(fn($l) => ['label' => $l, 'value' => ''], ['HD', 'ED', 'Gehoor (BAER)', 'Ogen', 'DNA']);
while (count($fHealth) < 5) { $fHealth[] = ['label' => '', 'value' => '']; }
?>
<p class="crumbs"><a href="/beheer/nesten">← Terug naar de nesten</a></p>
<h1><?= e($title) ?></h1>
<?php if ($litter): ?>
<p>
  <a class="btn green" href="/beheer/fotos?nest=<?= e($litter['slug']) ?>">Foto's toevoegen</a>
  <a class="btn light" href="/beheer/nesten/<?= e($litter['slug']) ?>/fotos">Foto's bekijken of verwijderen</a>
  <?php if (!$litter['hidden']): ?><a class="btn light" href="/nesten/<?= e($litter['slug']) ?>" target="_blank" rel="noopener">Bekijk op de website</a><?php endif ?>
</p>
<?php endif ?>
<form method="post" action="<?= e($action) ?>" class="form" data-autosave="<?= $litter ? 'ja' : 'nieuw' ?>">
  <?= Csrf::field() ?>
  <fieldset>
    <legend>Het nest</legend>
    <label>Ras</label>
    <div class="radio-row">
      <?php foreach (Breeds::choices($v['breed'] ?? null) as $k => $label): ?><label><input type="radio" name="breed" value="<?= $k ?>"<?= ($v['breed'] ?? '') === $k ? ' checked' : '' ?>> <?= e($label) ?></label><?php endforeach ?>
    </div>
    <label for="name">Naam of thema van het nest (optioneel)</label>
    <input id="name" name="name" value="<?= e($v['name'] ?? '') ?>" placeholder="Bijvoorbeeld: Sterrennest">
    <p class="hint">Laat u dit leeg, dan heet het nest bijvoorbeeld "Dalmatiërnest december 2026".</p>
    <label for="born">Geboortedatum</label>
    <input id="born" name="born" type="date" value="<?= e($v['born'] ?? '') ?>">
    <label for="expected">Of: verwachte datum (als de pups nog niet geboren zijn)</label>
    <input id="expected" name="expected" type="date" value="<?= e($v['expected'] ?? '') ?>">
    <label for="males">Aantal reutjes</label>
    <input id="males" name="males" type="number" min="0" max="20" value="<?= e((string) ($v['males'] ?? '0')) ?>">
    <label for="females">Aantal teefjes</label>
    <input id="females" name="females" type="number" min="0" max="20" value="<?= e((string) ($v['females'] ?? '0')) ?>">
    <label>Status</label>
    <div class="radio-row">
      <?php foreach (Breeds::STATUSES as $k => $label): ?><label><input type="radio" name="status" value="<?= $k ?>"<?= ($v['status'] ?? '') === $k ? ' checked' : '' ?>> <?= e($label) ?></label><?php endforeach ?>
    </div>
  </fieldset>
  <fieldset>
    <legend>Op de voorpagina</legend>
    <label class="check"><input type="checkbox" name="current" value="1"<?= ($v['current'] ?? true) ? ' checked' : '' ?>> Actueel nest (staat op de voorpagina)</label>
    <p class="hint">Er mogen meerdere nesten tegelijk actueel zijn. 9 weken na de geboorte verdwijnt een nest vanzelf van de voorpagina.</p>
    <?php if (($v['current'] ?? true) && !empty($v['born']) && !\Kennel\Content\LitterRepo::isCurrent(['current' => true, 'born' => $v['born']], \Kennel\Util\Dates::today())): ?>
    <p class="note">Dit nest is ouder dan 9 weken en staat daarom niet meer op de voorpagina.</p>
    <?php endif ?>
  </fieldset>
  <fieldset>
    <legend>De moeder</legend>
    <label for="mother_dog">Moeder</label>
    <p class="hint">Kies een van uw teven. De website toont altijd haar huidige naam en linkt naar haar pagina; zonder koppeling staat er "Onbekend".</p>
    <select id="mother_dog" name="mother_dog">
      <?php foreach ($mothers as $d): ?><option value="<?= e($d['slug']) ?>" data-name="<?= e($d['call_name']) ?>"<?= $mother['dog'] === $d['slug'] ? ' selected' : '' ?>><?= e($d['call_name']) ?> (<?= e(Breeds::label($d['breed'])) ?>)</option><?php endforeach ?>
      <option value=""<?= $mother['dog'] === null ? ' selected' : '' ?>>Onbekend (nog niet gekoppeld)</option>
    </select>
    <?php $own = null; foreach ($mothers as $d) { if ($d['slug'] === $mother['dog']) { $own = $d; } } ?>
    <p id="mother_link"<?= $own ? '' : ' hidden' ?>><a href="/beheer/honden/<?= e($own['slug'] ?? '') ?>#omschrijving">Omschrijving en gegevens van <span><?= e($own['call_name'] ?? '') ?></span> aanpassen →</a></p>
  </fieldset>
  <fieldset>
    <legend>De vader</legend>
    <label for="father_name">Naam van de vader</label>
    <input id="father_name" name="father_name" value="<?= e($father['name']) ?>" placeholder="Roepnaam">
    <label for="father_registered">Stamboomnaam (optioneel)</label>
    <input id="father_registered" name="father_registered" value="<?= e($father['registered_name']) ?>" placeholder="Bijv. Max van de Molen">
    <label>Gezondheid van de vader</label>
    <p class="hint">Links wat er getest is, rechts de uitslag. Laat de uitslag leeg als iets niet getest is; die regel wordt dan niet getoond.</p>
    <?php foreach ($fHealth as $h): ?>
    <div class="health-row">
      <input name="father_health_label[]" value="<?= e($h['label']) ?>" aria-label="Onderzoek" placeholder="Bijv. HD">
      <input name="father_health_value[]" value="<?= e($h['value']) ?>" aria-label="Uitslag" placeholder="Uitslag">
    </div>
    <?php endforeach ?>
  </fieldset>
  <fieldset>
    <legend>Omschrijving van het nest</legend>
    <p class="hint">Deze tekst staat op de pagina van het nest op de website (optioneel).</p>
    <textarea name="text" rows="7" aria-label="Omschrijving van het nest"><?= e($v['text'] ?? '') ?></textarea>
    <p class="hint">Een witregel begint een nieuwe alinea. **vet** maakt tekst vet.</p>
  </fieldset>
  <button class="btn big save" type="submit">Opslaan</button>
</form>
<?php if ($litter): ?>
<h2>Meer</h2>
<form method="post" action="/beheer/nesten/<?= e($litter['slug']) ?>/verbergen" class="inline"><?= Csrf::field() ?>
  <button class="btn light" type="submit"><?= $litter['hidden'] ? 'Nest weer tonen op de website' : 'Nest verbergen voor bezoekers' ?></button></form>
&nbsp; <a class="btn danger" href="/beheer/nesten/<?= e($litter['slug']) ?>/verwijder">Dit nest verwijderen…</a>
<?php endif ?>
