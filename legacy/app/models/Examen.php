<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

/**
 * Examen prescrit (imagerie / laboratoire) - Lot B. Workflow :
 * prescrit -> planifie (secretaire) -> en_cours -> resultat_disponible, ou annule.
 * Le type d'examen determine le service cible (Radiologie / IRM / Laboratoire).
 */
final class Examen
{
    public const TYPES = [
        'radiographie' => 'Radiographie',
        'scanner' => 'Scanner',
        'irm' => 'IRM',
        'echographie' => 'Echographie',
        'analyse_biologique' => 'Analyse biologique',
        'autre' => 'Autre',
    ];

    /** Nom du service (table services) vers lequel router chaque type d'examen. */
    public const SERVICE_PAR_TYPE = [
        'radiographie' => 'Radiologie',
        'scanner' => 'Radiologie',
        'echographie' => 'Radiologie',
        'irm' => 'IRM',
        'analyse_biologique' => 'Laboratoire',
        'autre' => 'Radiologie',
    ];

    public const STATUTS = [
        'prescrit' => 'Prescrit',
        'planifie' => 'Planifie',
        'en_cours' => 'En cours',
        'resultat_disponible' => 'Resultat disponible',
        'annule' => 'Annule',
    ];

    public const CLASSES_STATUT = [
        'prescrit' => 'sges-badge-neutral',
        'planifie' => 'sges-badge-info',
        'en_cours' => 'sges-badge-warning',
        'resultat_disponible' => 'sges-badge-success',
        'annule' => 'sges-badge-danger',
    ];

    /**
     * Service de l'etablissement cible pour un type d'examen (par nom). Null si absent.
     */
    public static function serviceCiblePourType(int $etablissementId, string $type): ?int
    {
        $nom = self::SERVICE_PAR_TYPE[$type] ?? null;
        if ($nom === null) {
            return null;
        }
        $stmt = Database::getConnection()->prepare(
            "SELECT id FROM services WHERE etablissement_id = :e AND nom = :n AND deleted_at IS NULL AND statut = 'actif' LIMIT 1"
        );
        $stmt->execute(['e' => $etablissementId, 'n' => $nom]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO examens
                (etablissement_id, patient_id, consultation_id, prescripteur_id, service_id, type_examen,
                 indication, precisions, priorite, statut, date_planifiee, date_prescription)
             VALUES (:etablissement_id, :patient_id, :consultation_id, :prescripteur_id, :service_id, :type_examen,
                 :indication, :precisions, :priorite, :statut, :date_planifiee, CURRENT_TIMESTAMP)'
        );
        $stmt->execute([
            'etablissement_id' => $data['etablissement_id'],
            'patient_id' => $data['patient_id'],
            'consultation_id' => $data['consultation_id'] ?? null,
            'prescripteur_id' => $data['prescripteur_id'] ?? null,
            'service_id' => $data['service_id'] ?? null,
            'type_examen' => $data['type_examen'],
            'indication' => $data['indication'] ?? null,
            'precisions' => $data['precisions'] ?? null,
            'priorite' => $data['priorite'] ?? 'normale',
            'statut' => $data['statut'] ?? 'prescrit',
            'date_planifiee' => $data['date_planifiee'] ?? null,
        ]);

        return (int) $pdo->lastInsertId("examens_id_seq");
    }

