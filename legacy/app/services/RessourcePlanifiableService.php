<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RessourcePlanifiable;
use InvalidArgumentException;

/**
 * Gestion des agendas / ressources planifiables (3.5.2). Perimetre "de base" documente dans
 * DATABASE_SCHEMA.md table 32 : type couvre professionnel/salle/equipement, les vehicules
 * et les gardes/conges sont hors perimetre.
 */
final class RessourcePlanifiableService
{
    private const TYPES = ['professionnel', 'salle', 'equipement'];

    public static function listerPourEtablissement(int $etablissementId): array
    {
        return RessourcePlanifiable::listerPourEtablissement($etablissementId);
    }

    public static function trouver(int $id): array
    {
        $ressource = RessourcePlanifiable::find($id);

        if ($ressource === null) {
            throw new InvalidArgumentException('Ressource introuvable.');
        }

        return $ressource;
    }

    public static function professionnelsDisponibles(int $etablissementId, ?int $excluReferenceId = null): array
    {
        return RessourcePlanifiable::professionnelsDisponibles($etablissementId, $excluReferenceId);
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (!in_array($donnees['type'] ?? '', self::TYPES, true)) {
            $erreurs['type'] = 'Le type de ressource est obligatoire.';
        }

        if (($donnees['type'] ?? '') === 'professionnel' && (int) ($donnees['reference_id'] ?? 0) <= 0) {
            $erreurs['reference_id'] = 'Le professionnel est obligatoire.';
        }

        if (trim($donnees['nom'] ?? '') === '') {
            $erreurs['nom'] = 'Le nom de la ressource est obligatoire.';
        }

        if (
            trim($donnees['duree_creneau_minutes'] ?? '') !== ''
            && ((int) $donnees['duree_creneau_minutes'] < 5 || (int) $donnees['duree_creneau_minutes'] > 480)
        ) {
            $erreurs['duree_creneau_minutes'] = 'Duree de creneau invalide (5 a 480 minutes).';
        }

        return $erreurs;
    }

    public static function creer(int $etablissementId, array $donnees): int
    {
        return RessourcePlanifiable::create([
            'etablissement_id' => $etablissementId,
            'type' => $donnees['type'],
            'reference_id' => $donnees['type'] === 'professionnel' ? (int) $donnees['reference_id'] : null,
            'nom' => trim($donnees['nom']),
            'duree_creneau_minutes' => trim($donnees['duree_creneau_minutes'] ?? '') !== '' ? (int) $donnees['duree_creneau_minutes'] : null,
            'reservable_en_ligne' => $donnees['type'] === 'professionnel' && !empty($donnees['reservable_en_ligne']) ? 1 : 0,
            'statut' => 'actif',
        ]);
    }

    public static function modifier(int $id, array $donnees): void
    {
        RessourcePlanifiable::update($id, [
            'nom' => trim($donnees['nom']),
            'duree_creneau_minutes' => trim($donnees['duree_creneau_minutes'] ?? '') !== '' ? (int) $donnees['duree_creneau_minutes'] : null,
            'reservable_en_ligne' => !empty($donnees['reservable_en_ligne']) ? 1 : 0,
        ]);
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function archiver(int $id): void
    {
        $ressource = self::trouver($id);
        WorkflowEngine::verifierTransition('ressource_planifiable', $ressource['statut'], 'archive');
        RessourcePlanifiable::updateStatut($id, 'archive');
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function reactiver(int $id): void
    {
        $ressource = self::trouver($id);
        WorkflowEngine::verifierTransition('ressource_planifiable', $ressource['statut'], 'actif');
        RessourcePlanifiable::updateStatut($id, 'actif');
    }
}
