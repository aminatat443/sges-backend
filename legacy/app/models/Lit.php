<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Lits et etat temps reel (table 86, chapitre 3.9-B). occupe est pilote par les
 * admissions/sorties, jamais ecrit par l'action manuelle de changement d'etat.
 */
final class Lit
{
    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT l.*, c.nom AS chambre_nom, c.type_chambre, c.etage, c.service_id, c.etablissement_id,
                    c.statut AS chambre_statut, s.nom AS service_nom
             FROM lits l
             INNER JOIN chambres c ON c.id = l.chambre_id
             INNER JOIN services s ON s.id = c.service_id
             WHERE l.id = :id AND l.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * Vue temps reel : tous les lits de l'etablissement avec leur chambre, leur service et,
     * pour les lits occupes, l'hospitalisation en cours (patient + lien).
     */
    public static function listerPourEtablissement(int $etablissementId, array $filtres = []): array
    {
        $conditions = ['c.etablissement_id = :etablissement_id', 'l.deleted_at IS NULL', 'c.deleted_at IS NULL', 's.deleted_at IS NULL'];
        $params = ['etablissement_id' => $etablissementId];

        if (!empty($filtres['service_ids']) && is_array($filtres['service_ids'])) {
            // Rattachement a plusieurs services (infirmier/secretaire multi-services) : clause IN.
            $ids = array_values(array_unique(array_filter(array_map('intval', $filtres['service_ids']))));
            if ($ids !== []) {
                $marqueurs = [];
                foreach ($ids as $i => $sid) {
                    $marqueurs[] = ":svc{$i}";
                    $params["svc{$i}"] = $sid;
                }
                $conditions[] = 'c.service_id IN (' . implode(', ', $marqueurs) . ')';
            }
        } elseif (!empty($filtres['service_id'])) {
            $conditions[] = 'c.service_id = :service_id';
            $params['service_id'] = $filtres['service_id'];
        }

        if (!empty($filtres['type_chambre'])) {
            $conditions[] = 'c.type_chambre = :type_chambre';
            $params['type_chambre'] = $filtres['type_chambre'];
        }

        if (!empty($filtres['statut'])) {
            $conditions[] = 'l.statut = :statut';
            $params['statut'] = $filtres['statut'];
        }

        $stmt = Database::getConnection()->prepare(
            "SELECT l.*, c.nom AS chambre_nom, c.type_chambre, c.etage, c.statut AS chambre_statut,
                    s.id AS service_id, s.nom AS service_nom,
                    h.id AS hospitalisation_id, p.prenom AS patient_prenom, p.nom AS patient_nom
             FROM lits l
             INNER JOIN chambres c ON c.id = l.chambre_id
             INNER JOIN services s ON s.id = c.service_id
             LEFT JOIN hospitalisations h ON h.lit_id = l.id AND h.statut = 'en_cours' AND h.deleted_at IS NULL
             LEFT JOIN patients p ON p.id = h.patient_id
             WHERE " . implode(' AND ', $conditions) . '
             ORDER BY s.nom ASC, c.nom ASC, l.numero ASC'
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Lits libres d'un service (lit disponible ET chambre active), pour le formulaire d'admission.
     */
    public static function listerDisponiblesPourService(int $serviceId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT l.*, c.nom AS chambre_nom, c.type_chambre
             FROM lits l
             INNER JOIN chambres c ON c.id = l.chambre_id
             WHERE c.service_id = :service_id AND l.statut = 'disponible' AND c.statut = 'active'
               AND l.deleted_at IS NULL AND c.deleted_at IS NULL
             ORDER BY c.nom ASC, l.numero ASC"
        );
        $stmt->execute(['service_id' => $serviceId]);

        return $stmt->fetchAll();
    }

    /**
     * Lits libres des salles d'urgence de l'etablissement (module Urgences, 3.9-C).
     */
    public static function listerUrgencesDisponibles(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT l.*, c.nom AS chambre_nom
             FROM lits l
             INNER JOIN chambres c ON c.id = l.chambre_id
             WHERE c.etablissement_id = :etablissement_id AND c.type_chambre = 'salle_urgence'
               AND l.statut = 'disponible' AND c.statut = 'active'
               AND l.deleted_at IS NULL AND c.deleted_at IS NULL
             ORDER BY c.nom ASC, l.numero ASC"
        );
        $stmt->execute(['etablissement_id' => $etablissementId]);

        return $stmt->fetchAll();
    }

    /**
     * Met une CHAMBRE en nettoyage : c'est la chambre (et non chaque lit) qui porte l'etat. Tous ses
     * lits deviennent alors indisponibles. Cantonne a l'etablissement. Retourne 1 si applique, 0 sinon.
     */
    public static function nettoyerChambre(int $chambreId, int $etablissementId): int
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE chambres SET statut = 'nettoyage', updated_at = CURRENT_TIMESTAMP
             WHERE id = :c AND etablissement_id = :e AND statut <> 'hors_service' AND deleted_at IS NULL"
        );
        $stmt->execute(['c' => $chambreId, 'e' => $etablissementId]);

        return $stmt->rowCount();
    }

    /** Nombre total de box (lits) des salles d'urgence de l'etablissement (capacite des urgences). */
    public static function compterUrgencesTotal(int $etablissementId): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM lits l INNER JOIN chambres c ON c.id = l.chambre_id
             WHERE c.etablissement_id = :e AND c.type_chambre = 'salle_urgence' AND c.statut = 'active'
               AND l.deleted_at IS NULL AND c.deleted_at IS NULL"
        );
        $stmt->execute(['e' => $etablissementId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return array<string, int> statut => nombre (statistiques temps reel)
     */
    public static function compterParStatut(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT l.statut, COUNT(*) AS nb
             FROM lits l
             INNER JOIN chambres c ON c.id = l.chambre_id
             WHERE c.etablissement_id = :etablissement_id AND l.deleted_at IS NULL AND c.deleted_at IS NULL
             GROUP BY l.statut'
        );
        $stmt->execute(['etablissement_id' => $etablissementId]);

        $resultat = [];
        foreach ($stmt->fetchAll() as $ligne) {
            $resultat[$ligne['statut']] = (int) $ligne['nb'];
        }

        return $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO lits (chambre_id, numero, statut) VALUES (:chambre_id, :numero, 'disponible')"
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("lits_id_seq");
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE lits SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }
}
