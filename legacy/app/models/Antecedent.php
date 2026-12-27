<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Modele d'acces aux donnees uniquement : libelle et commentaires sont stockes et
 * lus tels quels (deja chiffres/dechiffres par AntecedentService, seul responsable du
 * chiffrement au repos - SECURITY.md 6.2).
 */
final class Antecedent
{
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM antecedents WHERE patient_id = :patient_id AND deleted_at IS NULL
             ORDER BY statut = "critique" DESC, created_at DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM antecedents WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $data += ['consultation_id' => null];

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO antecedents (patient_id, consultation_id, categorie, libelle, gravite, statut, date_debut, commentaires)
             VALUES (:patient_id, :consultation_id, :categorie, :libelle, :gravite, :statut, :date_debut, :commentaires)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("antecedents_id_seq");
    }

    /**
     * Anti-doublon des antecedents automatiques : au plus un antecedent par consultation
     * d'origine (les champs medicaux etant chiffres, seule cette FK est requetable).
     */
    public static function existePourConsultation(int $consultationId): bool
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT COUNT(*) FROM antecedents WHERE consultation_id = :consultation_id AND deleted_at IS NULL'
        );
        $stmt->execute(['consultation_id' => $consultationId]);

        return ((int) $stmt->fetchColumn()) > 0;
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE antecedents SET
                categorie = :categorie,
                libelle = :libelle,
                gravite = :gravite,
                statut = :statut,
                date_debut = :date_debut,
                commentaires = :commentaires
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE antecedents SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }
}
