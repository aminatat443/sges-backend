<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class RessourcePlanifiable
{
    public static function listerPourEtablissement(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT r.*, u.nom AS professionnel_nom, u.prenom AS professionnel_prenom, ro.nom AS professionnel_role
             FROM ressources_planifiables r
             LEFT JOIN utilisateurs u ON u.id = r.reference_id AND r.type = :type
             LEFT JOIN roles ro ON ro.id = u.role_id
             WHERE r.etablissement_id = :etablissement_id AND r.deleted_at IS NULL
             ORDER BY r.type, r.nom'
        );
        $stmt->execute(['etablissement_id' => $etablissementId, 'type' => 'professionnel']);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT r.*, u.nom AS professionnel_nom, u.prenom AS professionnel_prenom, ro.nom AS professionnel_role
             FROM ressources_planifiables r
             LEFT JOIN utilisateurs u ON u.id = r.reference_id AND r.type = :type
             LEFT JOIN roles ro ON ro.id = u.role_id
             WHERE r.id = :id AND r.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id, 'type' => 'professionnel']);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * Ressource planifiable de type "professionnel" rattachee a un utilisateur (au plus une
     * active par utilisateur, cf. contrainte metier de creation). Sert au cantonnement des
     * listes de travail d'un praticien a ses propres rendez-vous/salle d'attente.
     */
    public static function trouverProfessionnelPourUtilisateur(int $utilisateurId): ?array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM ressources_planifiables
             WHERE type = 'professionnel' AND reference_id = :utilisateur_id AND deleted_at IS NULL
             ORDER BY (statut = 'actif') DESC, id ASC
             LIMIT 1"
        );
        $stmt->execute(['utilisateur_id' => $utilisateurId]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * Ressources actives de type "professionnel" utilisables comme selection dans un
     * formulaire (une par utilisateur au maximum, non deja associee a une ressource).
     */
    /**
     * Ressources de type "professionnel" actives de l'etablissement, avec le praticien rattache.
     * Sert de selecteur au planning hebdomadaire (secretaire : planning de tous les medecins).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerProfessionnels(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT r.id, r.nom, r.duree_creneau_minutes,
                    u.id AS utilisateur_id, u.nom AS professionnel_nom, u.prenom AS professionnel_prenom,
                    ro.nom AS professionnel_role
             FROM ressources_planifiables r
             LEFT JOIN utilisateurs u ON u.id = r.reference_id
             LEFT JOIN roles ro ON ro.id = u.role_id
             WHERE r.etablissement_id = :etablissement_id AND r.type = 'professionnel'
               AND r.statut = 'actif' AND r.deleted_at IS NULL
             ORDER BY u.nom, u.prenom, r.nom"
        );
        $stmt->execute(['etablissement_id' => $etablissementId]);

        return $stmt->fetchAll();
    }

    /**
     * Praticiens reservables en ligne par les patients (portail) : ressources professionnelles
     * actives avec reservable_en_ligne = 1, avec leur tarif de consultation et leur specialite.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerReservablesEnLigne(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT r.id, r.nom, r.duree_creneau_minutes, r.tarif_consultation,
                    ro.nom AS professionnel_role
             FROM ressources_planifiables r
             LEFT JOIN utilisateurs u ON u.id = r.reference_id
             LEFT JOIN roles ro ON ro.id = u.role_id
             WHERE r.etablissement_id = :e AND r.type = 'professionnel'
               AND r.reservable_en_ligne = 1 AND r.statut = 'actif' AND r.deleted_at IS NULL
             ORDER BY r.nom"
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll();
    }

    public static function professionnelsDisponibles(int $etablissementId, ?int $excluReferenceId = null): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT u.id, u.nom, u.prenom, r.nom AS role_nom
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.etablissement_id = :etablissement_id AND u.statut = 'actif' AND u.deleted_at IS NULL
               AND u.id NOT IN (
                   SELECT reference_id FROM ressources_planifiables
                   WHERE type = 'professionnel' AND deleted_at IS NULL AND reference_id IS NOT NULL
                     AND (:exclu_id IS NULL OR reference_id != :exclu_id2)
               )
             ORDER BY u.nom, u.prenom"
        );
        $stmt->execute(['etablissement_id' => $etablissementId, 'exclu_id' => $excluReferenceId, 'exclu_id2' => $excluReferenceId]);

        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO ressources_planifiables (etablissement_id, type, reference_id, nom, duree_creneau_minutes, reservable_en_ligne, statut)
             VALUES (:etablissement_id, :type, :reference_id, :nom, :duree_creneau_minutes, :reservable_en_ligne, :statut)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("ressources_planifiables_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE ressources_planifiables SET nom = :nom, duree_creneau_minutes = :duree_creneau_minutes,
                reservable_en_ligne = :reservable_en_ligne
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE ressources_planifiables SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }
}
