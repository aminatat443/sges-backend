<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Modele d'acces aux donnees uniquement. Ne lit/n'ecrit jamais le contenu du fichier sur
 * disque (chiffrement/dechiffrement geres par DocumentMedicalService, SECURITY.md 7.3).
 */
final class DocumentMedical
{
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT d.*, u.nom AS auteur_nom, u.prenom AS auteur_prenom
             FROM documents_medicaux d
             JOIN utilisateurs u ON u.id = d.auteur_id
             WHERE d.patient_id = :patient_id AND d.deleted_at IS NULL
             ORDER BY d.date_document DESC, d.created_at DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    /**
     * Documents du patient issus de certains modules (ex. urgences, hospitalisations), pour regrouper
     * les pieces liees a un episode de soins.
     *
     * @param array<int, string> $modules
     */
    public static function listerPourPatientParModules(int $patientId, array $modules): array
    {
        if ($modules === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($modules), '?'));
        $stmt = Database::getConnection()->prepare(
            'SELECT d.*, u.nom AS auteur_nom, u.prenom AS auteur_prenom
             FROM documents_medicaux d
             JOIN utilisateurs u ON u.id = d.auteur_id
             WHERE d.patient_id = ? AND d.module_origine IN (' . $placeholders . ')
               AND d.statut = \'actif\' AND d.deleted_at IS NULL
             ORDER BY d.date_document DESC, d.created_at DESC'
        );
        $stmt->execute(array_merge([$patientId], array_values($modules)));

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM documents_medicaux WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO documents_medicaux
                (patient_id, categorie, titre, description, module_origine, auteur_id, etablissement_id,
                 date_document, heure, statut, commentaires, mots_cles, niveau_confidentialite,
                 nom_fichier_original, nom_fichier_stockage, type_mime, taille_octets, hash_sha256)
             VALUES
                (:patient_id, :categorie, :titre, :description, :module_origine, :auteur_id, :etablissement_id,
                 :date_document, :heure, :statut, :commentaires, :mots_cles, :niveau_confidentialite,
                 :nom_fichier_original, :nom_fichier_stockage, :type_mime, :taille_octets, :hash_sha256)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("documents_medicaux_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE documents_medicaux SET
                categorie = :categorie,
                titre = :titre,
                description = :description,
                date_document = :date_document,
                heure = :heure,
                commentaires = :commentaires,
                mots_cles = :mots_cles,
                niveau_confidentialite = :niveau_confidentialite
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE documents_medicaux SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }
}
