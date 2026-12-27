<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class MatriceRbac
{
    public static function estAutorise(int $roleId, string $module, string $action): bool
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT autorise FROM matrice_rbac
             WHERE role_id = :role_id AND module = :module AND action = :action AND deleted_at IS NULL'
        );
        $stmt->execute(['role_id' => $roleId, 'module' => $module, 'action' => $action]);
        $resultat = $stmt->fetchColumn();

        return $resultat !== false && (bool) $resultat;
    }
}
