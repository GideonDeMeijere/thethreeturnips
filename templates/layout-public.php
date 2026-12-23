<?php
use Kennel\View\Markup;
$base = rtrim((string) ($app->config['base_url'] ?? ''), '/');
$menu = ['home' => ['/', 'Home'], 'honden' => ['/honden', 'Onze honden'], 'nesten' => ['/nesten', 'Nesten'], 'rasinformatie' => ['/rasinformatie', 'Rasinformatie'], 'over-ons' => ['/over-ons', 'Over ons'], 'contact' => ['/contact', 'Contact']];
// Submenu's (bij aanwijzen); op de telefoon staan dezelfde pagina's als knoppen op de pagina zelf.
$subs = ['honden' => [], 'over-ons' => ['/over-ons/herplaatsers' => 'Herplaatsers']];
foreach (\Kennel\Content\Breeds::PAGES as $page => $breed) { $subs['honden']["/honden/$page"] = \Kennel\Content\Breeds::PLURAL[$breed]; }
// Informatiepagina's; een diepere laag (HD en Doofheid onder Dalmatiër) klapt opzij uit.
// Per ras klapt opzij uit: Rasinformatie (de pagina van het ras zelf) en Gezondheid.
foreach (\Kennel\Content\InfoPages::nodes() as $u => $n) {
    if ($n['depth'] === 1) { $subs[explode('/', $u)[1]][$u] = [$n['title'], isset($n['pages']) ? [$u => $n['tab'] ?? $n['title']] : []]; }
    if ($n['depth'] === 2) { $subs[explode('/', $u)[1]][$n['parent']][1][$u] = $n['title']; }
}
$c = $site['contact'] ?? [];
?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> – <?= e(KENNEL_NAME) ?></title>
<meta name="description" content="<?= e($description ?? '') ?>">
<meta property="og:title" content="<?= e($title) ?> – <?= e(KENNEL_NAME) ?>">
<meta property="og:description" content="<?= e($description ?? '') ?>">
<meta property="og:type" content="website">
<?php if (!empty($ogImage)): ?><meta property="og:image" content="<?= e($base . $ogImage) ?>">
<?php endif ?>
<link rel="icon" href="/assets/img/logo-1966b-160.png" type="image/png">
<link rel="preload" href="/assets/fonts/poppins-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/css/site.css">
<script src="/assets/js/lightbox.js" defer></script>
</head>
<body>
<a class="skip" href="#inhoud">Naar de inhoud</a>
<header class="site-header">
  <div class="wrap">
    <a class="logo" href="/" aria-label="Kennel Of The Three Turnip's, naar de voorpagina"><img src="/assets/img/logo-1966b-160.png" alt="" width="64" height="64"><span class="logo-txt" aria-hidden="true"><span class="logo-pre">Kennel</span><b>Of The Three Turnip's</b><span class="logo-tag">Dalmatiërs &amp; Whippets</span></span></a>
    <nav aria-label="Hoofdmenu">
      <?php foreach ($menu as $key => [$href, $label]): $link = '<a href="' . $href . '"' . ($active === $key ? ' class="on" aria-current="page"' : '') . '>' . e($label) . '</a>'; ?>
      <?php if (isset($subs[$key])): ?><div class="has-sub"><?= $link ?><div class="sub"><?php foreach ($subs[$key] as $subHref => $subLabel): [$subText, $deeper] = is_array($subLabel) ? $subLabel : [$subLabel, []]; ?><?php if ($deeper): ?><div class="has-sub2"><a href="<?= e($subHref) ?>"><?= e($subText) ?></a><div class="sub2"><?php foreach ($deeper as $h2 => $t2): ?><a href="<?= e($h2) ?>"><?= e($t2) ?></a><?php endforeach ?></div></div><?php else: ?><a href="<?= e($subHref) ?>"><?= e($subText) ?></a><?php endif ?><?php endforeach ?></div></div>
      <?php else: ?><?= $link ?><?php endif ?>
      <?php endforeach ?>
    </nav>
    <script src="/assets/js/nav.js"></script>
  </div>
</header>
<main id="inhoud">
<?= $content ?>
</main>
<footer class="site-footer">
  <div class="wrap cols">
    <div>
      <h2>Contact</h2>
      <p>
        <?php if (!empty($c['phone'])): ?><a href="<?= e(tel_href($c['phone'])) ?>"><?= e($c['phone']) ?></a><br><?php endif ?>
        <?php if (!empty($c['email'])): ?><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a><br><?php endif ?>
        <?php foreach (\Kennel\Content\SiteRepo::addressLines($c) as $i => $line): ?><?= $i ? '<br>' : '' ?><?= e($line) ?><?php endforeach ?>
        <?php if (empty($c['phone']) && empty($c['email']) && !\Kennel\Content\SiteRepo::addressLines($c)): ?><a href="/contact">Naar de contactpagina</a><?php endif ?>
      </p>
    </div>
    <div>
      <h2>Snel naar</h2>
      <p><a href="/honden">Onze honden</a><br><a href="/nesten">Nesten</a><br><a href="/over-ons">Over ons</a></p>
    </div>
    <div class="member">
      <h2>Lid van</h2>
      <div class="clubs">
        <a class="club" href="https://www.ncdh.nl/" rel="noopener"><img src="/assets/img/ncdh-logo.png" alt="" width="90" height="92" loading="lazy"><span>Nederlandse Club voor Dalmatische Honden</span></a>
        <a class="club" href="https://nederlandsewhippetclub.nl/" rel="noopener"><img class="club-square" src="/assets/img/nwc-logo.png" alt="" width="64" height="64" loading="lazy"><span>Nederlandse Whippet Club</span></a>
      </div>
    </div>
  </div>
  <div class="wrap copy">© <?= date('Y') ?> <?= e(KENNEL_NAME) ?></div>
</footer>
</body>
</html>
