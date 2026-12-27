<?php

declare(strict_types=1);

/**
 * Compte de demonstration SAMU (Phase 4, 18/07/2026) : un utilisateur du role `samu` pour consulter la
 * situation temps reel des urgences. Rattache au CHU Novacare (etab 5) mais sa vue couvre tous les
 * etablissements disposant d'urgences. Idempotent. Connexion : samu@sges.sn / Sges@2026!
 * Execution : php database/seeds/demo_samu.php
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;

$pdo = Database::getConnection();

$roleId = (int) ($pdo->query("SELECT id FROM roles WHERE nom = 'samu' LIMIT 1")->fetchColumn() ?: 0);
if ($roleId === 0) {
    echo "Role 'samu' introuvable (executez d'abord la migration 0129)." . PHP_EOL;
    exit(1);
}

$existe = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = 'samu@sges.sn' AND deleted_at IS NULL LIMIT 1");
$existe->execute();
if (($id = $existe->fetchColumn()) !== false) {
    echo "Compte SAMU deja present (#{$id}). Rien a faire." . PHP_EOL;
    exit(0);
}

$pdo->prepare(
    'INSERT INTO utilisateurs (etablissement_id, role_id, nom, prenom, email, telephone, mot_de_passe, statut)
     VALUES (5, :role, :nom, :prenom, :email, :tel, :mp, :statut)'
)->execute([
    'role' => $roleId,
    'nom' => 'SAMU',
    'prenom' => 'Coordination',
    'email' => 'samu@sges.sn',
    'tel' => '+221338691818',
    'mp' => password_hash('Sges@2026!', PASSWORD_ARGON2ID),
    'statut' => 'actif',
]);

echo "Compte SAMU cree (samu@sges.sn / Sges@2026!)." . PHP_EOL;
