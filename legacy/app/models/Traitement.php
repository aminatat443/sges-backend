<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Traitements (table 88, chapitre 3.9-D) : la prise en charge therapeutique vivante,
 * du prescripteur (medecin) a l'execution (infirmiers).
 */
final class Traitement
{
    private const SELECT_COMPLET = 'SELECT t.*,
                    p.prenom AS patient_prenom, p.nom AS patient_nom, p.numero_patient,
                    m.prenom AS medecin_prenom, m.nom AS medecin_nom,
                    i.prenom AS infirmier_prenom, i.nom AS infirmier_nom
             FROM traitements t
             INNER JOIN patients p ON p.id = t.patient_id
             INNER JOIN utilisateurs m ON m.id = t.medecin_id
             LEFT JOIN utilisateurs i ON i.id = t.infirmier_referent_id';

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            self::SELECT_COMPLET . ' WHERE t.id = :id AND t.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function lister(int $etablissementId, ?string $statut = null, ?int $medecinId = null): array
    {
        $conditions = ['t.etablissement_id = :etablissement_id', 't.deleted_at IS NULL'];
        $params = ['etablissement_id' => $etablissementId];

        if ($statut !== null && $statut !== '') {
            $conditions[] = 't.statut = :statut';
            $params['statut'] = $statut;
        }

        // Cantonnement praticien : ne montrer que ses propres prescriptions.
        if ($medecinId !== null) {
            $conditions[] = 't.medecin_id = :scope_pro';
            $params['scope_pro'] = $medecinId;
        }

        $stmt = Database::getConnection()->prepare(
            self::SELECT_COMPLET . '
             WHERE ' . implode(' AND ', $conditions) . "
             ORDER BY CASE t.statut
                          WHEN 'en_cours' THEN 1
                          WHEN 'a_renouveler' THEN 2
                          WHEN 'suspendu' THEN 3
                          WHEN 'en_attente' THEN 4
                          WHEN 'termine' THEN 5
                          WHEN 'arrete' THEN 6
                          WHEN 'expire' THEN 7
                          ELSE 8
                      END,
                      t.date_debut DESC, t.id DESC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            self::SELECT_COMPLET . '
             WHERE t.patient_id = :patient_id AND t.deleted_at IS NULL
             ORDER BY t.date_debut DESC, t.id DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, int> statut => nombre
     */
    public static function compterParStatut(int $etablissementId, ?int $medecinId = null): array
    {
        $filtrePro = $medecinId !== null ? ' AND medecin_id = :scope_pro' : '';
        $stmt = Database::getConnection()->prepare(
            'SELECT statut, COUNT(*) AS nb FROM traitements
             WHERE etablissement_id = :etablissement_id AND deleted_at IS NULL' . $filtrePro . '
             GROUP BY statut'
        );
        $params = ['etablissement_id' => $etablissementId];
        if ($medecinId !== null) {
            $params['scope_pro'] = $medecinId;
        }
        $stmt->execute($params);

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
            'INSERT INTO traitements
                (patient_id, etablissement_id, medecin_id, infirmier_referent_id, libelle,
                 observations, date_debut, date_fin_prevue, statut)
             VALUES
                (:patient_id, :etablissement_id, :medecin_id, :infirmier_referent_id, :libelle,
                 :observations, :date_debut, :date_fin_prevue, :statut)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("traitements_id_seq");
    }

    public static function updateStatut(int $id, string $statut, ?string $motifArret = null): void
    {
        $cloture = in_array($statut, ['termine', 'arrete', 'expire'], true);
        $stmt = Database::getConnection()->prepare(
            'UPDATE traitements
             SET statut = :statut,
                 motif_arret = :motif_arret,
                 date_fin = ' . ($cloture ? 'CURRENT_TIMESTAMP' : 'NULL') . '
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'motif_arret' => $motifArret, 'id' => $id]);
    }

    /**
     * Affectation du traitement (et donc de ses soins) a un infirmier (par l'infirmier chef).
     */
    public static function affecter(int $id, ?int $infirmierId): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE traitements SET infirmier_referent_id = :infirmier_id WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['infirmier_id' => $infirmierId, 'id' => $id]);
    }

    public static function renouveler(int $id, string $nouvelleFinPrevue): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE traitements SET statut = 'en_cours', date_fin_prevue = :fin, date_fin = NULL
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['fin' => $nouvelleFinPrevue, 'id' => $id]);
    }

    /**
     * Transitions automatiques paresseuses (3.9-D) : demarrage a la date de debut,
     * passage "a renouveler" a la date de fin depassee, expiration 14 jours apres.
     * Chaque UPDATE respecte la carte du Workflow Engine (transitions declarees).
     */
    public static function actualiserStatutsAutomatiques(int $etablissementId): void
    {
        $pdo = Database::getConnection();
        $pdo->prepare(
            "UPDATE traitements SET statut = 'en_cours'
             WHERE etablissement_id = :e AND statut = 'en_attente' AND date_debut <= CURRENT_DATE AND deleted_at IS NULL"
        )->execute(['e' => $etablissementId]);
        $pdo->prepare(
            "UPDATE traitements SET statut = 'a_renouveler'
             WHERE etablissement_id = :e AND statut = 'en_cours'
               AND date_fin_prevue IS NOT NULL AND date_fin_prevue < CURRENT_DATE AND deleted_at IS NULL"
        )->execute(['e' => $etablissementId]);
        $pdo->prepare(
            "UPDATE traitements SET statut = 'expire', date_fin = CURRENT_TIMESTAMP
             WHERE etablissement_id = :e AND statut = 'a_renouveler'
               AND date_fin_prevue IS NOT NULL AND date_fin_prevue < (CURRENT_DATE - INTERVAL '14 days')
               AND deleted_at IS NULL"
        )->execute(['e' => $etablissementId]);
    }
}
