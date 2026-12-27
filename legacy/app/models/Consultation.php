<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

final class Consultation
{
    /**
     * Champs medicaux modifiables - partages entre la mise a jour, la correction post-cloture
     * et la photographie de version (table 84).
     */
    public const CHAMPS_MEDICAUX = [
        'type_consultation', 'motif', 'histoire_maladie', 'symptomes', 'examen_clinique', 'observations',
        'tension_arterielle', 'frequence_cardiaque', 'temperature', 'frequence_respiratoire',
        'saturation_oxygene', 'poids', 'taille', 'imc', 'glycemie', 'perimetre_cranien',
        'diagnostic_principal', 'diagnostics_secondaires', 'certitude_diagnostic', 'traitement',
    ];

    public const CHAMPS_CONSTANTES = [
        'tension_arterielle', 'frequence_cardiaque', 'temperature', 'frequence_respiratoire',
        'saturation_oxygene', 'poids', 'taille', 'imc', 'glycemie', 'perimetre_cranien',
    ];

    /**
     * Dashboard : nombre de consultations en cours de l'etablissement.
     */
    public static function compterEnCours(int $etablissementId, ?int $professionnelId = null): int
    {
        $filtrePro = $professionnelId !== null ? ' AND professionnel_id = :scope_pro' : '';
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM consultations
             WHERE etablissement_id = :etablissement_id AND statut = 'en_cours' AND deleted_at IS NULL" . $filtrePro
        );
        $params = ['etablissement_id' => $etablissementId];
        if ($professionnelId !== null) {
            $params['scope_pro'] = $professionnelId;
        }
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Dashboard : nombre de consultations d'une date pour l'etablissement (optionnellement
     * cantonne a un professionnel). Sert au stat "Consultations du jour".
     */
    public static function compterPourDate(int $etablissementId, string $date, ?int $professionnelId = null): int
    {
        $filtrePro = $professionnelId !== null ? ' AND professionnel_id = :scope_pro' : '';
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM consultations
             WHERE etablissement_id = :etablissement_id AND date_consultation = :date AND deleted_at IS NULL" . $filtrePro
        );
        $params = ['etablissement_id' => $etablissementId, 'date' => $date];
        if ($professionnelId !== null) {
            $params['scope_pro'] = $professionnelId;
        }
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public static function paginate(int $page, int $perPage, array $filtres, ?string $search, int $etablissementId, ?int $professionnelId = null, ?int $interneId = null): array
    {
        $pdo = Database::getConnection();
        $conditions = ['c.deleted_at IS NULL', 'c.etablissement_id = :etablissement_id'];
        $params = ['etablissement_id' => $etablissementId];

        // Cantonnement praticien : ne montrer que ses propres consultations.
        if ($professionnelId !== null) {
            $conditions[] = 'c.professionnel_id = :scope_pro';
            $params['scope_pro'] = $professionnelId;
        }

        // Interne : il ne voit que les consultations que le medecin lui a affectees.
        if ($interneId !== null) {
            $conditions[] = 'c.interne_id = :scope_interne';
            $params['scope_interne'] = $interneId;
        }

        if ($search !== null && trim($search) !== '') {
            $conditions[] = '(p.nom LIKE :recherche1 OR p.prenom LIKE :recherche2 OR p.numero_patient LIKE :recherche3)';
            $params['recherche1'] = '%' . $search . '%';
            $params['recherche2'] = '%' . $search . '%';
            $params['recherche3'] = '%' . $search . '%';
        }

        if (!empty($filtres['statut'])) {
            $conditions[] = 'c.statut = :statut';
            $params['statut'] = $filtres['statut'];
        }

        if (!empty($filtres['date'])) {
            $conditions[] = 'c.date_consultation = :date';
            $params['date'] = $filtres['date'];
        }

        $where = implode(' AND ', $conditions);
        $baseSql = 'FROM consultations c
             INNER JOIN patients p ON p.id = c.patient_id
             INNER JOIN utilisateurs u ON u.id = c.professionnel_id
             WHERE ' . $where;

        $countStmt = $pdo->prepare('SELECT COUNT(*) ' . $baseSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare(
            "SELECT c.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    u.nom AS professionnel_nom, u.prenom AS professionnel_prenom
             {$baseSql}
             ORDER BY c.date_consultation DESC, c.heure_debut DESC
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
            'SELECT c.*, u.nom AS professionnel_nom, u.prenom AS professionnel_prenom
             FROM consultations c
             INNER JOIN utilisateurs u ON u.id = c.professionnel_id
             WHERE c.patient_id = :patient_id AND c.deleted_at IS NULL
             ORDER BY c.date_consultation DESC, c.heure_debut DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    /**
     * Consultations d'une date donnee pour un etablissement (dashboard secretaire).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourDate(int $etablissementId, string $date, int $limite = 50): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT c.id, c.heure_debut, c.statut, c.motif, c.diagnostic_principal,
                    p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    u.nom AS professionnel_nom, u.prenom AS professionnel_prenom
             FROM consultations c
             INNER JOIN patients p ON p.id = c.patient_id
             INNER JOIN utilisateurs u ON u.id = c.professionnel_id
             WHERE c.etablissement_id = :e AND c.date_consultation = :d AND c.deleted_at IS NULL
             ORDER BY c.heure_debut ASC
             LIMIT " . (int) $limite
        );
        $stmt->execute(['e' => $etablissementId, 'd' => $date]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Consultations d'un mois donne pour l'etablissement (flux secretaire : suivi des
     * consultations effectuees du mois). $mois au format 'YYYY-MM'. Triees de la plus recente
     * a la plus ancienne.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourMois(int $etablissementId, string $mois, int $limite = 500): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT c.id, c.date_consultation, c.heure_debut, c.statut, c.motif, c.diagnostic_principal,
                    p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    u.nom AS professionnel_nom, u.prenom AS professionnel_prenom
             FROM consultations c
             INNER JOIN patients p ON p.id = c.patient_id
             INNER JOIN utilisateurs u ON u.id = c.professionnel_id
             WHERE c.etablissement_id = :e AND TO_CHAR(c.date_consultation, 'YYYY-MM') = :m AND c.deleted_at IS NULL
             ORDER BY c.date_consultation DESC, c.heure_debut DESC
             LIMIT " . (int) $limite
        );
        $stmt->execute(['e' => $etablissementId, 'm' => $mois]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Consultations "a encaisser" par le caissier : consultations recentes de l'etablissement qui
     * n'ont pas encore de ticket paye (flux : le secretariat cree la consultation, le caissier
     * encaisse le ticket au guichet). Le motif tient lieu de resume (type de consultation).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerAEncaisser(int $etablissementId, int $limite = 50): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT c.id, c.date_consultation, c.heure_debut, c.motif, c.patient_id,
                    p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    u.nom AS professionnel_nom, u.prenom AS professionnel_prenom,
                    rp.tarif_consultation AS tarif
             FROM consultations c
             INNER JOIN patients p ON p.id = c.patient_id
             INNER JOIN utilisateurs u ON u.id = c.professionnel_id
             LEFT JOIN ressources_planifiables rp
                    ON rp.reference_id = c.professionnel_id AND rp.type = 'professionnel'
                   AND rp.etablissement_id = c.etablissement_id AND rp.deleted_at IS NULL
             WHERE c.etablissement_id = :e AND c.deleted_at IS NULL
               AND c.date_consultation >= (CURRENT_DATE - INTERVAL '7 days')
               AND NOT EXISTS (
                   SELECT 1 FROM tickets_admission t
                   WHERE t.consultation_id = c.id AND t.statut = 'paye' AND t.deleted_at IS NULL
               )
             ORDER BY c.date_consultation DESC, c.heure_debut DESC
             LIMIT " . (int) $limite
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Consultations d'un professionnel sur une periode (agenda hebdomadaire du medecin).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourProfessionnelEtPeriode(int $professionnelId, string $debut, string $fin): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT c.id, c.date_consultation, c.heure_debut, c.heure_fin, c.statut, c.motif, c.type_consultation,
                    p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient
             FROM consultations c
             INNER JOIN patients p ON p.id = c.patient_id
             WHERE c.professionnel_id = :pro AND c.deleted_at IS NULL
               AND DATE(c.date_consultation) >= DATE(:debut) AND DATE(c.date_consultation) < DATE(:fin)
             ORDER BY c.date_consultation, c.heure_debut"
        );
        $stmt->execute(['pro' => $professionnelId, 'debut' => $debut, 'fin' => $fin]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * Cree une consultation "brouillon" minimale (flux secretaire) : le medecin assigne la
     * completera. Statut en_cours, date du jour ; les champs medicaux restent vides.
     */
    public static function creerBrouillon(int $patientId, int $professionnelId, int $etablissementId, string $motif): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO consultations (patient_id, professionnel_id, etablissement_id, type_consultation, date_consultation, heure_debut, statut, motif)
             VALUES (:p, :pr, :e, 'generale', CURRENT_DATE, CURRENT_TIMESTAMP, 'en_cours', :m)"
        );
        $stmt->execute(['p' => $patientId, 'pr' => $professionnelId, 'e' => $etablissementId, 'm' => $motif]);

        return (int) $pdo->lastInsertId("consultations_id_seq");
    }

    /** Affecte (ou retire) un interne a une consultation (#19b). */
    public static function assignerInterne(int $id, ?int $interneId): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE consultations SET interne_id = :i WHERE id = :id');
        $stmt->execute(['i' => $interneId, 'id' => $id]);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT c.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    p.etablissement_id AS patient_etablissement_id, p.dossier_medical_complet,
                    u.nom AS professionnel_nom, u.prenom AS professionnel_prenom
             FROM consultations c
             INNER JOIN patients p ON p.id = c.patient_id
             INNER JOIN utilisateurs u ON u.id = c.professionnel_id
             WHERE c.id = :id AND c.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * Consultation en cours deja ouverte pour un rendez-vous donne - empeche d'en demarrer
     * deux pour le meme rendez-vous.
     */
    public static function trouverPourRendezVous(int $rendezVousId): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM consultations WHERE rendez_vous_id = :rendez_vous_id AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute(['rendez_vous_id' => $rendezVousId]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO consultations
                (patient_id, professionnel_id, rendez_vous_id, etablissement_id, type_consultation,
                 date_consultation, heure_debut, statut, motif, histoire_maladie, symptomes, examen_clinique,
                 observations, tension_arterielle, frequence_cardiaque, temperature, frequence_respiratoire,
                 saturation_oxygene, poids, taille, imc, glycemie, perimetre_cranien,
                 diagnostic_principal, diagnostics_secondaires, certitude_diagnostic, traitement)
             VALUES
                (:patient_id, :professionnel_id, :rendez_vous_id, :etablissement_id, :type_consultation,
                 :date_consultation, :heure_debut, :statut, :motif, :histoire_maladie, :symptomes, :examen_clinique,
                 :observations, :tension_arterielle, :frequence_cardiaque, :temperature, :frequence_respiratoire,
                 :saturation_oxygene, :poids, :taille, :imc, :glycemie, :perimetre_cranien,
                 :diagnostic_principal, :diagnostics_secondaires, :certitude_diagnostic, :traitement)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("consultations_id_seq");
    }

    /**
     * Met a jour uniquement les champs medicaux fournis (mise a jour complete, saisie des
     * constantes seules - RCS-005 - ou correction post-cloture).
     */
    public static function updateChamps(int $id, array $champs): void
    {
        $colonnes = array_intersect_key($champs, array_flip(self::CHAMPS_MEDICAUX));

        if ($colonnes === []) {
            return;
        }

        $assignations = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($colonnes)));

        $stmt = Database::getConnection()->prepare(
            "UPDATE consultations SET {$assignations} WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute($colonnes + ['id' => $id]);
    }

    public static function cloturer(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE consultations SET statut = 'cloturee', heure_fin = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
    }

    /** Reouverture d'une consultation cloturee (retour en 'en_cours', heure_fin effacee). */
    public static function rouvrir(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE consultations SET statut = 'en_cours', heure_fin = NULL WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
    }
}
