<?php
declare(strict_types=1);

use Kennel\View\Markup;
use Kennel\View\View;

function test_markup_paragraphs_and_br() { assert_same("<p>a<br>b</p>\n<p>c</p>", Markup::toHtml("a\nb\n\nc")); }
function test_markup_bold() { assert_same('<p>een <strong>vet</strong> woord</p>', Markup::toHtml('een **vet** woord')); }
function test_markup_unclosed_bold_literal() { assert_same('<p>a **b</p>', Markup::toHtml('a **b')); }
function test_markup_link_allowed()
{
    assert_same('<p><a href="https://ncdh.nl" rel="noopener">NCDH</a></p>', Markup::toHtml('[NCDH](https://ncdh.nl)'));
    assert_same('<p><a href="/contact">contact</a></p>', Markup::toHtml('[contact](/contact)'));
    assert_same('<p><a href="tel:0612345678">bel</a></p>', Markup::toHtml('[bel](tel:0612345678)'));
}
function test_markup_js_link_blocked() { $h = Markup::toHtml('[x](javascript:alert(1))'); assert_true(!str_contains($h, '<a'), $h); }
function test_markup_escapes_html() { assert_same('<p>&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;</p>', Markup::toHtml('<script>alert("x")</script>')); }
function test_markup_empty() { assert_same('', Markup::toHtml("  \n ")); }
function test_markup_link_attr_injection() { $h = Markup::toHtml('[x](https://a.nl/" onmouseover="b)'); assert_true(!str_contains($h, '" onmouseover'), $h); }

function test_view_render_with_layout()
{
    $d = tmp_dir();
    file_put_contents("$d/page.php", '<b><?= e($name) ?></b>');
    file_put_contents("$d/layout.php", '<main><?= $content ?></main>');
    $v = new View($d);
    assert_same('<main><b>&lt;i&gt;</b></main>', $v->render('page', ['name' => '<i>'], 'layout'));
}

// Tussenkop met "## " en een opsomming met "* " (of "- ").
function test_markup_heading_and_list()
{
    assert_same("<h3>Over het ras</h3>\n<p>tekst</p>", Markup::toHtml("## Over het ras\ntekst"));
    assert_same("<ul><li><strong>Een:</strong> a</li><li>twee</li></ul>", Markup::toHtml("* **Een:** a\n- twee"));
    assert_same("<p>inleiding</p>\n<ul><li>a</li></ul>", Markup::toHtml("inleiding\n* a"));
    // ook hier wordt alles eerst ge-escaped
    assert_same("<h3>&lt;b&gt;</h3>", Markup::toHtml("## <b>"));
    assert_same("<ul><li>&lt;script&gt;</li></ul>", Markup::toHtml("* <script>"));
}
