<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PassageUrgence;

/**
 * Situation temps reel des urgences pour le SAMU (Phase 4, 18/07/2026). Vue AGREGEE limitee au
 * CHU Novacare (aucune donnee nominative de patient) : nombre de lits d'urgence total/occupes/libres,
 * etat de saturation (peut-il encore accueillir des patients ?), et nombre de patients actuellement
 * pris en charge aux urgences (dont critiques). Sert au SAMU a suivre la capacite d'accueil de Fann.
 */
final class SamuService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function situationUrgences(): array
    {
        // Le SAMU du CHU Novacare ne supervise que les urgences de Fann (etablissement du portail).
        $stmt = Database::getConnection()->prepare(
            "SELECT DISTINCT e.id, e.nom, e.region, e.commune, e.telephone
             FROM etablissements e
             INNER JOIN chambres c ON c.etablissement_id = e.id AND c.type_chambre = 'salle_urgence' AND c.deleted_at IS NULL
             INNER JOIN lits l ON l.chambre_id = c.id AND l.deleted_at IS NULL
             WHERE e.deleted_at IS NULL AND e.statut = 'actif' AND e.id = :fann
             ORDER BY e.nom"
        );
        $stmt->execute(['fann' => PortailRdvService::ETABLISSEMENT_PORTAIL]);
        $etablissements = $stmt->fetchAll();

        $situation = [];
        foreach ($etablissements as $etablissement) {
            $etablissementId = (int) $etablissement['id'];
            $capacite = UrgenceService::capacite($etablissementId);
            $actifs = PassageUrgence::listerActifs($etablissementId);
            $critiques = count(array_filter(
                $actifs,
                static fn (array $p): bool => in_array($p['niveau_triage'] ?? '', ['reanimation', 'tres_urgent'], true)
            ));

            $situation[] = [
                'id' => $etablissementId,
                'nom' => $etablissement['nom'],
                'region' => $etablissement['region'],
                'commune' => $etablissement['commune'],
                'telephone' => $etablissement['telephone'],
                'total' => $capacite['total'],
                'occupes' => $capacite['occupes'],
                'libres' => $capacite['libres'],
                'saturee' => $capacite['saturee'],
                'patients' => count($actifs),
                'critiques' => $critiques,
            ];
        }

        // Les etablissements en capacite d'accueil remontent en tete (plus de lits libres d'abord),
        // les satures en bas : le SAMU voit immediatement ou orienter un patient.
        usort($situation, static fn (array $a, array $b): int => $b['libres'] <=> $a['libres']);

        return $situation;
    }
}
