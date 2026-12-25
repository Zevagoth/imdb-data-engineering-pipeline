<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "Enable pdo_sqlite in php.ini and run this command again.\n");
    exit(1);
}
$path = __DIR__ . '/club.sqlite';
if (file_exists($path)) {
    fwrite(STDERR, "club.sqlite already exists. To start over, move it to a backup first.\n");
    exit(1);
}
$db = new PDO('sqlite:' . $path);
$db->exec(file_get_contents(__DIR__ . '/schema.sql'));
echo "Created a demo week with four students and six screenings.\n";
