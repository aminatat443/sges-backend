<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Modele d'acces aux donnees uniquement, aucune logique metier (CLAUDE.md section 4).
 */
final class ContactUrgence
{
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM contacts_urgence WHERE patient_id = :patient_id AND deleted_at IS NULL
             ORDER BY priorite ASC, created_at ASC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM contacts_urgence WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function compterActifsPourPatient(int $patientId): int
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT COUNT(*) FROM contacts_urgence WHERE patient_id = :patient_id AND deleted_at IS NULL'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * "Absence de doublons" (3.4.12, section Validation) : un meme telephone principal ne peut
     * pas etre enregistre deux fois pour le meme patient parmi les contacts actifs.
     */
    public static function existeTelephonePourPatient(int $patientId, string $telephone, ?int $excludeId): bool
    {
        $sql = 'SELECT 1 FROM contacts_urgence
                WHERE patient_id = :patient_id AND telephone_principal = :telephone AND deleted_at IS NULL';
        $params = ['patient_id' => $patientId, 'telephone' => $telephone];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = Database::getConnection()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO contacts_urgence
                (patient_id, nom, prenom, lien_parente, telephone_principal, telephone_secondaire,
                 whatsapp, email, adresse, profession, entreprise, langue_parlee, commentaires,
                 priorite, statut)
             VALUES
                (:patient_id, :nom, :prenom, :lien_parente, :telephone_principal, :telephone_secondaire,
                 :whatsapp, :email, :adresse, :profession, :entreprise, :langue_parlee, :commentaires,
                 :priorite, :statut)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("contacts_Urgence_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE contacts_urgence SET
                nom = :nom,
                prenom = :prenom,
                lien_parente = :lien_parente,
                telephone_principal = :telephone_principal,
                telephone_secondaire = :telephone_secondaire,
                whatsapp = :whatsapp,
                email = :email,
                adresse = :adresse,
                profession = :profession,
                entreprise = :entreprise,
                langue_parlee = :langue_parlee,
                commentaires = :commentaires,
                priorite = :priorite
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE contacts_urgence SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }

    /**
     * Retrograde a la priorite 2 l'eventuel contact actuellement principal (priorite 1) d'un
     * patient, autre que $excludeId - regle "un seul contact principal" (3.4.12).
     */
    public static function retrograderAncienPrincipal(int $patientId, ?int $excludeId): void
    {
        $sql = 'UPDATE contacts_urgence SET priorite = 2
                WHERE patient_id = :patient_id AND priorite = 1 AND deleted_at IS NULL';
        $params = ['patient_id' => $patientId];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
    }

    /**
     * Contacts actifs dont le lien de parente correspond a un representant legal
     * (pere/mere/tuteur), utilise pour la banniere "patient mineur" (3.4.12).
     */
    public static function aUnRepresentantLegal(int $patientId): bool
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT 1 FROM contacts_urgence
             WHERE patient_id = :patient_id AND deleted_at IS NULL AND statut = 'actif'
               AND lien_parente IN ('pere', 'mere', 'tuteur')
             LIMIT 1"
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchColumn() !== false;
    }
}
