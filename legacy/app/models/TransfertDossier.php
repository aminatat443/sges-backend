<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Modele d'acces aux donnees uniquement, aucune logique metier (CLAUDE.md section 4).
 */
final class TransfertDossier
{
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT t.*, es.nom AS etablissement_source_nom, ed.nom AS etablissement_destinataire_nom
             FROM transferts_dossiers t
             INNER JOIN etablissements es ON es.id = t.etablissement_source_id
             INNER JOIN etablissements ed ON ed.id = t.etablissement_destinataire_id
             WHERE t.patient_id = :patient_id AND t.deleted_at IS NULL
             ORDER BY t.created_at DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    /**
     * Transferts ou l'etablissement donne est source ou destinataire (necessaire pour que
     * l'etablissement destinataire puisse repondre sans disposer d'un acces patient complet,
     * voir TransfertController).
     */
    public static function listerPourEtablissement(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT t.*, es.nom AS etablissement_source_nom, ed.nom AS etablissement_destinataire_nom,
                    p.nom AS patient_nom, p.prenom AS patient_prenom, p.date_naissance AS patient_date_naissance
             FROM transferts_dossiers t
             INNER JOIN etablissements es ON es.id = t.etablissement_source_id
             INNER JOIN etablissements ed ON ed.id = t.etablissement_destinataire_id
             INNER JOIN patients p ON p.id = t.patient_id
             WHERE t.deleted_at IS NULL
               AND (t.etablissement_source_id = :etablissement_id OR t.etablissement_destinataire_id = :etablissement_id2)
             ORDER BY t.statut = "en_attente" DESC, t.created_at DESC'
        );
        $stmt->execute(['etablissement_id' => $etablissementId, 'etablissement_id2' => $etablissementId]);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM transferts_dossiers WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * Transfert enrichi (patient, etablissements, demandeur) pour la fiche imprimable
     * signee a la main par le medecin (14/07/2026).
     */
    public static function findComplet(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT t.*,
                    es.nom AS etablissement_source_nom, es.adresse AS source_adresse,
                    es.telephone AS source_telephone, es.commune AS source_commune,
                    ed.nom AS etablissement_destinataire_nom, ed.commune AS destinataire_commune,
                    p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    p.date_naissance AS patient_date_naissance, p.sexe AS patient_sexe,
                    u.nom AS demandeur_nom, u.prenom AS demandeur_prenom
             FROM transferts_dossiers t
             INNER JOIN etablissements es ON es.id = t.etablissement_source_id
             INNER JOIN etablissements ed ON ed.id = t.etablissement_destinataire_id
             INNER JOIN patients p ON p.id = t.patient_id
             INNER JOIN utilisateurs u ON u.id = t.demande_par
             WHERE t.id = :id AND t.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO transferts_dossiers
                (patient_id, etablissement_source_id, etablissement_destinataire_id, demande_par,
                 medecin_destinataire_id, motif, priorite, observations, consentement_donne,
                 consentement_date, statut, date_demande)
             VALUES
                (:patient_id, :etablissement_source_id, :etablissement_destinataire_id, :demande_par,
                 :medecin_destinataire_id, :motif, :priorite, :observations, :consentement_donne,
                 :consentement_date, :statut, :date_demande)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("transferts_Dossier_id_seq");
    }

    public static function repondre(int $id, string $statut, ?string $motifRefus, int $renduPar): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE transferts_dossiers SET
                statut = :statut,
                motif_refus = :motif_refus,
                repondu_par = :repondu_par,
                date_reponse = CURRENT_DATE
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([
            'statut' => $statut,
            'motif_refus' => $motifRefus,
            'repondu_par' => $renduPar,
            'id' => $id,
        ]);
    }

    public static function annuler(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE transferts_dossiers SET statut = 'annule' WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
    }
}
