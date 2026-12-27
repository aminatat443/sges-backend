<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class Migrator
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Les instructions DDL (CREATE TABLE...) provoquent un commit implicite sous
     * MySQL/MariaDB : elles ne sont pas transactionnelles, donc chaque migration
     * s'execute directement, sans begin/rollBack qui serait trompeur.
     */
    public function run(): array
    {
        $this->ensureMigrationsTable();
        $applied = $this->appliedMigrations();
        $executed = [];

        foreach ($this->pendingMigrations($applied) as $file) {
            $sql = file_get_contents(self::migrationsPath() . '/' . $file);
            $this->pdo->exec($sql);

            $stmt = $this->pdo->prepare('INSERT INTO migrations (migration) VALUES (:migration)');
            $stmt->execute(['migration' => $file]);

            $executed[] = $file;
        }

        return $executed;
    }

    private function ensureMigrationsTable(): void
    {
        $this->pdo->exec(<<<SQL
            CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(255) NOT NULL,
                executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            SQL);
    }

    private function appliedMigrations(): array
    {
        return $this->pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
    }

    private function pendingMigrations(array $applied): array
    {
        $files = glob(self::migrationsPath() . '/*.sql') ?: [];
        $names = array_map('basename', $files);
        sort($names);

        return array_values(array_diff($names, $applied));
    }

    private static function migrationsPath(): string
    {
        return SGES_ROOT . '/backend/database/migrations';
    }
}
