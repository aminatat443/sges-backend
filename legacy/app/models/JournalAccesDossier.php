<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Journal d'acces au dossier patient (3.4.17), strictement en ajout - jamais de suppression
 * ni de modification, comme journaux_activites/tentatives_connexion.
 */
final class JournalAccesDossier
{
    public static function enregistrer(int $patientId, int $utilisateurId, string $action, ?string $module, ?string $adresseIp): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO journal_acces_dossier (patient_id, utilisateur_id, action, module, adresse_ip)
             VALUES (:patient_id, :utilisateur_id, :action, :module, :adresse_ip)'
        );
        $stmt->execute([
            'patient_id' => $patientId,
            'utilisateur_id' => $utilisateurId,
            'action' => $action,
            'module' => $module,
            'adresse_ip' => $adresseIp,
        ]);

        return (int) $pdo->lastInsertId("journal_acces_dossier_id_seq");
    }

    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT j.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom, r.nom AS role_nom
             FROM journal_acces_dossier j
             INNER JOIN utilisateurs u ON u.id = j.utilisateur_id
             INNER JOIN roles r ON r.id = u.role_id
             WHERE j.patient_id = :patient_id
             ORDER BY j.created_at DESC
             LIMIT 200'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }
}
