<?php
declare(strict_types=1);

namespace Kennel\Auth;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verify(?string $token): bool
    {
        $known = $_SESSION['csrf'] ?? null;
        return is_string($known) && is_string($token) && $token !== '' && hash_equals($known, $token);
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf" value="' . self::token() . '">';
    }
}
