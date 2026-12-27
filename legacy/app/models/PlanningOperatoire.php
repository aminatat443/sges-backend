<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

/**
 * Planning du bloc operatoire (#27). Le chef de chirurgie / l'infirmier major de bloc
 * organise les interventions : creation, modification, suppression et replanification par
 * glisser-deposer (deplacer). Isolation par etablissement.
 */
final class PlanningOperatoire
{
    public const STATUTS = [
        'planifie' => 'Planifie',
        'confirme' => 'Confirme',
        'en_cours' => 'En cours',
        'termine' => 'Termine',
        'annule' => 'Annule',
    ];

    /**
     * Interventions d'une periode (bornes datetime), avec patient et chirurgien.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourPeriode(int $etablissementId, string $debut, string $fin): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT o.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    c.nom AS chirurgien_nom, c.prenom AS chirurgien_prenom
             FROM planning_operatoire o
             INNER JOIN patients p ON p.id = o.patient_id
             LEFT JOIN utilisateurs c ON c.id = o.chirurgien_id
             WHERE o.etablissement_id = :e AND o.deleted_at IS NULL
               AND o.date_prevue >= :debut AND o.date_prevue < :fin
             ORDER BY o.date_prevue ASC"
        );
        $stmt->execute(['e' => $etablissementId, 'debut' => $debut, 'fin' => $fin]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT o.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    c.nom AS chirurgien_nom, c.prenom AS chirurgien_prenom
             FROM planning_operatoire o
             INNER JOIN patients p ON p.id = o.patient_id
             LEFT JOIN utilisateurs c ON c.id = o.chirurgien_id
             WHERE o.id = :id AND o.deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO planning_operatoire
                (etablissement_id, service_id, patient_id, chirurgien_id, organisateur_id,
                 intervention, salle, date_prevue, duree_minutes, statut)
             VALUES (:etablissement_id, :service_id, :patient_id, :chirurgien_id, :organisateur_id,
                 :intervention, :salle, :date_prevue, :duree_minutes, :statut)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("planning_operatoire_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE planning_operatoire SET
                patient_id = :patient_id, chirurgien_id = :chirurgien_id, intervention = :intervention,
                salle = :salle, date_prevue = :date_prevue, duree_minutes = :duree_minutes, statut = :statut
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    /** Replanification par glisser-deposer : ne deplace que la date/heure (et la salle si fournie). */
    public static function deplacer(int $id, string $datePrevue, ?string $salle = null): void
    {
        if ($salle !== null) {
            $stmt = Database::getConnection()->prepare(
                'UPDATE planning_operatoire SET date_prevue = :d, salle = :s WHERE id = :id AND deleted_at IS NULL'
            );
            $stmt->execute(['d' => $datePrevue, 's' => $salle, 'id' => $id]);

            return;
        }

        $stmt = Database::getConnection()->prepare(
            'UPDATE planning_operatoire SET date_prevue = :d WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['d' => $datePrevue, 'id' => $id]);
    }

    public static function archiver(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE planning_operatoire SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Reordonnancement du planning par glisser-deposer dans le tableau : les creneaux horaires
     * (date_prevue) existants sont reaffectes aux interventions dans le nouvel ordre fourni.
     * Le jeu de creneaux est conserve, seul l'ordre des interventions change.
     *
     * @param array<int, int> $idsEnOrdre ids des interventions dans le nouvel ordre
     * @return array<int, string> id => nouveau creneau (date_prevue), ou [] en cas d'echec
     */
    public static function reordonner(array $idsEnOrdre, int $etablissementId): array
    {
        $ids = array_values(array_filter(array_map('intval', $idsEnOrdre)));
        if (count($ids) < 2) {
            return [];
        }

        $pdo = Database::getConnection();
        $marqueurs = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare(
            "SELECT id, date_prevue FROM planning_operatoire
             WHERE id IN ({$marqueurs}) AND etablissement_id = ? AND deleted_at IS NULL"
        );
        $stmt->execute([...$ids, $etablissementId]);
        $creneauxParId = $stmt->fetchAll(PDO::FETCH_KEY_PAIR); // id => date_prevue

        // Toutes les interventions doivent appartenir a l'etablissement (anti-IDOR).
        foreach ($ids as $id) {
            if (!isset($creneauxParId[$id])) {
                return [];
            }
        }

        $creneaux = array_values($creneauxParId);
        sort($creneaux); // creneaux tries chronologiquement

        $pdo->beginTransaction();
        try {
            $maj = $pdo->prepare('UPDATE planning_operatoire SET date_prevue = ? WHERE id = ? AND etablissement_id = ?');
            $resultat = [];
            foreach ($ids as $position => $id) {
                $maj->execute([$creneaux[$position], $id, $etablissementId]);
                $resultat[$id] = $creneaux[$position];
            }
            $pdo->commit();

            return $resultat;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Prochaines interventions (dashboard chef de chirurgie).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerAVenir(int $etablissementId, int $limite = 6): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT o.*, p.nom AS patient_nom, p.prenom AS patient_prenom,
                    c.nom AS chirurgien_nom, c.prenom AS chirurgien_prenom
             FROM planning_operatoire o
             INNER JOIN patients p ON p.id = o.patient_id
             LEFT JOIN utilisateurs c ON c.id = o.chirurgien_id
             WHERE o.etablissement_id = :e AND o.deleted_at IS NULL
               AND o.statut NOT IN ('termine','annule') AND o.date_prevue >= CURRENT_TIMESTAMP
             ORDER BY o.date_prevue ASC
             LIMIT " . (int) $limite
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Operations d'un patient (portail patient) : passees et a venir, plus recentes d'abord.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT o.*, c.nom AS chirurgien_nom, c.prenom AS chirurgien_prenom
             FROM planning_operatoire o
             LEFT JOIN utilisateurs c ON c.id = o.chirurgien_id
             WHERE o.patient_id = :p AND o.deleted_at IS NULL
             ORDER BY o.date_prevue DESC"
        );
        $stmt->execute(['p' => $patientId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Operation "courante" a mettre en avant dans la banniere du chirurgien, avec sa phase :
     *  - 'en_cours'  : une intervention est en cours ;
     *  - 'effectue'  : une intervention vient d'etre terminee (dans les 30 dernieres minutes) ;
     *  - 'a_venir'   : sinon, la prochaine intervention programmee.
     *
     * @return array<string, mixed>|null l'operation avec une cle 'phase', ou null si aucune
     */
    public static function operationCouranteChirurgien(int $chirurgienId, int $etablissementId): ?array
    {
        $conditions = [
            'en_cours' => "o.statut = 'en_cours'",
            'effectue' => "o.statut = 'termine' AND o.updated_at >= (CURRENT_TIMESTAMP - INTERVAL '30 minutes')",
            'a_venir' => "o.statut NOT IN ('termine', 'annule') AND o.date_prevue >= CURRENT_TIMESTAMP",
        ];
        $tris = ['en_cours' => 'o.date_prevue DESC', 'effectue' => 'o.updated_at DESC', 'a_venir' => 'o.date_prevue ASC'];

        foreach ($conditions as $phase => $condition) {
            $stmt = Database::getConnection()->prepare(
                "SELECT o.*, p.nom AS patient_nom, p.prenom AS patient_prenom
                 FROM planning_operatoire o
                 INNER JOIN patients p ON p.id = o.patient_id
                 WHERE o.etablissement_id = :e AND o.chirurgien_id = :c AND o.deleted_at IS NULL
                   AND {$condition}
                 ORDER BY {$tris[$phase]}
                 LIMIT 1"
            );
            $stmt->execute(['e' => $etablissementId, 'c' => $chirurgienId]);
            $resultat = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($resultat !== false) {
                $resultat['phase'] = $phase;

                return $resultat;
            }
        }

        return null;
    }

    /** Change directement le statut de l'intervention (menu deroulant de la fiche de suivi). */
    public static function changerStatut(int $id, string $statut): void
    {
        if (!isset(self::STATUTS[$statut])) {
            return;
        }
        $stmt = Database::getConnection()->prepare(
            'UPDATE planning_operatoire SET statut = :s WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['s' => $statut, 'id' => $id]);
    }

    public static function demarrer(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE planning_operatoire SET statut = 'en_cours' WHERE id = :id AND deleted_at IS NULL AND statut IN ('planifie', 'confirme')"
        );
        $stmt->execute(['id' => $id]);
    }

    /** Termine l'intervention et enregistre le compte-rendu post-operatoire. */
    public static function terminer(int $id, ?string $compteRendu): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE planning_operatoire SET statut = 'termine', compte_rendu = :cr WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['cr' => $compteRendu, 'id' => $id]);
    }

    public static function enregistrerCompteRendu(int $id, ?string $compteRendu): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE planning_operatoire SET compte_rendu = :cr WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['cr' => $compteRendu, 'id' => $id]);
    }

    /**
     * Interventions effectuees (terminees) durant le mois calendaire courant - toutes celles de
     * l'etablissement, avec leur compte-rendu. Sert a la section "Operations effectuees".
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerEffectueesDuMois(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT o.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    c.nom AS chirurgien_nom, c.prenom AS chirurgien_prenom
             FROM planning_operatoire o
             INNER JOIN patients p ON p.id = o.patient_id
             LEFT JOIN utilisateurs c ON c.id = o.chirurgien_id
             WHERE o.etablissement_id = :e AND o.deleted_at IS NULL AND o.statut = 'termine'
               AND o.date_prevue >= TO_CHAR(CURRENT_TIMESTAMP, 'YYYY-MM') || '-01'
               AND o.date_prevue < TO_CHAR(CURRENT_TIMESTAMP + INTERVAL '1 month', 'YYYY-MM') || '-01'
             ORDER BY o.date_prevue DESC"
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compterAVenir(int $etablissementId): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM planning_operatoire
             WHERE etablissement_id = :e AND deleted_at IS NULL
               AND statut NOT IN ('termine','annule') AND date_prevue >= CURRENT_TIMESTAMP"
        );
        $stmt->execute(['e' => $etablissementId]);

        return (int) $stmt->fetchColumn();
    }
}
