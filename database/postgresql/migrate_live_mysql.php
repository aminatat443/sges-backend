<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Dotenv\Dotenv;

$projectRoot = dirname(__DIR__, 2);
Dotenv::createImmutable($projectRoot)->safeLoad();

$sourceHost = $_ENV['MYSQL_HOST'] ?? 'localhost';
$sourcePort = $_ENV['MYSQL_PORT'] ?? '3306';
$sourceDatabase = $_ENV['MYSQL_DATABASE'] ?? 'sgess';
$sourceUsername = $_ENV['MYSQL_USER'] ?? 'root';
$sourcePassword = $_ENV['MYSQL_PASSWORD'] ?? '';
$targetHost = $_ENV['DB_HOST'] ?? '';
$targetPort = $_ENV['DB_PORT'] ?? '5432';
$targetDatabase = $_ENV['DB_DATABASE'] ?? 'sges';
$targetUsername = $_ENV['DB_USER'] ?? ($_ENV['DB_USERNAME'] ?? 'root');
$targetPassword = $_ENV['DB_PASSWORD'] ?? '';
$excludedTables = ['jetons_rafraichissement', 'tentatives_connexion'];

$quoteIdentifier = static fn(string $identifier): string =>
    '"' . str_replace('"', '""', $identifier) . '"';

