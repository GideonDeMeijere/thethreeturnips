<?php
declare(strict_types=1);
// Zero-dependency test runner: php tests/run.php [filter]
if (PHP_SAPI !== 'cli') {
    exit(1);
}
define('KENNEL_TESTING', true);
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/helpers.php';

$filter = $argv[1] ?? '';
foreach (glob(__DIR__ . '/*Test.php') as $file) {
    require_once $file;
}
$tests = array_filter(get_defined_functions()['user'], fn($f) => str_starts_with($f, 'test_'));
$pass = 0;
$fail = 0;
foreach ($tests as $t) {
    $rf = new ReflectionFunction($t);
    $label = basename($rf->getFileName(), '.php') . '::' . $rf->getName();
    if ($filter !== '' && stripos($label, $filter) === false) {
        continue;
    }
    try {
        $t();
        $pass++;
        echo "PASS $label\n";
    } catch (Throwable $e) {
        $fail++;
        echo "FAIL $label: " . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n";
    }
}
foreach ($GLOBALS['__tmp_dirs'] as $d) {
    rrmdir($d);
}
echo "\n$pass passed, $fail failed\n";
exit($fail > 0 || $pass === 0 ? 1 : 0);
