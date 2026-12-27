<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Dotenv\Dotenv;

Dotenv::createImmutable(dirname(__DIR__, 2))->safeLoad();

try {
    $pdo = new PDO(
        sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            $_ENV['DB_HOST'] ?? '127.0.0.1',
            $_ENV['DB_PORT'] ?? '5432',
            $_ENV['DB_DATABASE'] ?? 'sges'
        ),
        $_ENV['DB_USER'] ?? ($_ENV['DB_USERNAME'] ?? ''),
        $_ENV['DB_PASSWORD'] ?? '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $tables = $pdo->query("
        SELECT tablename
        FROM pg_tables
        WHERE schemaname = 'public'
        ORDER BY tablename
    ")->fetchAll(PDO::FETCH_COLUMN);

    foreach ($tables as $table) {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM "' . str_replace('"', '""', $table) . '"')->fetchColumn();
        echo "{$table}: {$count}\n";
    }

    $violations = $pdo->query("
        SELECT conname
        FROM pg_constraint
        WHERE NOT convalidated
    ")->fetchAll(PDO::FETCH_COLUMN);

    if ($violations !== []) {
        fwrite(STDERR, "Contraintes non validees: " . implode(', ', $violations) . "\n");
        exit(2);
    }

    echo "Integrite structurelle PostgreSQL valide.\n";
} catch (PDOException $exception) {
    fwrite(STDERR, "Erreur de verification: " . $exception->getMessage() . "\n");
    exit(1);
}
