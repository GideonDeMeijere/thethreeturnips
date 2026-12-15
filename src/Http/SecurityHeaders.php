<?php
declare(strict_types=1);

namespace Kennel\Http;

final class SecurityHeaders
{
    /** @return string[] */
    public static function apply(bool $https): array
    {
        $h = [
            "Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'",
            'X-Content-Type-Options: nosniff',
            'Referrer-Policy: strict-origin-when-cross-origin',
            'Permissions-Policy: camera=(), microphone=(), geolocation=()',
            'X-Frame-Options: DENY',
        ];
        if ($https) {
            $h[] = 'Strict-Transport-Security: max-age=31536000';
        }
        return $h;
    }
}
