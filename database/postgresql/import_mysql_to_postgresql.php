<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Dotenv\Dotenv;

Dotenv::createImmutable(dirname(__DIR__, 2))->safeLoad();

$sqlFile = __DIR__ . '/sges_postgresql.sql';
if (!is_file($sqlFile)) {
    passthru('php ' . escapeshellarg(__DIR__ . '/convert_mysql_dump.php'), $exitCode);
    if ($exitCode !== 0) {
        exit($exitCode);
    }
}

$host = $_ENV['DB_HOST'] ?? '127.0.0.1';
$port = $_ENV['DB_PORT'] ?? '5432';
$database = $_ENV['DB_DATABASE'] ?? 'sges';
$username = $_ENV['DB_USER'] ?? ($_ENV['DB_USERNAME'] ?? '');
$password = $_ENV['DB_PASSWORD'] ?? '';

try {
    $pdo = new PDO(
        "pgsql:host={$host};port={$port};dbname={$database}",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $pdo->beginTransaction();
    $sql = file_get_contents($sqlFile);
    foreach (array_filter(array_map('trim', preg_split('/;\s*(?:\R|$)/', $sql ?: ''))) as $statement) {
        if ($statement !== '' && str_starts_with($statement, '--') === false) {
            $pdo->exec($statement);
        }
    }
    $pdo->commit();
    echo "Import PostgreSQL termine.\n";
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Erreur d'import: " . $exception->getMessage() . "\n");
    exit(1);
}
