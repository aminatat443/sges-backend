<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Journal des fusions de doublons (3.4.14), strictement en ajout - jamais de suppression
 * ni de modification, comme journaux_activites/tentatives_connexion.
 */
final class FusionPatient
{
    /**
     * Fusions ou ce patient est implique, dans un sens ou dans l'autre (conserve ou
     * fusionne) - utilise par le Timeline Medical (3.4.4).
     */
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM fusions_patients WHERE patient_conserve_id = :id1 OR patient_fusionne_id = :id2'
        );
        $stmt->execute(['id1' => $patientId, 'id2' => $patientId]);

        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO fusions_patients
                (patient_conserve_id, patient_fusionne_id, effectue_par, motif, tables_reassignees)
             VALUES
                (:patient_conserve_id, :patient_fusionne_id, :effectue_par, :motif, :tables_reassignees)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("fusions_patients_id_seq");
    }
}
