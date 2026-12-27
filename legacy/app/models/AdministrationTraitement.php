<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Administrations d'actes (table 90, chapitre 3.9-D) : journal strictement en ajout -
 * aucune methode update/delete n'existe ou ne doit exister (tracabilite totale).
 */
final class AdministrationTraitement
{
    public static function listerPourTraitement(int $traitementId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT ad.*, a.libelle AS acte_libelle, a.type AS acte_type,
                    u.prenom AS auteur_prenom, u.nom AS auteur_nom
             FROM administrations_traitement ad
             INNER JOIN actes_traitement a ON a.id = ad.acte_id
             INNER JOIN utilisateurs u ON u.id = ad.administre_par
             WHERE ad.traitement_id = :traitement_id
             ORDER BY ad.created_at DESC, ad.id DESC'
        );
        $stmt->execute(['traitement_id' => $traitementId]);

        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO administrations_traitement (traitement_id, acte_id, administre_par, statut, observations)
             VALUES (:traitement_id, :acte_id, :administre_par, :statut, :observations)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("administrations_traitement_id_seq");
    }

    /**
     * Soins du jour de l'etablissement (dashboard infirmier, 3.9-D) : chaque acte a
     * frequence des traitements en cours, avec l'avancement du jour et la localisation
     * du patient s'il est hospitalise (chambre/lit).
     */
    /**
     * Soins du jour de l'etablissement (dashboard infirmier, 3.9-D). Si $infirmierId est
     * fourni, ne retourne que les soins des traitements affectes a cet infirmier (chaque
     * infirmier ne voit que ses soins) ; null = tous les soins (infirmier chef, admin).
     */
    public static function soinsDuJour(int $etablissementId, ?int $infirmierId = null): array
    {
        $conditions = [
            't.etablissement_id = :etablissement_id',
            "t.statut = 'en_cours'", 't.deleted_at IS NULL',
            "a.statut = 'actif'", 'a.deleted_at IS NULL',
            'a.frequence_par_jour IS NOT NULL', 'a.frequence_par_jour > 0',
        ];
        $params = ['etablissement_id' => $etablissementId];

        if ($infirmierId !== null) {
            $conditions[] = 't.infirmier_referent_id = :infirmier_id';
            $params['infirmier_id'] = $infirmierId;
        }

        $stmt = Database::getConnection()->prepare(
            "SELECT a.id AS acte_id, a.libelle AS acte_libelle, a.type AS acte_type,
                    a.frequence_par_jour, a.details, a.heure_debut, a.duree_minutes,
                    t.id AS traitement_id, t.libelle AS traitement_libelle,
                    t.infirmier_referent_id,
                    i.prenom AS infirmier_prenom, i.nom AS infirmier_nom,
                    m.prenom AS medecin_prenom, m.nom AS medecin_nom,
                    p.prenom AS patient_prenom, p.nom AS patient_nom, p.numero_patient,
                    c.nom AS chambre_nom, l.numero AS lit_numero, s.nom AS service_nom,
                    (SELECT COUNT(*) FROM administrations_traitement ad
                     WHERE ad.acte_id = a.id AND DATE(ad.created_at) = CURRENT_DATE
                       AND ad.statut = 'administre') AS faits_du_jour
             FROM actes_traitement a
             INNER JOIN traitements t ON t.id = a.traitement_id
             INNER JOIN patients p ON p.id = t.patient_id
             LEFT JOIN utilisateurs i ON i.id = t.infirmier_referent_id
             INNER JOIN utilisateurs m ON m.id = t.medecin_id
             INNER JOIN hospitalisations h ON h.patient_id = p.id AND h.statut = 'en_cours' AND h.deleted_at IS NULL
             LEFT JOIN lits l ON l.id = h.lit_id
             LEFT JOIN chambres c ON c.id = l.chambre_id
             LEFT JOIN services s ON s.id = h.service_id
             WHERE " . implode(' AND ', $conditions) . "
             ORDER BY (h.id IS NULL) ASC, a.heure_debut IS NULL, a.heure_debut ASC, p.nom ASC, t.id ASC, a.id ASC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}
