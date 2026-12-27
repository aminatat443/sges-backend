<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Notifications du portail patient (realm patient, table notifications_patients), cloisonnees des
 * notifications du personnel (notifications). Utilisees notamment pour les rappels de rendez-vous,
 * consultations (admissions) et examens a venir.
 */
final class NotificationPatient
{
    /**
     * @param array<string, mixed> $donnees patient_id, type, titre, message, lien?, reference_type?,
     *                                       reference_id?, canal_email?
     */
    public static function creer(array $donnees): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO notifications_patients
                (patient_id, type, titre, message, lien, reference_type, reference_id, canal_email)
             VALUES
                (:patient_id, :type, :titre, :message, :lien, :reference_type, :reference_id, :canal_email)'
        );
        $stmt->execute([
            'patient_id' => (int) $donnees['patient_id'],
            'type' => (string) $donnees['type'],
            'titre' => (string) $donnees['titre'],
            'message' => (string) $donnees['message'],
            'lien' => $donnees['lien'] ?? null,
            'reference_type' => $donnees['reference_type'] ?? null,
            'reference_id' => isset($donnees['reference_id']) ? (int) $donnees['reference_id'] : null,
            'canal_email' => !empty($donnees['canal_email']) ? 1 : 0,
        ]);

        return (int) $pdo->lastInsertId("notifications_patients_id_seq");
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourPatient(int $patientId, int $limite = 50): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM notifications_patients
             WHERE patient_id = :p AND deleted_at IS NULL
             ORDER BY (statut = 'non_lu') DESC, created_at DESC, id DESC
             LIMIT " . max(1, $limite)
        );
        $stmt->execute(['p' => $patientId]);

        return $stmt->fetchAll();
    }

    public static function compteurNonLues(int $patientId): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM notifications_patients
             WHERE patient_id = :p AND statut = 'non_lu' AND deleted_at IS NULL"
        );
        $stmt->execute(['p' => $patientId]);

        return (int) $stmt->fetchColumn();
    }

    public static function marquerToutesLues(int $patientId): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE notifications_patients SET statut = 'lu'
             WHERE patient_id = :p AND statut = 'non_lu' AND deleted_at IS NULL"
        );
        $stmt->execute(['p' => $patientId]);
    }

    /** Protection IDOR : ne marque comme lue que si la notification appartient au patient demandeur. */
    public static function marquerLue(int $id, int $patientId): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE notifications_patients SET statut = 'lu'
             WHERE id = :id AND patient_id = :p"
        );
        $stmt->execute(['id' => $id, 'p' => $patientId]);
    }

    /**
     * Un rappel a-t-il deja ete cree pour cet evenement (evite les doublons a chaque generation) ?
     */
    public static function existeRappel(int $patientId, string $referenceType, int $referenceId, string $type): bool
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT 1 FROM notifications_patients
             WHERE patient_id = :p AND reference_type = :rt AND reference_id = :ri AND type = :t
             LIMIT 1'
        );
        $stmt->execute(['p' => $patientId, 'rt' => $referenceType, 'ri' => $referenceId, 't' => $type]);

        return $stmt->fetchColumn() !== false;
    }
}
