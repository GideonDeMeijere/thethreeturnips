<?php
declare(strict_types=1);

namespace Kennel\View;

/**
 * Very small text formatting for texts typed in the admin:
 * blank line = new paragraph, newline = <br>, **bold**, [text](url).
 * Everything is escaped first; only these patterns produce HTML.
 */
final class Markup
{
    public static function toHtml(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        if ($text === '') {
            return '';
        }
        $paras = preg_split('/\n\s*\n/', $text) ?: [];
        $out = [];
        foreach ($paras as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            $html = htmlspecialchars($p, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html = preg_replace_callback('/\[([^\]\n]+)\]\(([^)\s]+)\)/', [self::class, 'link'], $html) ?? $html;
            $html = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/', '<strong>$1</strong>', $html) ?? $html;
            $html = str_replace("\n", '<br>', $html);
            $out[] = "<p>$html</p>";
        }
        return implode("\n", $out);
    }

    /** @param array<int,string> $m (already escaped) */
    private static function link(array $m): string
    {
        $label = $m[1];
        $url = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
        if (!preg_match('#^(https?://|mailto:|tel:|/)#i', $url) || str_starts_with($url, '//')) {
            return $m[0];
        }
        $href = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $rel = preg_match('#^https?://#i', $url) ? ' rel="noopener"' : '';
        return '<a href="' . $href . '"' . $rel . '>' . $label . '</a>';
    }
}
