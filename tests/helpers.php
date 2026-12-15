<?php
declare(strict_types=1);

final class AssertionFailed extends Exception {}

function assert_same($expected, $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new AssertionFailed(($msg ? "$msg: " : '') . 'expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function assert_true($cond, string $msg = ''): void
{
    if ($cond !== true) {
        throw new AssertionFailed($msg ?: 'expected true');
    }
}

function assert_throws(string $class, callable $fn, ?string $message = null): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!($e instanceof $class)) {
            throw new AssertionFailed("expected $class, got " . get_class($e) . ': ' . $e->getMessage());
        }
        if ($message !== null && $e->getMessage() !== $message) {
            throw new AssertionFailed("expected message '$message', got '" . $e->getMessage() . "'");
        }
        return;
    }
    throw new AssertionFailed("expected $class to be thrown");
}

$GLOBALS['__tmp_dirs'] = [];
function tmp_dir(): string
{
    $d = sys_get_temp_dir() . '/kt-' . bin2hex(random_bytes(6));
    mkdir($d, 0775, true);
    $GLOBALS['__tmp_dirs'][] = $d;
    return $d;
}

function rrmdir(string $d): void
{
    if (!is_dir($d)) {
        return;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() && !$f->isLink() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($d);
}
