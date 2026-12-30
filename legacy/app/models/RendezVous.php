<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

final class RendezVous
{
    private const SORTABLE_COLUMNS = [
        'date' => 'r.date_rdv',
        'heure' => 'r.heure_rdv',
        'patient' => 'p.nom',
        'professionnel' => 'rp.nom',
    ];

    public static function paginate(
        int $page,
        int $perPage,
        array $filtres,
        ?string $search,
        string $sort,
        string $direction,
        int $etablissementId,
        ?int $professionnelRessourceId = null
    ): array {
        $pdo = Database::getConnection();
        $conditions = ['r.deleted_at IS NULL', 'r.etablissement_id = :etablissement_id'];
        $params = ['etablissement_id' => $etablissementId];

        // Cantonnement praticien : ne montrer que les rendez-vous de sa ressource.
        if ($professionnelRessourceId !== null) {
            $conditions[] = 'r.professionnel_ressource_id = :scope_pro';
            $params['scope_pro'] = $professionnelRessourceId;
        }

        if ($search !== null && trim($search) !== '') {
            $conditions[] = '(p.nom LIKE :recherche1 OR p.prenom LIKE :recherche2 OR p.numero_patient LIKE :recherche3 OR rp.nom LIKE :recherche4)';
            $params['recherche1'] = '%' . $search . '%';
            $params['recherche2'] = '%' . $search . '%';
            $params['recherche3'] = '%' . $search . '%';
            $params['recherche4'] = '%' . $search . '%';
        }

        if (!empty($filtres['statut'])) {
            $conditions[] = 'r.statut = :statut';
            $params['statut'] = $filtres['statut'];
        }

        if (!empty($filtres['date'])) {
            $conditions[] = 'r.date_rdv = :date';
            $params['date'] = $filtres['date'];
        }

        if (!empty($filtres['professionnel_ressource_id'])) {
            $conditions[] = 'r.professionnel_ressource_id = :professionnel_id';
            $params['professionnel_id'] = $filtres['professionnel_ressource_id'];
        }

        $where = implode(' AND ', $conditions);
        $orderColumn = self::SORTABLE_COLUMNS[$sort] ?? 'r.date_rdv';
        $orderDirection = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $baseSql = 'FROM rendez_vous r
             INNER JOIN patients p ON p.id = r.patient_id
             INNER JOIN ressources_planifiables rp ON rp.id = r.professionnel_ressource_id
             WHERE ' . $where;

        $countStmt = $pdo->prepare('SELECT COUNT(*) ' . $baseSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare(
            "SELECT r.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    rp.nom AS professionnel_nom
             {$baseSql}
             ORDER BY {$orderColumn} {$orderDirection}, r.heure_rdv {$orderDirection}
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT r.*, rp.nom AS professionnel_nom, rs.nom AS salle_nom
             FROM rendez_vous r
             INNER JOIN ressources_planifiables rp ON rp.id = r.professionnel_ressource_id
             LEFT JOIN ressources_planifiables rs ON rs.id = r.salle_ressource_id
             WHERE r.patient_id = :patient_id AND r.deleted_at IS NULL
             ORDER BY r.date_rdv DESC, r.heure_rdv DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    /**
     * Rendez-vous actifs (statuts non termines/annules) d'une ressource a une date donnee -
     * utilise pour la detection de chevauchement (3.5.1, "aucun conflit de planning").
     */
    public static function listerPourRessourceEtDate(int $ressourceId, string $date, ?int $excluId = null): array
    {
        $sql = "SELECT * FROM rendez_vous
                WHERE (professionnel_ressource_id = :ressource_id OR salle_ressource_id = :ressource_id2)
                  AND date_rdv = :date AND deleted_at IS NULL AND statut NOT IN ('annule', 'termine')";
        $params = ['ressource_id' => $ressourceId, 'ressource_id2' => $ressourceId, 'date' => $date];

        if ($excluId !== null) {
            $sql .= ' AND id != :exclu_id';
            $params['exclu_id'] = $excluId;
        }

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT r.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient, p.email AS patient_email, p.etablissement_id AS patient_etablissement_id,
                    rp.nom AS professionnel_nom, rs.nom AS salle_nom
             FROM rendez_vous r
             INNER JOIN patients p ON p.id = r.patient_id
             INNER JOIN ressources_planifiables rp ON rp.id = r.professionnel_ressource_id
             LEFT JOIN ressources_planifiables rs ON rs.id = r.salle_ressource_id
             WHERE r.id = :id AND r.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $data += ['serie_id' => null, 'adresse_visite' => null, 'instructions_acces' => null, 'gratuit' => 0];

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO rendez_vous
                (patient_id, professionnel_ressource_id, salle_ressource_id, etablissement_id, type_rendez_vous,
                 date_rdv, heure_rdv, duree_minutes, motif, observations, statut, gratuit, serie_id, adresse_visite, instructions_acces)
             VALUES
                (:patient_id, :professionnel_ressource_id, :salle_ressource_id, :etablissement_id, :type_rendez_vous,
                 :date_rdv, :heure_rdv, :duree_minutes, :motif, :observations, :statut, :gratuit, :serie_id, :adresse_visite, :instructions_acces)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("rendez_Vous_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $data += ['adresse_visite' => null, 'instructions_acces' => null];

        $stmt = Database::getConnection()->prepare(
            'UPDATE rendez_vous SET
                professionnel_ressource_id = :professionnel_ressource_id,
                salle_ressource_id = :salle_ressource_id,
                type_rendez_vous = :type_rendez_vous,
                date_rdv = :date_rdv,
                heure_rdv = :heure_rdv,
                duree_minutes = :duree_minutes,
                motif = :motif,
                observations = :observations,
                adresse_visite = :adresse_visite,
                instructions_acces = :instructions_acces
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    /**
     * Rattache la premiere occurrence d'une serie a elle-meme (3.5.17) - appelee une seule
     * fois, son identifiant n'etant connu qu'apres insertion.
     */
    public static function updateSerie(int $id, int $serieId): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE rendez_vous SET serie_id = :serie_id WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['serie_id' => $serieId, 'id' => $id]);
    }

    /**
     * Rendez-vous actifs d'une ressource chevauchant une periode date/heure - utilise pour
     * detecter les rendez-vous impactes par une indisponibilite (3.5.21) et les conflits
     * signales apres creation d'une urgence (3.5.18).
     */
    public static function listerActifsPourRessourceEtPeriode(int $ressourceId, string $debut, string $fin, ?int $excluId = null): array
    {
        $sql = "SELECT r.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient
                FROM rendez_vous r
                INNER JOIN patients p ON p.id = r.patient_id
                WHERE (r.professionnel_ressource_id = :ressource_id OR r.salle_ressource_id = :ressource_id2)
                  AND r.deleted_at IS NULL AND r.statut NOT IN ('annule', 'termine')
                  AND (r.date_rdv::timestamp + r.heure_rdv) < :fin
                  AND ((r.date_rdv::timestamp + r.heure_rdv) + (r.duree_minutes * INTERVAL '1 minute')) > :debut";
        $params = ['ressource_id' => $ressourceId, 'ressource_id2' => $ressourceId, 'fin' => $fin, 'debut' => $debut];

        if ($excluId !== null) {
            $sql .= ' AND r.id != :exclu_id';
            $params['exclu_id'] = $excluId;
        }

        $sql .= ' ORDER BY r.date_rdv, r.heure_rdv';

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Rendez-vous a venir non annules d'une ressource - utilise par l'export ICS (3.5.20).
     * Aucune donnee patient : seuls les creneaux sont exposes (regle obligatoire).
     */
    public static function listerAVenirPourRessource(int $ressourceId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT id, date_rdv, heure_rdv, duree_minutes FROM rendez_vous
             WHERE professionnel_ressource_id = :ressource_id AND deleted_at IS NULL
               AND statut NOT IN ('annule', 'termine') AND date_rdv >= CURRENT_DATE
             ORDER BY date_rdv, heure_rdv"
        );
        $stmt->execute(['ressource_id' => $ressourceId]);

        return $stmt->fetchAll();
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE rendez_vous SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }

    /**
     * Report (3.5.7) : deplace uniquement la date/heure, sans jamais toucher statut (voir
     * DATABASE_SCHEMA.md table 5).
     */
    public static function reporter(int $id, string $date, string $heure): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE rendez_vous SET date_rdv = :date_rdv, heure_rdv = :heure_rdv WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['date_rdv' => $date, 'heure_rdv' => $heure, 'id' => $id]);
    }

    /**
     * Dashboard : nombre de rendez-vous d'une date (statuts annule exclu).
     */
    public static function compterPourDate(int $etablissementId, string $date, ?int $professionnelRessourceId = null): int
    {
        $filtrePro = $professionnelRessourceId !== null ? ' AND professionnel_ressource_id = :scope_pro' : '';
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM rendez_vous
             WHERE etablissement_id = :etablissement_id AND date_rdv = :date_rdv
               AND statut <> 'annule' AND deleted_at IS NULL" . $filtrePro
        );
        $params = ['etablissement_id' => $etablissementId, 'date_rdv' => $date];
        if ($professionnelRessourceId !== null) {
            $params['scope_pro'] = $professionnelRessourceId;
        }
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Dashboard : volumes journaliers sur une periode (graphique 7 jours).
     *
     * @return array<string, int> date => nombre
     */
    public static function compterParJour(int $etablissementId, string $debut, string $fin, ?int $professionnelRessourceId = null): array
    {
        $filtrePro = $professionnelRessourceId !== null ? ' AND professionnel_ressource_id = :scope_pro' : '';
        $stmt = Database::getConnection()->prepare(
            "SELECT date_rdv, COUNT(*) AS nb FROM rendez_vous
             WHERE etablissement_id = :etablissement_id AND date_rdv BETWEEN :debut AND :fin
               AND statut <> 'annule' AND deleted_at IS NULL" . $filtrePro . "
             GROUP BY date_rdv"
        );
        $params = ['etablissement_id' => $etablissementId, 'debut' => $debut, 'fin' => $fin];
        if ($professionnelRessourceId !== null) {
            $params['scope_pro'] = $professionnelRessourceId;
        }
        $stmt->execute($params);

        $resultat = [];
        foreach ($stmt->fetchAll() as $ligne) {
            $resultat[$ligne['date_rdv']] = (int) $ligne['nb'];
        }

        return $resultat;
    }

    /**
     * Dashboard : rendez-vous d'une date, tries par heure (patients du jour).
     */
    public static function listerPourDate(int $etablissementId, string $date, int $limite = 8, ?int $professionnelRessourceId = null): array
    {
        $filtrePro = $professionnelRessourceId !== null ? ' AND r.professionnel_ressource_id = :scope_pro' : '';
        $stmt = Database::getConnection()->prepare(
            "SELECT r.*, p.nom AS patient_nom, p.prenom AS patient_prenom,
                    rp.nom AS professionnel_nom
             FROM rendez_vous r
             INNER JOIN patients p ON p.id = r.patient_id
             INNER JOIN ressources_planifiables rp ON rp.id = r.professionnel_ressource_id
             WHERE r.etablissement_id = :etablissement_id AND r.date_rdv = :date_rdv
               AND r.statut <> 'annule' AND r.deleted_at IS NULL" . $filtrePro . "
             ORDER BY r.heure_rdv ASC
             LIMIT :limite"
        );
        $stmt->bindValue('etablissement_id', $etablissementId, PDO::PARAM_INT);
        $stmt->bindValue('date_rdv', $date);
        if ($professionnelRessourceId !== null) {
            $stmt->bindValue('scope_pro', $professionnelRessourceId, PDO::PARAM_INT);
        }
        $stmt->bindValue('limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Rendez-vous d'un mois donne pour l'etablissement (suivi d'activite secretaire). $mois au
     * format 'YYYY-MM'. Tries du plus recent au plus ancien.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourMois(int $etablissementId, string $mois, int $limite = 500): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT r.id, r.date_rdv, r.heure_rdv, r.statut, r.motif, r.type_rendez_vous,
                    p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    rp.nom AS professionnel_nom
             FROM rendez_vous r
             INNER JOIN patients p ON p.id = r.patient_id
             INNER JOIN ressources_planifiables rp ON rp.id = r.professionnel_ressource_id
             WHERE r.etablissement_id = :etablissement_id
               AND TO_CHAR(r.date_rdv, 'YYYY-MM') = :mois AND r.deleted_at IS NULL
             ORDER BY r.date_rdv DESC, r.heure_rdv DESC
             LIMIT " . (int) $limite
        );
        $stmt->execute(['etablissement_id' => $etablissementId, 'mois' => $mois]);

        return $stmt->fetchAll();
    }

    /**
     * Salle d'attente (3.5.14) : rendez-vous arrive de l'etablissement, tries par priorite
     * puis heure d'arrivee.
     */
    public static function listerSalleAttente(int $etablissementId, ?int $professionnelRessourceId = null): array
    {
        $filtrePro = $professionnelRessourceId !== null ? ' AND r.professionnel_ressource_id = :scope_pro' : '';
        $stmt = Database::getConnection()->prepare(
            "SELECT r.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    rp.nom AS professionnel_nom
             FROM rendez_vous r
             INNER JOIN patients p ON p.id = r.patient_id
             INNER JOIN ressources_planifiables rp ON rp.id = r.professionnel_ressource_id
             WHERE r.etablissement_id = :etablissement_id AND r.statut = 'arrive' AND r.deleted_at IS NULL" . $filtrePro . "
             ORDER BY CASE r.priorite_salle_attente
                          WHEN 'tres_urgente' THEN 1
                          WHEN 'urgente' THEN 2
                          WHEN 'normale' THEN 3
                          ELSE 0
                      END,
                      r.heure_arrivee ASC"
        );
        $params = ['etablissement_id' => $etablissementId];
        if ($professionnelRessourceId !== null) {
            $params['scope_pro'] = $professionnelRessourceId;
        }
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Check-in (3.5.13) : horodatage automatique de l'arrivee, priorite initialisee a
     * normale (3.5.14) - sauf pour un rendez-vous d'urgence (3.5.18, tache 3.7), qui entre
     * en salle d'attente en priorite maximale d'office.
     */
    public static function checkin(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE rendez_vous SET statut = 'arrive', heure_arrivee = CURRENT_TIMESTAMP,
                priorite_salle_attente = CASE
                    WHEN type_rendez_vous = 'urgence' THEN 'tres_urgente'
                    ELSE 'normale'
                END
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
    }

    /**
     * Appel du patient (3.5.15) : l'heure d'appel sert de base au calcul de la duree de
     * consultation (regle obligatoire).
     */
    public static function appeler(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE rendez_vous SET statut = 'en_consultation', heure_appel = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
    }

    /**
     * Check-out (3.5.16) : horodatage de fin, la duree reelle restant deductible de
     * heure_appel/heure_cloture a des fins statistiques (regle obligatoire).
     */
    public static function cloturer(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE rendez_vous SET statut = 'termine', heure_cloture = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
    }

    public static function updatePriorite(int $id, string $priorite): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE rendez_vous SET priorite_salle_attente = :priorite WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['priorite' => $priorite, 'id' => $id]);
    }
}
