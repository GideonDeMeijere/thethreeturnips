<?php if ($written): ?>
<h1>De website is geïnstalleerd</h1>
<div class="flash" role="status">Klaar. De installatiepagina is nu uitgeschakeld.</div>
<p class="lead"><?php if ($kept): ?>De inhoud die al op de hosting stond, is bewaard.<?php elseif ($choice === 'leeg'): ?>De site is leeg: vul de teksten, honden en nesten in via het beheer.<?php else: ?>De site begint met de inhoud van de testsite.<?php endif ?></p>
<?php if (!empty($mysql)): ?><p>De teksten, honden, nesten en het beheeraccount staan in de MySQL-database.</p><?php endif ?>
<p><a class="btn big" href="/beheer">Naar het beheer</a> &nbsp; <a href="/">Bekijk de website</a></p>
<?php else: ?>
<h1>Nog één stap</h1>
<div class="errors" role="alert">De instellingen konden niet automatisch worden opgeslagen (de map is niet schrijfbaar).</div>
<p class="lead">Maak met het bestandsbeheer van de hosting het bestand <strong><?= e($configFile) ?></strong> aan, met precies deze inhoud. Ververs daarna deze pagina.</p>
<textarea class="install-config" readonly rows="12" aria-label="Inhoud van het instellingenbestand"><?= e($config) ?></textarea>
<p class="help"><?php if (!empty($mysql)): ?>Deze tekst bevat het wachtwoord van de database: deel hem met niemand en zet hem nooit in Git.<?php else: ?>Deze tekst bevat geen wachtwoord, alleen een versleutelde versie ervan. Sla hem niet op in Git.<?php endif ?></p>
<?php endif ?>
