<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Passages aux urgences (table 87, chapitre 3.9-C) : arrivee -> triage -> prise en
 * charge -> sortie/hospitalisation, chaque etape horodatee.
 */
final class PassageUrgence
{
    private const SELECT_COMPLET = 'SELECT pu.*,
                    p.prenom AS patient_prenom, p.nom AS patient_nom, p.numero_patient, p.date_naissance,
                    l.numero AS lit_numero, c.nom AS chambre_nom,
                    m.prenom AS medecin_prenom, m.nom AS medecin_nom,
                    t.prenom AS triage_prenom, t.nom AS triage_nom
             FROM passages_urgences pu
             INNER JOIN patients p ON p.id = pu.patient_id
             LEFT JOIN lits l ON l.id = pu.lit_id
             LEFT JOIN chambres c ON c.id = l.chambre_id
             LEFT JOIN utilisateurs m ON m.id = pu.medecin_id
             LEFT JOIN utilisateurs t ON t.id = pu.triage_par';

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            self::SELECT_COMPLET . ' WHERE pu.id = :id AND pu.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * File active des urgences : passages non clos, tries par gravite (les non tries en
     * tete, consideres potentiellement critiques) puis anciennete d'arrivee.
     */
    public static function listerActifs(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            self::SELECT_COMPLET . "
             WHERE pu.etablissement_id = :etablissement_id
               AND pu.statut IN ('en_attente_triage', 'en_attente', 'en_cours')
               AND pu.deleted_at IS NULL
             ORDER BY CASE pu.statut
                          WHEN 'en_attente_triage' THEN 1
                          WHEN 'en_attente' THEN 2
                          WHEN 'en_cours' THEN 3
                          ELSE 0
                      END,
                      CASE COALESCE(pu.niveau_triage, 'reanimation')
                          WHEN 'reanimation' THEN 1
                          WHEN 'tres_urgent' THEN 2
                          WHEN 'urgent' THEN 3
                          WHEN 'moins_urgent' THEN 4
                          WHEN 'non_urgent' THEN 5
                          ELSE 0
                      END,
                      pu.heure_arrivee ASC"
        );
        $stmt->execute(['etablissement_id' => $etablissementId]);

        return $stmt->fetchAll();
    }

    /**
     * Passages clos du jour (sortis ou hospitalises), pour l'historique du tableau de bord.
     */
    public static function listerClosDuJour(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            self::SELECT_COMPLET . "
             WHERE pu.etablissement_id = :etablissement_id
               AND pu.statut IN ('sorti', 'hospitalise')
               AND DATE(pu.heure_sortie) = CURRENT_DATE
               AND pu.deleted_at IS NULL
             ORDER BY pu.heure_sortie DESC"
        );
        $stmt->execute(['etablissement_id' => $etablissementId]);

        return $stmt->fetchAll();
    }

    public static function trouverActifPourPatient(int $patientId): ?array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM passages_urgences
             WHERE patient_id = :patient_id
               AND statut IN ('en_attente_triage', 'en_attente', 'en_cours')
               AND deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->execute(['patient_id' => $patientId]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO passages_urgences (patient_id, etablissement_id, motif, statut, heure_arrivee)
             VALUES (:patient_id, :etablissement_id, :motif, 'en_attente_triage', CURRENT_TIMESTAMP)"
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("passages_urgences_id_seq");
    }

    /**
     * Arrivee deja triee : le niveau de priorite est fixe des l'arrivee et le patient peut etre
     * directement affecte a un medecin (medecin_id, optionnel). Statut en_attente (pret pour la
     * prise en charge). $data : patient_id, etablissement_id, motif, niveau_triage, medecin_id (?null).
     */
    public static function creerTrie(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO passages_urgences (patient_id, etablissement_id, motif, niveau_triage, medecin_id, statut, heure_arrivee, heure_triage)
             VALUES (:patient_id, :etablissement_id, :motif, :niveau_triage, :medecin_id, 'en_attente', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)"
        );
        $stmt->execute($data + ['medecin_id' => null]);

        return (int) $pdo->lastInsertId("passages_urgences_id_seq");
    }

    public static function trier(int $id, string $niveau, ?string $observations, int $triagePar): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE passages_urgences
             SET statut = 'en_attente', niveau_triage = :niveau, observations_triage = :observations,
                 triage_par = :triage_par, heure_triage = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['niveau' => $niveau, 'observations' => $observations, 'triage_par' => $triagePar, 'id' => $id]);
    }

    /** Note des soins/actes realises pendant le passage aux urgences (dossier de soins d'urgence). */
    public static function enregistrerSoins(int $id, ?string $soins): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE passages_urgences SET soins_urgence = :soins, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['soins' => $soins, 'id' => $id]);
    }

    /**
     * Le medecin demande le transfert en hospitalisation : on horodate la demande (le statut reste
     * en_cours). L'infirmier urgentiste, notifie, realisera le transfert reel en choisissant le lit.
     */
    public static function demanderHospitalisation(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE passages_urgences SET hospitalisation_demandee_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
    }

    /** Affecte une patiente a un medecin (par l'infirmier urgentiste) sans changer le statut (reste en_attente). */
    public static function affecterMedecin(int $id, int $medecinId): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE passages_urgences SET medecin_id = :m, updated_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['m' => $medecinId, 'id' => $id]);
    }

    /** Un medecin est occupe s'il a deja une patiente en cours (prise en charge) - une a la fois. */
    public static function medecinAEnCours(int $medecinId, int $etablissementId): bool
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT 1 FROM passages_urgences WHERE medecin_id = :m AND etablissement_id = :e
             AND statut = 'en_cours' AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute(['m' => $medecinId, 'e' => $etablissementId]);

        return $stmt->fetchColumn() !== false;
    }

    public static function prendreEnCharge(int $id, int $medecinId): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE passages_urgences
             SET statut = 'en_cours', medecin_id = :medecin_id, heure_prise_en_charge = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['medecin_id' => $medecinId, 'id' => $id]);
    }

    public static function attribuerLit(int $id, ?int $litId): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE passages_urgences SET lit_id = :lit_id WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['lit_id' => $litId, 'id' => $id]);
    }

    public static function cloturer(int $id, string $statut, ?int $hospitalisationId = null): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE passages_urgences
             SET statut = :statut, hospitalisation_id = :hospitalisation_id, heure_sortie = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'hospitalisation_id' => $hospitalisationId, 'id' => $id]);
    }
}
