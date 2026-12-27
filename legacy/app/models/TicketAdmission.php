<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

/**
 * Ticket d'admission (module demo CHU Novacare) : encaissement au guichet avant liberation de la
 * patiente dans la liste d'attente. Modes locaux : Espece, Wave, Orange Money (numero de
 * transaction mobile obligatoire pour Wave/Orange Money).
 */
final class TicketAdmission
{
    public const MODES = [
        'espece' => 'Espece',
        'wave' => 'Wave',
        'orange_money' => 'Orange Money',
    ];

    /**
     * @param array<string, mixed> $donnees
     */
    public static function create(array $donnees): int
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO tickets_admission (etablissement_id, patient_id, rendez_vous_id, consultation_id, date_admission, service_libelle, numero_ticket, montant, mode_paiement, numero_transaction, code_verification, statut, canal, encaisse_par)
             VALUES (:e, :p, :rdv, :consult, :date_adm, :service_lib, :num, :montant, :mode, :tx, :code, :statut, :canal, :enc)'
        );
        $stmt->execute([
            'e' => $donnees['etablissement_id'],
            'p' => $donnees['patient_id'],
            'rdv' => $donnees['rendez_vous_id'] ?? null,
            'consult' => $donnees['consultation_id'] ?? null,
            'date_adm' => $donnees['date_admission'] ?? null,
            'service_lib' => $donnees['service_libelle'] ?? null,
            'num' => $donnees['numero_ticket'],
            'montant' => $donnees['montant'],
            'mode' => $donnees['mode_paiement'],
            'tx' => $donnees['numero_transaction'] ?? null,
            'code' => $donnees['code_verification'] ?? bin2hex(random_bytes(8)),
            'statut' => $donnees['statut'] ?? 'paye',
            'canal' => $donnees['canal'] ?? 'en_ligne',
            'enc' => $donnees['encaisse_par'] ?? null,
        ]);

        return (int) Database::getConnection()->lastInsertId("tickets_admission_id_seq");
    }

    /** Ticket d'un patient (pour le recu a presenter au vigile), avec l'identite du patient. */
    public static function trouverPourPatient(int $id, int $patientId): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT t.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient, p.date_naissance,
                    r.date_rdv, r.heure_rdv, rp.nom AS praticien_nom
             FROM tickets_admission t
             INNER JOIN patients p ON p.id = t.patient_id
             LEFT JOIN rendez_vous r ON r.id = t.rendez_vous_id
             LEFT JOIN ressources_planifiables rp ON rp.id = r.professionnel_ressource_id
             WHERE t.id = :id AND t.patient_id = :pid AND t.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id, 'pid' => $patientId]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /** Tickets d'un patient (portail : "Mes tickets"), avec l'info du rendez-vous eventuel. */
    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT t.*, r.date_rdv, r.heure_rdv, rp.nom AS praticien_nom
             FROM tickets_admission t
             LEFT JOIN rendez_vous r ON r.id = t.rendez_vous_id
             LEFT JOIN ressources_planifiables rp ON rp.id = r.professionnel_ressource_id
             WHERE t.patient_id = :p AND t.deleted_at IS NULL
             ORDER BY t.created_at DESC'
        );
        $stmt->execute(['p' => $patientId]);

        return $stmt->fetchAll();
    }

    /** Verification d'authenticite d'un recu (par le vigile) : ticket par numero, avec l'identite. */
    public static function trouverParNumero(string $numeroTicket): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT t.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    r.date_rdv, r.heure_rdv, rp.nom AS praticien_nom
             FROM tickets_admission t
             INNER JOIN patients p ON p.id = t.patient_id
             LEFT JOIN rendez_vous r ON r.id = t.rendez_vous_id
             LEFT JOIN ressources_planifiables rp ON rp.id = r.professionnel_ressource_id
             WHERE t.numero_ticket = :num AND t.deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute(['num' => $numeroTicket]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /** Un ticket paye existe-t-il deja pour ce rendez-vous ? (evite le double paiement en ligne) */
    public static function existePourRdv(int $rendezVousId): bool
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT 1 FROM tickets_admission WHERE rendez_vous_id = :r AND statut = 'paye' AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute(['r' => $rendezVousId]);

        return $stmt->fetchColumn() !== false;
    }

    /** Une consultation a-t-elle deja ete encaissee (ticket paye) ? */
    public static function existePourConsultation(int $consultationId): bool
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT 1 FROM tickets_admission WHERE consultation_id = :c AND statut = 'paye' AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute(['c' => $consultationId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourEtablissement(int $etablissementId, int $limite = 100): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT t.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    u.nom AS encaisseur_nom, u.prenom AS encaisseur_prenom
             FROM tickets_admission t
             INNER JOIN patients p ON p.id = t.patient_id
             LEFT JOIN utilisateurs u ON u.id = t.encaisse_par
             WHERE t.etablissement_id = :e AND t.deleted_at IS NULL
             ORDER BY t.created_at DESC
             LIMIT ' . (int) $limite
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Compteurs du jour par mode de paiement + total encaisse.
     *
     * @return array{total: float, par_mode: array<string, int>, nombre: int}
     */
    public static function statistiquesDuJour(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT mode_paiement, COUNT(*) AS nb, COALESCE(SUM(montant), 0) AS total
             FROM tickets_admission
             WHERE etablissement_id = :e AND statut = 'paye' AND deleted_at IS NULL
               AND DATE(created_at) = CURRENT_DATE
             GROUP BY mode_paiement"
        );
        $stmt->execute(['e' => $etablissementId]);

        $parMode = array_fill_keys(array_keys(self::MODES), 0);
        $total = 0.0;
        $nombre = 0;
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $parMode[$ligne['mode_paiement']] = (int) $ligne['nb'];
            $total += (float) $ligne['total'];
            $nombre += (int) $ligne['nb'];
        }

        return ['total' => $total, 'par_mode' => $parMode, 'nombre' => $nombre];
    }

    /** Genere un numero de ticket unique du jour (TKT-AAAAMMJJ-XXXX). */
    public static function genererNumero(int $etablissementId): string
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT COUNT(*) FROM tickets_admission WHERE etablissement_id = :e AND DATE(created_at) = CURRENT_DATE'
        );
        $stmt->execute(['e' => $etablissementId]);
        $rang = (int) $stmt->fetchColumn() + 1;

        return 'TKT-' . date('Ymd') . '-' . str_pad((string) $rang, 4, '0', STR_PAD_LEFT);
    }
}
