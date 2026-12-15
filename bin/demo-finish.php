<?php
declare(strict_types=1);
// Maakt de gespiegelde demo af: php bin/demo-finish.php <demomap> <map met handleiding-screenshots>
// Hernoemt pagina's met ?dagen=alle, zet een demobalk bovenaan elke pagina en voegt een rondleiding door het beheer toe.
if (PHP_SAPI !== 'cli' || $argc < 3) {
    exit(1);
}
[$_, $out, $shots] = $argv;
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($out, FilesystemIterator::SKIP_DOTS));
$html = [];
foreach ($files as $f) {
    $p = $f->getPathname();
    if (str_contains($p, '?dagen=alle')) {
        $new = str_replace('?dagen=alle', '-alle', $p);
        rename($p, $new);
        $p = $new;
    }
    if (str_ends_with($p, '.html')) {
        $html[] = $p;
    }
}
$bar = 'background:#1E2A44;color:#fff;font:14px/1.4 Poppins,system-ui,sans-serif;padding:8px 16px;text-align:center';
$link = 'color:#9DBDF5;font-weight:600';
foreach ($html as $p) {
    $rel = substr($p, strlen(rtrim($out, '/')) + 1);
    $up = str_repeat('../', substr_count($rel, '/'));
    $s = file_get_contents($p);
    $s = str_replace('%3Fdagen=alle', '-alle', $s);
    $s = preg_replace('~</title>~', '</title><meta name="robots" content="noindex">', $s, 1);
    $s = preg_replace('~(<body[^>]*>)~', '$1<div style="' . $bar . '">Demo met voorbeeldinhoud: foto\'s, honden en teksten zijn nep. <a href="'
        . $up . 'beheer-rondleiding.html" style="' . $link . '">Bekijk ook het beheergedeelte</a></div>', $s, 1);
    file_put_contents($p, $s);
}
@mkdir("$out/rondleiding");
foreach (glob("$shots/*.png") as $png) {
    copy($png, "$out/rondleiding/" . basename($png));
}
$steps = [
    ['1-inloggen', 'Inloggen', 'Eén keer inloggen met naam en wachtwoord; daarna blijft de laptop 30 dagen ingelogd.'],
    ['2-startscherm', 'Het startscherm', 'Grote knoppen voor foto\'s toevoegen, nesten, honden en teksten. Plus prullenbak en back-up.'],
    ['3-fotos-toevoegen', 'Foto\'s toevoegen (elke dag)', 'Kies het nest en de dag, selecteer alle foto\'s tegelijk en klik op versturen. De foto\'s worden verkleind en één voor één verstuurd, met voortgangsbalk.'],
    ['4-nesten', 'Nesten', 'Overzicht van alle nesten, met knoppen om te wijzigen, foto\'s te beheren of te verbergen.'],
    ['5-nieuw-nest', 'Een nieuw nest', 'Ras, ouders, geboortedatum, status en één tekst voor het hele nest.'],
];
$head = explode('<body', file_get_contents("$out/index.html"))[0];
$head = preg_replace('~<title>.*?</title>~s', '<title>Rondleiding beheer – Kennel Of The Three Turnips</title>', $head);
$body = '<body><div style="' . $bar . '">Demo · <a href="index.html" style="' . $link . '">Terug naar de website</a></div>'
    . '<main style="max-width:1000px;margin:0 auto;padding:32px 16px"><h1>Rondleiding: het beheergedeelte</h1>'
    . '<p>Op de echte site beheert het stel alles zelf via <code>/beheer</code>. In deze demo kan dat niet (daar is de PHP-server voor nodig); hieronder zie je hoe het eruitziet.</p>';
foreach ($steps as [$f, $t, $d]) {
    $body .= "<section style=\"margin:40px 0\"><h2>$t</h2><p>$d</p><img src=\"rondleiding/$f.png\" alt=\"$t\" style=\"width:100%;height:auto;border:1px solid #ddd;border-radius:8px\"></section>";
}
file_put_contents("$out/beheer-rondleiding.html", $head . $body . '</main></body></html>');
file_put_contents("$out/robots.txt", "User-agent: *\nDisallow: /\n");
