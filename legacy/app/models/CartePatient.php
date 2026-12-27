<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Modele d'acces aux donnees uniquement, aucune logique metier (CLAUDE.md section 4).
 */
final class CartePatient
{
    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM cartes_patients WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * La carte active (ou suspendue) la plus recente d'un patient - une seule carte
     * "principale" a la fois (3.4.18, "Une seule carte principale active").
     */
    public static function trouverPrincipalePourPatient(int $patientId): ?array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM cartes_patients
             WHERE patient_id = :patient_id AND deleted_at IS NULL AND statut IN ('active', 'suspendue')
             ORDER BY version DESC LIMIT 1"
        );
        $stmt->execute(['patient_id' => $patientId]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function listerHistoriquePourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM cartes_patients WHERE patient_id = :patient_id AND deleted_at IS NULL
             ORDER BY version DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    public static function findByNumeroCarte(string $numeroCarte): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM cartes_patients WHERE numero_carte = :numero_carte AND deleted_at IS NULL'
        );
        $stmt->execute(['numero_carte' => $numeroCarte]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * Cree la ligne avec un qr_code provisoire (le jeton final integre l'identifiant de la
     * carte, connu uniquement apres insertion - voir assignerQrCode()).
     */
    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO cartes_patients (patient_id, version, qr_code, type, statut, date_emission)
             VALUES (:patient_id, :version, '', :type, :statut, :date_emission)"
        );
        $stmt->execute($data);
        $id = (int) $pdo->lastInsertId("cartes_patients_id_seq");

        self::assignerNumeroCarte($id);

        return $id;
    }

    public static function assignerQrCode(int $id, string $qrCode): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE cartes_patients SET qr_code = :qr_code WHERE id = :id');
        $stmt->execute(['qr_code' => $qrCode, 'id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE cartes_patients SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }

    private static function assignerNumeroCarte(int $id): void
    {
        $numero = 'CARTE-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        $stmt = Database::getConnection()->prepare('UPDATE cartes_patients SET numero_carte = :numero WHERE id = :id');
        $stmt->execute(['numero' => $numero, 'id' => $id]);
    }
}
