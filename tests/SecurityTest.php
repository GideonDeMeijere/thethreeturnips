<?php
declare(strict_types=1);

use Kennel\Http\HttpsRedirect;

// De doorverwijzing naar https mag nooit naar een host gaan die de bezoeker zelf meestuurt (Host-header).
function test_security_https_redirect_uses_configured_host()
{
    $cfg = ['base_url' => 'https://www.thethreeturnips.nl'];
    assert_same('https://www.thethreeturnips.nl/nesten?x=1', HttpsRedirect::target($cfg, '/nesten?x=1', 'evil.example'));
}

function test_security_https_redirect_without_base_url_uses_clean_host()
{
    assert_same('https://localhost/', HttpsRedirect::target(['base_url' => ''], '/', 'localhost'));
    // Rare tekens en een vreemd pad vormen nooit een ander adres
    assert_same('https://ab.nl/', HttpsRedirect::target([], '//evil.example/x', "ab.nl\r\nX: y"));
}

function test_security_https_redirect_keeps_only_path_and_query()
{
    $cfg = ['base_url' => 'https://www.thethreeturnips.nl/'];
    assert_same('https://www.thethreeturnips.nl/beheer', HttpsRedirect::target($cfg, '/beheer', 'x'));
    assert_same('https://www.thethreeturnips.nl/', HttpsRedirect::target($cfg, 'http://evil.example/', 'x'));
}

function test_security_error_page_has_no_inline_style()
{
    $html = HttpsRedirect::errorPage();
    assert_true(!str_contains($html, 'style='), 'CSP blokkeert inline stijl');
    assert_true(str_contains($html, 'Er ging iets mis'));
}

// Staat de hele map in de webroot (FTP), dan stuurt de .htaccess in de hoofdmap alles naar public/.
function test_security_root_htaccess_routes_everything_to_public()
{
    $root = (string) file_get_contents(__DIR__ . '/../.htaccess');
    assert_true(str_contains($root, 'RewriteRule ^(.*)$ public/$1 [L]'), 'alles naar public/');
    assert_true(str_contains($root, 'RewriteRule (^|/)\. - [F,L]'), 'verborgen bestanden geweigerd');
    $pub = (string) file_get_contents(__DIR__ . '/../public/.htaccess');
    assert_true(str_contains($pub, '!^(/public)?/index\.php$'), 'index.php ook via /public/');
}

// Testsite: het testwachtwoord raden wordt na een paar pogingen per adres geblokkeerd.
function test_security_demo_worker_limits_password_guessing()
{
    $w = (string) file_get_contents(__DIR__ . '/../demo/worker/index.js');
    assert_true(str_contains($w, 'MAX_FAILS'), 'grens op mislukte pogingen');
    assert_true(str_contains($w, 'cf-connecting-ip'), 'per bezoekersadres');
    assert_true(str_contains($w, '429'), 'te veel pogingen geeft 429');
}
