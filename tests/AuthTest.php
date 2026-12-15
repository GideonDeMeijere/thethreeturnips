<?php
declare(strict_types=1);

use Kennel\Auth\Auth;
use Kennel\Auth\Csrf;
use Kennel\Auth\RateLimiter;

function auth_fixture(): array
{
    $d = tmp_dir();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    $_SESSION = [];
    $cfg = ['admin_user' => 'oma', 'admin_password_hash' => password_hash('geheim-123', PASSWORD_DEFAULT), 'data_dir' => $d, 'force_https' => false];
    $rl = new RateLimiter("$d/state/ratelimit.json");
    return [new Auth($cfg, $rl, "$d/state/auth.log"), $rl, $d];
}

function test_auth_ok_and_invalid()
{
    [$a] = auth_fixture();
    assert_same('invalid', $a->attempt('oma', 'fout', '1.2.3.4'));
    assert_same(false, $a->check());
    assert_same('invalid', $a->attempt('opa', 'geheim-123', '1.2.3.4'));
    assert_same('ok', $a->attempt('oma', 'geheim-123', '1.2.3.4'));
    assert_same(true, $a->check());
    $a->logout();
    assert_same(false, $a->check());
}

function test_auth_lockout_after_five()
{
    [$a, $rl] = auth_fixture();
    for ($i = 0; $i < 5; $i++) {
        assert_same('invalid', $a->attempt('oma', 'fout', '9.9.9.9'));
    }
    assert_same('blocked', $a->attempt('oma', 'geheim-123', '9.9.9.9'));
    assert_same(false, $a->check());
    assert_same('ok', $a->attempt('oma', 'geheim-123', '8.8.8.8'), 'other IP unaffected');
    assert_same(true, $rl->isBlocked('9.9.9.9'));
    assert_same(false, $rl->isBlocked('9.9.9.9', time() + 901));
}

function test_auth_empty_hash_never_logs_in()
{
    [, $rl, $d] = auth_fixture();
    $a = new Auth(['admin_user' => '', 'admin_password_hash' => '', 'data_dir' => $d], $rl, "$d/state/auth.log");
    assert_same('invalid', $a->attempt('', '', '1.1.1.1'));
}

function test_auth_log_has_no_password()
{
    [$a, , $d] = auth_fixture();
    $a->attempt('oma', 'fout-wachtwoord', '1.2.3.4');
    $a->attempt('oma', 'geheim-123', '1.2.3.4');
    $log = file_get_contents("$d/state/auth.log");
    assert_same(2, substr_count($log, "\n"));
    assert_true(!str_contains($log, 'fout-wachtwoord') && !str_contains($log, 'geheim-123'));
    assert_true(str_contains($log, '1.2.3.4') && str_contains($log, 'invalid') && str_contains($log, 'ok'));
}

function test_csrf()
{
    $_SESSION = [];
    $t = Csrf::token();
    assert_same(64, strlen($t));
    assert_same($t, Csrf::token());
    assert_true(Csrf::verify($t));
    assert_same(false, Csrf::verify(null));
    assert_same(false, Csrf::verify(''));
    assert_same(false, Csrf::verify(str_repeat('a', 64)));
}
