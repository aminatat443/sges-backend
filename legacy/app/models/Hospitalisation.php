<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Hospitalisations (table 11 revisee, chapitre 3.9-B) : admission sur un lit d'un service,
 * cycle de vie en_cours -> terminee (Workflow Engine).
 */
final class Hospitalisation
{
    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT h.*, p.prenom AS patient_prenom, p.nom AS patient_nom, p.numero_patient,
                    s.nom AS service_nom, l.numero AS lit_numero,
                    c.nom AS chambre_nom, c.type_chambre, c.etage,
                    u.prenom AS medecin_prenom, u.nom AS medecin_nom
             FROM hospitalisations h
             INNER JOIN patients p ON p.id = h.patient_id
             INNER JOIN services s ON s.id = h.service_id
             INNER JOIN lits l ON l.id = h.lit_id
             INNER JOIN chambres c ON c.id = l.chambre_id
             INNER JOIN utilisateurs u ON u.id = h.medecin_id
             WHERE h.id = :id AND h.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function listerEnCours(int $etablissementId, ?int $serviceId = null, ?array $serviceIds = null): array
    {
        $conditions = ["h.etablissement_id = :etablissement_id", "h.statut = 'en_cours'", 'h.deleted_at IS NULL'];
        $params = ['etablissement_id' => $etablissementId];

        if ($serviceIds !== null) {
            // Rattachement multi-services : ne montrer que les hospitalisations de ces services.
            $ids = array_values(array_unique(array_filter(array_map('intval', $serviceIds))));
            if ($ids === []) {
                $conditions[] = '1 = 0';
            } else {
                $marqueurs = [];
                foreach ($ids as $i => $sid) {
                    $marqueurs[] = ":hsvc{$i}";
                    $params["hsvc{$i}"] = $sid;
                }
                $conditions[] = 'h.service_id IN (' . implode(', ', $marqueurs) . ')';
            }
        } elseif ($serviceId !== null) {
            $conditions[] = 'h.service_id = :service_id';
            $params['service_id'] = $serviceId;
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT h.*, p.prenom AS patient_prenom, p.nom AS patient_nom, p.numero_patient,
                    s.nom AS service_nom, l.numero AS lit_numero, c.nom AS chambre_nom,
                    u.prenom AS medecin_prenom, u.nom AS medecin_nom
             FROM hospitalisations h
             INNER JOIN patients p ON p.id = h.patient_id
             INNER JOIN services s ON s.id = h.service_id
             INNER JOIN lits l ON l.id = h.lit_id
             INNER JOIN chambres c ON c.id = l.chambre_id
             INNER JOIN utilisateurs u ON u.id = h.medecin_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY h.date_admission DESC'
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Hospitalisations en cours dont le medecin est responsable (sidebar "Hospitalisation" du medecin,
     * tous services confondus - il ne voit que SES patients hospitalises).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourMedecin(int $etablissementId, int $medecinId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT h.*, p.prenom AS patient_prenom, p.nom AS patient_nom, p.numero_patient,
                    s.nom AS service_nom, l.numero AS lit_numero, c.nom AS chambre_nom,
                    u.prenom AS medecin_prenom, u.nom AS medecin_nom
             FROM hospitalisations h
             INNER JOIN patients p ON p.id = h.patient_id
             INNER JOIN services s ON s.id = h.service_id
             INNER JOIN lits l ON l.id = h.lit_id
             INNER JOIN chambres c ON c.id = l.chambre_id
             INNER JOIN utilisateurs u ON u.id = h.medecin_id
             WHERE h.etablissement_id = :e AND h.medecin_id = :m AND h.statut = 'en_cours' AND h.deleted_at IS NULL
             ORDER BY h.date_admission DESC"
        );
        $stmt->execute(['e' => $etablissementId, 'm' => $medecinId]);

        return $stmt->fetchAll();
    }

    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT h.*, s.nom AS service_nom, l.numero AS lit_numero, c.nom AS chambre_nom,
                    u.prenom AS medecin_prenom, u.nom AS medecin_nom
             FROM hospitalisations h
             INNER JOIN services s ON s.id = h.service_id
             INNER JOIN lits l ON l.id = h.lit_id
             INNER JOIN chambres c ON c.id = l.chambre_id
             INNER JOIN utilisateurs u ON u.id = h.medecin_id
             WHERE h.patient_id = :patient_id AND h.deleted_at IS NULL
             ORDER BY h.date_admission DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    public static function trouverEnCoursPourPatient(int $patientId): ?array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM hospitalisations
             WHERE patient_id = :patient_id AND statut = 'en_cours' AND deleted_at IS NULL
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
            "INSERT INTO hospitalisations
                (patient_id, etablissement_id, service_id, lit_id, medecin_id, motif,
                 date_admission, date_sortie_prevue, statut)
             VALUES
                (:patient_id, :etablissement_id, :service_id, :lit_id, :medecin_id, :motif,
                 :date_admission, :date_sortie_prevue, 'en_cours')"
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("hospitalisations_id_seq");
    }

    public static function terminer(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE hospitalisations SET statut = 'terminee', date_sortie = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
    }

    public static function changerLit(int $id, int $litId): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE hospitalisations SET lit_id = :lit_id,
                    service_id = (SELECT c.service_id FROM lits l INNER JOIN chambres c ON c.id = l.chambre_id WHERE l.id = :lit_id2)
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['lit_id' => $litId, 'lit_id2' => $litId, 'id' => $id]);
    }
}
