<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

use App\Services\Database;
use App\Services\Migrator;

$migrator = new Migrator(Database::getConnection());
$executed = $migrator->run();

if ($executed === []) {
    echo 'Aucune migration en attente.' . PHP_EOL;
    exit(0);
}

foreach ($executed as $migration) {
    echo "Migration executee : {$migration}" . PHP_EOL;
}
