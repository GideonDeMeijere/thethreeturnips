<?php
declare(strict_types=1);

use Kennel\Store\JsonStore;

function test_jsonstore_roundtrip()
{
    $s = new JsonStore(tmp_dir());
    $s->write('content/dogs/zoe.json', ['call_name' => 'Zoë']);
    assert_same(['call_name' => 'Zoë'], $s->read('content/dogs/zoe.json'));
}

function test_jsonstore_missing_returns_default()
{
    $s = new JsonStore(tmp_dir());
    assert_same(['x' => 1], $s->read('nope.json', ['x' => 1]));
}

function test_jsonstore_rejects_traversal()
{
    $s = new JsonStore(tmp_dir());
    assert_throws(InvalidArgumentException::class, fn() => $s->read('../x.json'));
    assert_throws(InvalidArgumentException::class, fn() => $s->write('/etc/x.json', []));
}

function test_jsonstore_no_tmp_left()
{
    $d = tmp_dir();
    $s = new JsonStore($d);
    $s->write('a/b.json', ['k' => 'v']);
    assert_same(['b.json'], array_values(array_diff(scandir("$d/a"), ['.', '..', 'b.json.lock'])));
}

function test_jsonstore_list_and_delete()
{
    $s = new JsonStore(tmp_dir());
    $s->write('d/b.json', []);
    $s->write('d/a.json', []);
    assert_same(['a', 'b'], $s->list('d'));
    $s->delete('d/a.json');
    assert_same(['b'], $s->list('d'));
    assert_same([], $s->list('missing'));
}

function test_jsonstore_concurrent_updates()
{
    $d = tmp_dir();
    $boot = realpath(__DIR__ . '/../src/bootstrap.php');
    $code = '<?php require ' . var_export($boot, true) . '; $s = new Kennel\Store\JsonStore(' . var_export($d, true) . ');'
        . 'for ($i = 0; $i < 50; $i++) { $s->update("l.json", function ($x) use ($i) { $x["ids"][] = getmypid() . "-" . $i; return $x; }, ["ids" => []]); }';
    file_put_contents("$d/worker.php", $code);
    $procs = [];
    for ($p = 0; $p < 2; $p++) {
        $procs[] = proc_open([PHP_BINARY, "$d/worker.php"], [], $pipes);
    }
    foreach ($procs as $pr) {
        proc_close($pr);
    }
    $data = json_decode(file_get_contents("$d/l.json"), true, 512, JSON_THROW_ON_ERROR);
    assert_same(100, count($data['ids']));
    assert_same(100, count(array_unique($data['ids'])));
}
