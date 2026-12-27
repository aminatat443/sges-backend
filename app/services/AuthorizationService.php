<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class AuthorizationService
{
    private const MODULES = [
        'rendez-vous' => 'rendez_vous',
    ];

    public static function allows(PDO $pdo, string $role, string $resource, string $action): bool
    {
        $module = self::MODULES[$resource] ?? $resource;
        $permission = $action === 'delete' ? 'desactiver' : $action;
        $statement = $pdo->prepare(
            'SELECT EXISTS (
                SELECT 1
                FROM roles r
                JOIN matrice_rbac m ON m.role_id = r.id
                WHERE r.nom = :role
                  AND r.deleted_at IS NULL
                  AND m.module = :module
                  AND m.action = :action
                  AND m.autorise = 1
                  AND m.deleted_at IS NULL
            )'
        );
        $statement->execute([
            'role' => $role,
            'module' => $module,
            'action' => $permission,
        ]);

        return (bool) $statement->fetchColumn();
    }

    public static function canAssignRole(PDO $pdo, string $actorRole, int $targetRoleId): bool
    {
        $roleStatement = $pdo->prepare(
            'SELECT 1 FROM roles WHERE id = :id AND deleted_at IS NULL'
        );
        $roleStatement->execute(['id' => $targetRoleId]);
        if ($roleStatement->fetchColumn() === false) {
            return false;
        }

        $statement = $pdo->prepare(
            'SELECT actor_permission.module, actor_permission.action
             FROM matrice_rbac actor_permission
             JOIN roles actor ON actor.id = actor_permission.role_id
             WHERE actor.nom = :role
               AND actor.deleted_at IS NULL
               AND actor_permission.autorise = 1
               AND actor_permission.deleted_at IS NULL'
        );
        $statement->execute(['role' => $actorRole]);
        $actorPermissions = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $permission) {
            $actorPermissions[$permission['module'] . ':' . $permission['action']] = true;
        }

        if ($actorRole === 'super_administrateur') {
            return true;
        }

        $statement = $pdo->prepare(
            'SELECT module, action
             FROM matrice_rbac
             WHERE role_id = :role_id
               AND autorise = 1
               AND deleted_at IS NULL'
        );
        $statement->execute(['role_id' => $targetRoleId]);
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $permission) {
            if (!isset($actorPermissions[$permission['module'] . ':' . $permission['action']])) {
                return false;
            }
        }

        return true;
    }
}
