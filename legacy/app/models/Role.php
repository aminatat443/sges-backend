<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class Role
{
    public static function findById(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM roles WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    public static function findByNom(string $nom): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM roles WHERE nom = :nom AND deleted_at IS NULL'
        );
        $stmt->execute(['nom' => $nom]);
        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    public static function lister(): array
    {
        return Database::getConnection()
            ->query('SELECT * FROM roles WHERE deleted_at IS NULL ORDER BY nom ASC')
            ->fetchAll();
    }
}
