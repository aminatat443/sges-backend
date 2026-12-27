<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Modele d'acces aux donnees uniquement, aucune logique metier (CLAUDE.md section 4).
 */
final class AssurancePatient
{
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM assurances_patient WHERE patient_id = :patient_id AND deleted_at IS NULL
             ORDER BY principale DESC, created_at DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM assurances_patient WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO assurances_patient
                (patient_id, type_couverture, compagnie, numero_assure, numero_adherent, numero_police,
                 titulaire, date_debut, date_fin, statut, pourcentage_couverture, plafond_annuel,
                 plafond_restant, franchise, conditions_particulieres, commentaires, nom_organisme,
                 telephone_organisme, email_organisme, autorisation_requise, autorisation_numero,
                 autorisation_date, autorisation_validite, autorisation_montant, principale)
             VALUES
                (:patient_id, :type_couverture, :compagnie, :numero_assure, :numero_adherent, :numero_police,
                 :titulaire, :date_debut, :date_fin, :statut, :pourcentage_couverture, :plafond_annuel,
                 :plafond_restant, :franchise, :conditions_particulieres, :commentaires, :nom_organisme,
                 :telephone_organisme, :email_organisme, :autorisation_requise, :autorisation_numero,
                 :autorisation_date, :autorisation_validite, :autorisation_montant, :principale)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("assurances_patients_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE assurances_patient SET
                type_couverture = :type_couverture,
                compagnie = :compagnie,
                numero_assure = :numero_assure,
                numero_adherent = :numero_adherent,
                numero_police = :numero_police,
                titulaire = :titulaire,
                date_debut = :date_debut,
                date_fin = :date_fin,
                pourcentage_couverture = :pourcentage_couverture,
                plafond_annuel = :plafond_annuel,
                plafond_restant = :plafond_restant,
                franchise = :franchise,
                conditions_particulieres = :conditions_particulieres,
                commentaires = :commentaires,
                nom_organisme = :nom_organisme,
                telephone_organisme = :telephone_organisme,
                email_organisme = :email_organisme,
                autorisation_requise = :autorisation_requise,
                autorisation_numero = :autorisation_numero,
                autorisation_date = :autorisation_date,
                autorisation_validite = :autorisation_validite,
                autorisation_montant = :autorisation_montant,
                principale = :principale
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE assurances_patient SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }

    /**
     * Retrograde (principale = faux) l'eventuelle assurance actuellement principale d'un
     * patient, autre que $excludeId - regle "une seule assurance principale" (3.4.13).
     */
    public static function retrograderAncienneAssurancePrincipale(int $patientId, ?int $excludeId): void
    {
        $sql = 'UPDATE assurances_patient SET principale = 0
                WHERE patient_id = :patient_id AND principale = 1 AND deleted_at IS NULL';
        $params = ['patient_id' => $patientId];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
    }
}
