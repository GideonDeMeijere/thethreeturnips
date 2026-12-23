<?php
declare(strict_types=1);
// Gebruik: php bin/set-password.php <gebruikersnaam>
// Stelt de beheerlogin in (in config/config.php, dat niet in Git staat).
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$user = $argv[1] ?? '';
if ($user === '') {
    fwrite(STDERR, "Gebruik: php bin/set-password.php <gebruikersnaam>\n");
    exit(1);
}
$ask = static function (string $prompt): string {
    fwrite(STDOUT, $prompt);
    $tty = stream_isatty(STDIN);
    if ($tty) {
        shell_exec('stty -echo');
    }
    $v = rtrim((string) fgets(STDIN), "\r\n");
    if ($tty) {
        shell_exec('stty echo');
        fwrite(STDOUT, "\n");
    }
    return $v;
};
$p1 = $ask('Nieuw wachtwoord (minstens 10 tekens): ');
$p2 = $ask('Nogmaals: ');
if ($p1 !== $p2 || mb_strlen($p1) < 10) {
    fwrite(STDERR, "Wachtwoorden verschillen of zijn te kort. Er is niets veranderd.\n");
    exit(1);
}
$file = __DIR__ . '/../config/config.php';
if (!is_file($file)) {
    copy(__DIR__ . '/../config/config.example.php', $file);
}
$config = require $file;
$hash = password_hash($p1, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
if (!empty($config['db'])) {
    // Met MySQL staat het beheeraccount in de database.
    require_once __DIR__ . '/../src/bootstrap.php';
    $db = new Kennel\Store\DbStore((array) $config['db'], (string) $config['data_dir']);
    $db->createTables();
    $db->setAdmin($user, $hash);
    echo "Wachtwoord voor '$user' is ingesteld (in de database).\n";
    exit(0);
}
$config['admin_user'] = $user;
$config['admin_password_hash'] = $hash;
$code = "<?php\n// Gegenereerd door bin/set-password.php. Staat NIET in Git.\nreturn " . var_export($config, true) . ";\n";
file_put_contents($file, $code, LOCK_EX);
@chmod($file, 0640);
echo "Wachtwoord voor '$user' is ingesteld.\n";
