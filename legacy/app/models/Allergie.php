<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Modele d'acces aux donnees uniquement : nom_allergene, reaction_observee et
 * commentaires sont stockes et lus tels quels (deja chiffres/dechiffres par
 * AllergieService, seul responsable du chiffrement au repos - SECURITY.md 6.2).
 */
final class Allergie
{
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM allergies WHERE patient_id = :patient_id AND deleted_at IS NULL
             ORDER BY niveau_gravite = :gravite_critique DESC, created_at DESC'
        );
        $stmt->execute(['patient_id' => $patientId, 'gravite_critique' => 'critique']);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM allergies WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO allergies
                (patient_id, nom_allergene, categorie, niveau_gravite, reaction_observee,
                 date_decouverte, origine_information, medecin_declarant_id, commentaires, statut)
             VALUES
                (:patient_id, :nom_allergene, :categorie, :niveau_gravite, :reaction_observee,
                 :date_decouverte, :origine_information, :medecin_declarant_id, :commentaires, :statut)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("allergies_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE allergies SET
                nom_allergene = :nom_allergene,
                categorie = :categorie,
                niveau_gravite = :niveau_gravite,
                reaction_observee = :reaction_observee,
                date_decouverte = :date_decouverte,
                origine_information = :origine_information,
                commentaires = :commentaires
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE allergies SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }
}
