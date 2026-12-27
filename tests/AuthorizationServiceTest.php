<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/services/AuthorizationService.php';

use App\Services\AuthorizationService;

$pdo = new \PDO('sqlite::memory:');
$pdo->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, nom TEXT NOT NULL, deleted_at TEXT NULL)');
$pdo->exec(
    'CREATE TABLE matrice_rbac (
        role_id INTEGER NOT NULL,
        module TEXT NOT NULL,
        action TEXT NOT NULL,
        autorise INTEGER NOT NULL,
        deleted_at TEXT NULL
    )'
);
$pdo->exec("
    INSERT INTO roles (id, nom) VALUES
    (1, 'administrateur_etablissement'),
    (2, 'secretaire'),
    (3, 'role_plus_privilegie')
");
$pdo->exec("
    INSERT INTO matrice_rbac (role_id, module, action, autorise) VALUES
    (1, 'patients', 'view', 1),
    (1, 'patients', 'create', 1),
    (1, 'patients', 'desactiver', 1),
    (1, 'utilisateurs', 'view', 1),
    (1, 'utilisateurs', 'create', 1),
    (2, 'patients', 'view', 1),
    (2, 'utilisateurs', 'view', 1),
    (3, 'patients', 'view', 1),
    (3, 'urgences', 'view', 1),
    (1, 'patients', 'update', 1)
");

$expect = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new \RuntimeException($message);
    }
};

$expect(
    AuthorizationService::allows($pdo, 'administrateur_etablissement', 'patients', 'view'),
    'A role with the patients.view permission should be allowed.'
);
$expect(
    !AuthorizationService::allows($pdo, 'secretaire', 'patients', 'update'),
    'A role without the patients.update permission must be denied.'
);
$expect(
    AuthorizationService::allows($pdo, 'administrateur_etablissement', 'patients', 'delete'),
    'The delete operation must use the desactiver permission.'
);
$expect(
    AuthorizationService::canAssignRole($pdo, 'administrateur_etablissement', 2),
    'An actor may assign a role whose permissions are a subset of its own.'
);
$expect(
    !AuthorizationService::canAssignRole($pdo, 'administrateur_etablissement', 3),
    'An actor must not assign a role with additional permissions.'
);
$expect(
    !AuthorizationService::canAssignRole($pdo, 'administrateur_etablissement', 99),
    'A deleted or unknown role must not be assignable.'
);

echo "AuthorizationService tests passed.\n";
