<?php
declare(strict_types=1);

namespace Kennel\View;

/**
 * Very small text formatting for texts typed in the admin:
 * blank line = new paragraph, newline = <br>, **bold**, [text](url),
 * a line "## Kop" = subheading (h3), lines "* punt" or "- punt" = bullet list.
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
            // Within a paragraph: headings and list items start a block of their own.
            $blocks = [];
            foreach (explode("\n", trim($p)) as $line) {
                $type = preg_match('/^##\s+\S/', $line) ? 'h' : (preg_match('/^[*-]\s+\S/', $line) ? 'li' : 'p');
                $last = count($blocks) - 1;
                if ($type !== 'h' && $last >= 0 && $blocks[$last][0] === $type) {
                    $blocks[$last][1][] = $line;
                } else {
                    $blocks[] = [$type, [$line]];
                }
            }
            foreach ($blocks as [$type, $lines]) {
                if ($type === 'h') {
                    $out[] = '<h3>' . self::inline(trim(substr($lines[0], 2))) . '</h3>';
                } elseif ($type === 'li') {
                    $items = array_map(fn($l) => '<li>' . self::inline(trim(substr(ltrim($l), 1))) . '</li>', $lines);
                    $out[] = '<ul>' . implode('', $items) . '</ul>';
                } elseif (trim(implode("\n", $lines)) !== '') {
                    $out[] = '<p>' . str_replace("\n", '<br>', self::inline(trim(implode("\n", $lines)))) . '</p>';
                }
            }
        }
        return implode("\n", $out);
    }

    /** Escape, then links and **bold**. */
    private static function inline(string $text): string
    {
        $html = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = preg_replace_callback('/\[([^\]\n]+)\]\(([^)\s]+)\)/', [self::class, 'link'], $html) ?? $html;
        return preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/', '<strong>$1</strong>', $html) ?? $html;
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