try {
    $source = new PDO(
        "mysql:host={$sourceHost};port={$sourcePort};dbname={$sourceDatabase};charset=utf8mb4",
        $sourceUsername,
        $sourcePassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    $targetDsn = 'pgsql:' . ($targetHost !== '' ? "host={$targetHost};" : '')
        . "port={$targetPort};dbname={$targetDatabase}";
    $target = new PDO(
        $targetDsn,
        $targetUsername,
        $targetPassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    if ($sourceDatabase === $targetDatabase) {
        throw new RuntimeException('Les bases source et cible doivent avoir des noms distincts.');
    }

    $existingTables = (int) $target->query(
        "SELECT COUNT(*) FROM pg_tables WHERE schemaname = 'public'"
    )->fetchColumn();
    if ($existingTables !== 0) {
        throw new RuntimeException(
            "La base cible {$targetDatabase} contient deja des tables; aucune donnee n'a ete modifiee."
        );
    }

    $sqlFile = __DIR__ . '/sges_postgresql.sql';
    if (!is_file($sqlFile)) {
        throw new RuntimeException('Le schema PostgreSQL genere est introuvable.');
    }

    $schema = file_get_contents($sqlFile);
    if ($schema === false) {
        throw new RuntimeException('Impossible de lire le schema PostgreSQL genere.');
    }

    $schema = preg_replace('/^\s*--.*$/m', '', $schema);
    $schema = preg_replace('/^\s*INSERT INTO\b.*;\s*$/m', '', $schema);
    if ($schema === null) {
        throw new RuntimeException('Impossible de preparer le schema PostgreSQL.');
    }

    $schemaStatements = array_filter(
        array_map('trim', preg_split('/;\s*(?:\R|$)/', $schema) ?: [])
    );
    $foreignKeyStatements = [];

    $source->beginTransaction();
    $target->beginTransaction();

    foreach ($schemaStatements as $statement) {
        if (preg_match('/^ALTER TABLE .* ADD CONSTRAINT .* FOREIGN KEY\b/i', $statement)) {
            $foreignKeyStatements[] = $statement;
            continue;
        }
        $target->exec($statement);
    }

    $sourceTables = $source->query(
        'SELECT table_name FROM information_schema.tables '
        . 'WHERE table_schema = DATABASE() AND table_type = \'BASE TABLE\' ORDER BY table_name'
    )->fetchAll(PDO::FETCH_COLUMN);
    $targetTables = $target->query(
        "SELECT tablename FROM pg_tables WHERE schemaname = 'public' AND tablename <> 'migrations_postgresql' "
        . 'ORDER BY tablename'
    )->fetchAll(PDO::FETCH_COLUMN);

    if ($sourceTables !== $targetTables) {
        throw new RuntimeException('Les tables source et cible ne correspondent pas.');
    }

    $sourceRowCounts = [];
    $migratedRowCounts = [];
    foreach ($sourceTables as $table) {
        $sourceColumns = $source->query(
            'SELECT column_name FROM information_schema.columns '
            . 'WHERE table_schema = DATABASE() AND table_name = ' . $source->quote($table)
            . ' ORDER BY ordinal_position'
        )->fetchAll(PDO::FETCH_COLUMN);
        $targetColumns = $target->query(
            'SELECT column_name FROM information_schema.columns '
            . "WHERE table_schema = 'public' AND table_name = " . $target->quote($table)
            . ' ORDER BY ordinal_position'
        )->fetchAll(PDO::FETCH_COLUMN);

        if ($sourceColumns !== $targetColumns) {
            throw new RuntimeException("Les colonnes de la table {$table} ne correspondent pas.");
        }

        $quotedTable = $quoteIdentifier($table);
        $sourceRowCounts[$table] = (int) $source->query(
            'SELECT COUNT(*) FROM ' . '`' . str_replace('`', '``', $table) . '`'
        )->fetchColumn();

        if (in_array($table, $excludedTables, true)) {
            $migratedRowCounts[$table] = 0;
            continue;
        }

        $quotedColumns = implode(', ', array_map($quoteIdentifier, $sourceColumns));
        $placeholders = implode(', ', array_fill(0, count($sourceColumns), '?'));
        $insert = $target->prepare(
            "INSERT INTO {$quotedTable} ({$quotedColumns}) VALUES ({$placeholders})"
        );
        $rows = $source->query('SELECT * FROM `' . str_replace('`', '``', $table) . '`');
        $migratedRowCounts[$table] = 0;

        while ($row = $rows->fetch()) {
            $values = [];
            foreach ($sourceColumns as $column) {
                $value = $row[$column];
                if (
                    is_string($value)
                    && preg_match('/^0000-00-00(?:[ T].*)?$/', $value) === 1
                ) {
                    $value = null;
                }
                $values[] = $value;
            }
            $insert->execute($values);
            $migratedRowCounts[$table]++;
        }

        if ($migratedRowCounts[$table] !== $sourceRowCounts[$table]) {
            throw new RuntimeException("Le nombre de lignes migrees est incorrect pour {$table}.");
        }
    }

    foreach ($foreignKeyStatements as $statement) {
        $target->exec($statement);
    }

    $sequences = $target->query(
        "SELECT table_name, column_name FROM information_schema.columns "
        . "WHERE table_schema = 'public' AND column_default LIKE 'nextval(%' "
        . 'ORDER BY table_name, ordinal_position'
    )->fetchAll();

    foreach ($sequences as $sequenceColumn) {
        $table = $sequenceColumn['table_name'];
        $column = $sequenceColumn['column_name'];
        $qualifiedTable = $quoteIdentifier($table);
        $quotedColumn = $quoteIdentifier($column);
        $sequence = $target->query(
            'SELECT pg_get_serial_sequence(' . $target->quote($table) . ', ' . $target->quote($column) . ')'
        )->fetchColumn();
        $maxValue = $target->query(
            "SELECT MAX({$quotedColumn}) FROM {$qualifiedTable}"
        )->fetchColumn();
        $setSequence = $target->prepare(
            'SELECT setval(CAST(:sequence AS regclass), :value, :called)'
        );
        $hasRows = $maxValue !== false && $maxValue !== null;
        $setSequence->execute([
            'sequence' => $sequence,
            'value' => $hasRows ? $maxValue : 1,
            'called' => $hasRows ? 'true' : 'false',
        ]);
    }

    $unvalidatedConstraints = (int) $target->query(
        'SELECT COUNT(*) FROM pg_constraint WHERE NOT convalidated'
    )->fetchColumn();
    if ($unvalidatedConstraints !== 0) {
        throw new RuntimeException('Des contraintes PostgreSQL ne sont pas validees.');
    }

    $source->commit();
    $target->commit();

    $totalRows = array_sum($migratedRowCounts);
    echo "Migration terminee: {$totalRows} lignes transferees dans {$targetDatabase}.\n";
    echo 'Tables de session exclues: ' . implode(', ', $excludedTables) . ".\n";
    echo 'Tables source/cible: ' . count($sourceTables) . " / " . count($sourceTables) . ".\n";
} catch (Throwable $exception) {
    if (isset($target) && $target->inTransaction()) {
        $target->rollBack();
    }
    if (isset($source) && $source->inTransaction()) {
        $source->rollBack();
    }
    fwrite(STDERR, 'Echec de migration: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
