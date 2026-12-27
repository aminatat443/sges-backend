<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Modele d'acces aux donnees uniquement, aucune logique metier (CLAUDE.md section 4).
 */
final class Vaccination
{
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT v.*, u.nom AS professionnel_nom, u.prenom AS professionnel_prenom
             FROM vaccinations v
             JOIN utilisateurs u ON u.id = v.professionnel_id
             WHERE v.patient_id = :patient_id AND v.deleted_at IS NULL
             ORDER BY v.date_administration DESC, v.created_at DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM vaccinations WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO vaccinations
                (patient_id, type_vaccination, vaccin, dose, numero_dose, date_administration, heure,
                 professionnel_id, etablissement_id, numero_lot, fabricant, date_expiration_lot,
                 voie_administration, site_injection, observations, effets_secondaires, statut)
             VALUES
                (:patient_id, :type_vaccination, :vaccin, :dose, :numero_dose, :date_administration, :heure,
                 :professionnel_id, :etablissement_id, :numero_lot, :fabricant, :date_expiration_lot,
                 :voie_administration, :site_injection, :observations, :effets_secondaires, :statut)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("vaccinations_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE vaccinations SET
                type_vaccination = :type_vaccination,
                vaccin = :vaccin,
                dose = :dose,
                numero_dose = :numero_dose,
                date_administration = :date_administration,
                heure = :heure,
                professionnel_id = :professionnel_id,
                etablissement_id = :etablissement_id,
                numero_lot = :numero_lot,
                fabricant = :fabricant,
                date_expiration_lot = :date_expiration_lot,
                voie_administration = :voie_administration,
                site_injection = :site_injection,
                observations = :observations,
                effets_secondaires = :effets_secondaires,
                statut = :statut
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE vaccinations SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }

    /**
     * Archivage = Soft Delete reel (deleted_at), independant du statut clinique
     * ("Aucune suppression definitive des vaccinations", 3.4.10 ; CLAUDE.md §13).
     */
    public static function archiver(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE vaccinations SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
    }
}