    /**
     * Prochain creneau libre auto-attribue a un examen pour un service : jours ouvres, 08:00-16:00,
     * pas de 30 min (16 creneaux/jour). On place l'examen au 1er creneau non encore occupe du service.
     * Retourne une date-heure 'Y-m-d H:i:s'.
     */
    public static function prochainCreneau(int $etablissementId, ?int $serviceId): string
    {
        $pdo = Database::getConnection();
        for ($jour = 0; $jour < 21; $jour++) {
            $date = date('Y-m-d', strtotime("+{$jour} days"));
            if ((int) date('N', strtotime($date)) >= 6) {
                continue; // week-end
            }
            $sql = "SELECT COUNT(*) FROM examens
                    WHERE etablissement_id = :e AND date_planifiee IS NOT NULL
                      AND DATE(date_planifiee) = :d AND deleted_at IS NULL
                      AND statut IN ('prescrit', 'planifie', 'en_cours')";
            $params = ['e' => $etablissementId, 'd' => $date];
            if ($serviceId !== null) {
                $sql .= ' AND service_id = :s';
                $params['s'] = $serviceId;
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $occupes = (int) $stmt->fetchColumn();

            if ($occupes < 16) {
                $minutes = 8 * 60 + $occupes * 30; // a partir de 08:00
                return $date . ' ' . sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
            }
        }

        return date('Y-m-d', strtotime('+1 day')) . ' 08:00:00';
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT e.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient, p.date_naissance, p.sexe,
                    u.nom AS prescripteur_nom, u.prenom AS prescripteur_prenom,
                    s.nom AS service_nom, r.nom AS realisateur_nom, r.prenom AS realisateur_prenom
             FROM examens e
             INNER JOIN patients p ON p.id = e.patient_id
             LEFT JOIN utilisateurs u ON u.id = e.prescripteur_id
             LEFT JOIN services s ON s.id = e.service_id
             LEFT JOIN utilisateurs r ON r.id = e.realise_par
             WHERE e.id = :id AND e.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultat === false ? null : $resultat;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourConsultation(int $consultationId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT e.*, s.nom AS service_nom FROM examens e
             LEFT JOIN services s ON s.id = e.service_id
             WHERE e.consultation_id = :c AND e.deleted_at IS NULL
             ORDER BY e.created_at DESC'
        );
        $stmt->execute(['c' => $consultationId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Examens prescrits par un praticien (suivi cote medecin), les plus recents d'abord.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourPrescripteur(int $prescripteurId, ?string $statut = null, int $limite = 100): array
    {
        $cond = $statut !== null && isset(self::STATUTS[$statut]) ? ' AND e.statut = :s' : '';
        $stmt = Database::getConnection()->prepare(
            'SELECT e.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient, s.nom AS service_nom
             FROM examens e
             INNER JOIN patients p ON p.id = e.patient_id
             LEFT JOIN services s ON s.id = e.service_id
             WHERE e.prescripteur_id = :pr AND e.deleted_at IS NULL' . $cond . '
             ORDER BY e.date_prescription DESC
             LIMIT ' . (int) $limite
        );
        $params = ['pr' => $prescripteurId];
        if ($cond !== '') {
            $params['s'] = $statut;
        }
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Examens d'un patient (portail patient) : liste chronologique, resultats compris.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT e.*, s.nom AS service_nom, u.nom AS prescripteur_nom, u.prenom AS prescripteur_prenom
             FROM examens e
             LEFT JOIN services s ON s.id = e.service_id
             LEFT JOIN utilisateurs u ON u.id = e.prescripteur_id
             WHERE e.patient_id = :p AND e.deleted_at IS NULL
             ORDER BY e.date_prescription DESC'
        );
        $stmt->execute(['p' => $patientId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Examens a planifier (statut prescrit) de l'etablissement - vue secretaire.
     *
     * @return array<int, array<string, mixed>>
     */
    /**
     * Examens planifies d'un ou plusieurs services sur une periode (agenda hebdomadaire du service :
     * radiologue / laborantin voient les examens routes vers leur service).
     *
     * @param array<int, int> $serviceIds
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourServicesEtPeriode(int $etablissementId, array $serviceIds, string $debut, string $fin): array
    {
        $serviceIds = array_values(array_unique(array_map('intval', $serviceIds)));
        if ($serviceIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
        $stmt = Database::getConnection()->prepare(
            "SELECT e.id, e.type_examen, e.date_planifiee, e.statut, e.priorite, e.service_id,
                    p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient, s.nom AS service_nom
             FROM examens e
             INNER JOIN patients p ON p.id = e.patient_id
             LEFT JOIN services s ON s.id = e.service_id
             WHERE e.etablissement_id = ? AND e.service_id IN ($placeholders)
               AND e.date_planifiee IS NOT NULL AND e.date_planifiee >= ? AND e.date_planifiee < ?
               AND e.deleted_at IS NULL
             ORDER BY e.date_planifiee"
        );
        $stmt->execute(array_merge([$etablissementId], $serviceIds, [$debut, $fin]));

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function listerAPlanifier(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT e.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    u.nom AS prescripteur_nom, u.prenom AS prescripteur_prenom, s.nom AS service_nom
             FROM examens e
             INNER JOIN patients p ON p.id = e.patient_id
             LEFT JOIN utilisateurs u ON u.id = e.prescripteur_id
             LEFT JOIN services s ON s.id = e.service_id
             WHERE e.etablissement_id = :e AND e.deleted_at IS NULL AND e.statut IN ('prescrit', 'planifie')
             ORDER BY (e.statut = 'prescrit') DESC, e.priorite = 'urgente' DESC, e.date_prescription ASC"
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Examens d'un ou plusieurs services (dashboard laborantin / radiologue).
     *
     * @param array<int, int> $serviceIds
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourServices(array $serviceIds, ?string $statut = null): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $serviceIds))));
        if ($ids === []) {
            return [];
        }
        $marqueurs = [];
        $params = [];
        foreach ($ids as $i => $sid) {
            $marqueurs[] = ":s{$i}";
            $params["s{$i}"] = $sid;
        }
        $condStatut = '';
        if ($statut !== null && isset(self::STATUTS[$statut])) {
            $condStatut = ' AND e.statut = :statut';
            $params['statut'] = $statut;
        }

        $stmt = Database::getConnection()->prepare(
            "SELECT e.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    u.nom AS prescripteur_nom, u.prenom AS prescripteur_prenom, s.nom AS service_nom
             FROM examens e
             INNER JOIN patients p ON p.id = e.patient_id
             LEFT JOIN utilisateurs u ON u.id = e.prescripteur_id
             LEFT JOIN services s ON s.id = e.service_id
             WHERE e.service_id IN (" . implode(', ', $marqueurs) . ") AND e.deleted_at IS NULL
               AND e.statut <> 'annule'" . $condStatut . "
             ORDER BY CASE WHEN e.priorite = 'urgente' THEN 0 ELSE 1 END,
                      CASE e.statut
                          WHEN 'planifie' THEN 1
                          WHEN 'en_cours' THEN 2
                          WHEN 'resultat_disponible' THEN 3
                          ELSE 0
                      END,
                      COALESCE(e.date_planifiee, e.date_prescription) ASC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function planifier(int $id, ?int $serviceId, string $datePlanifiee): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE examens SET statut = 'planifie', service_id = COALESCE(:s, service_id), date_planifiee = :d
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['s' => $serviceId, 'd' => $datePlanifiee, 'id' => $id]);
    }

    public static function demarrer(int $id, int $realisateurId): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE examens SET statut = 'en_cours', realise_par = :r WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['r' => $realisateurId, 'id' => $id]);
    }

    public static function enregistrerResultat(int $id, int $realisateurId, string $conclusion, ?string $detail): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE examens SET statut = 'resultat_disponible', realise_par = :r,
                    resultat_conclusion = :c, resultat_detail = :d, date_resultat = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['r' => $realisateurId, 'c' => $conclusion, 'd' => $detail, 'id' => $id]);
    }

    public static function annuler(int $id): void
    {
        $stmt = Database::getConnection()->prepare("UPDATE examens SET statut = 'annule' WHERE id = :id AND deleted_at IS NULL");
        $stmt->execute(['id' => $id]);
    }

    public static function compterAPlanifier(int $etablissementId): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM examens WHERE etablissement_id = :e AND statut = 'prescrit' AND deleted_at IS NULL"
        );
        $stmt->execute(['e' => $etablissementId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @param array<int, int> $serviceIds
     */
    public static function compterAFairePourServices(array $serviceIds): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $serviceIds))));
        if ($ids === []) {
            return 0;
        }
        $in = implode(',', $ids);
        $stmt = Database::getConnection()->query(
            "SELECT COUNT(*) FROM examens WHERE service_id IN ({$in}) AND statut IN ('planifie','en_cours') AND deleted_at IS NULL"
        );

        return (int) $stmt->fetchColumn();
    }
}
