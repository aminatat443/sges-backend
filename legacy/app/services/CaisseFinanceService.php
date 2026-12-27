<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Synthese financiere de la caisse (22/07/2026) : recettes des tickets d'admission encaisses, par
 * mois et par mode de paiement, pour l'espace « Gestion financiere » du caissier. Portee sur son
 * etablissement. La date de reference est celle de l'encaissement (created_at).
 */
final class CaisseFinanceService
{
    private const MODES = ['espece' => 'Espèce', 'wave' => 'Wave', 'orange_money' => 'Orange Money'];

    /**
     * Mois (YYYY-MM) ayant des encaissements, du plus recent au plus ancien. Le mois courant est
     * toujours present (meme sans recette), pour rester selectionnable.
     *
     * @return array<int, string>
     */
    public static function moisDisponibles(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT DISTINCT TO_CHAR(created_at, 'YYYY-MM') AS mois
             FROM tickets_admission
             WHERE etablissement_id = :e AND statut = 'paye' AND deleted_at IS NULL
             ORDER BY mois DESC"
        );
        $stmt->execute(['e' => $etablissementId]);
        $mois = array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));

        $courant = date('Y-m');
        if (!in_array($courant, $mois, true)) {
            array_unshift($mois, $courant);
        }

        return $mois;
    }

    /**
     * Recapitulatif d'un mois : total encaisse, nombre de tickets, et ventilation par mode.
     *
     * @return array{total:float, nombre:int, parMode:array<string, array{libelle:string, montant:float, nombre:int}>}
     */
    public static function recap(int $etablissementId, string $mois): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT mode_paiement, COUNT(*) AS nombre, COALESCE(SUM(montant), 0) AS montant
             FROM tickets_admission
             WHERE etablissement_id = :e AND statut = 'paye' AND deleted_at IS NULL
               AND TO_CHAR(created_at, 'YYYY-MM') = :mois
             GROUP BY mode_paiement"
        );
        $stmt->execute(['e' => $etablissementId, 'mois' => $mois]);

        $parMode = [];
        foreach (self::MODES as $cle => $libelle) {
            $parMode[$cle] = ['libelle' => $libelle, 'montant' => 0.0, 'nombre' => 0];
        }
        $total = 0.0;
        $nombre = 0;
        foreach ($stmt->fetchAll() as $ligne) {
            $mode = (string) $ligne['mode_paiement'];
            if (!isset($parMode[$mode])) {
                $parMode[$mode] = ['libelle' => $mode, 'montant' => 0.0, 'nombre' => 0];
            }
            $parMode[$mode]['montant'] = (float) $ligne['montant'];
            $parMode[$mode]['nombre'] = (int) $ligne['nombre'];
            $total += (float) $ligne['montant'];
            $nombre += (int) $ligne['nombre'];
        }

        return ['total' => $total, 'nombre' => $nombre, 'parMode' => $parMode];
    }

    /**
     * Lignes detaillees d'un mois (pour le tableau et l'export).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function lignes(int $etablissementId, string $mois): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT t.numero_ticket, t.montant, t.mode_paiement, t.numero_transaction, t.created_at,
                    p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    t.canal
             FROM tickets_admission t
             INNER JOIN patients p ON p.id = t.patient_id
             WHERE t.etablissement_id = :e AND t.statut = 'paye' AND t.deleted_at IS NULL
               AND TO_CHAR(t.created_at, 'YYYY-MM') = :mois
             ORDER BY t.created_at DESC"
        );
        $stmt->execute(['e' => $etablissementId, 'mois' => $mois]);

        return $stmt->fetchAll();
    }

    /** Libelle « Juillet 2026 » pour un mois YYYY-MM. */
    public static function libelleMois(string $mois): string
    {
        $moisFr = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        $t = strtotime($mois . '-01');

        return $t === false ? $mois : ($moisFr[(int) date('n', $t)] . ' ' . date('Y', $t));
    }
}
