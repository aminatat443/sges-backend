<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Etablissement;
use InvalidArgumentException;

final class EtablissementService
{
    private const PAR_PAGE = 20;

    public static function lister(int $page, array $filters, ?string $search, string $sort, string $direction): array
    {
        $page = max(1, $page);

        $resultat = Etablissement::paginate($page, self::PAR_PAGE, $filters, $search, $sort, $direction);

        return [
            'etablissements' => $resultat['data'],
            'total' => $resultat['total'],
            'page' => $page,
            'parPage' => self::PAR_PAGE,
            'totalPages' => (int) max(1, ceil($resultat['total'] / self::PAR_PAGE)),
        ];
    }

    public static function trouver(int $id): array
    {
        $etablissement = Etablissement::find($id);

        if ($etablissement === null) {
            throw new InvalidArgumentException('Etablissement introuvable.');
        }

        return $etablissement;
    }

    /**
     * @return array<string, string> Erreurs de validation indexees par champ (vide si aucune)
     */
    public static function valider(array $donnees, ?int $idExclu = null): array
    {
        $erreurs = [];

        if (trim($donnees['nom'] ?? '') === '') {
            $erreurs['nom'] = 'Le nom officiel est obligatoire.';
        }

        $code = trim($donnees['code_etablissement'] ?? '');
        if ($code === '') {
            $erreurs['code_etablissement'] = 'Le code etablissement est obligatoire.';
        } elseif (Etablissement::findByCode($code, $idExclu) !== null) {
            $erreurs['code_etablissement'] = 'Ce code etablissement est deja utilise.';
        }

        if (empty($donnees['type_etablissement_id'])) {
            $erreurs['type_etablissement_id'] = "Le type d'etablissement est obligatoire.";
        }

        foreach (['region', 'departement', 'commune', 'adresse', 'telephone'] as $champ) {
            if (trim($donnees[$champ] ?? '') === '') {
                $erreurs[$champ] = 'Ce champ est obligatoire.';
            }
        }

        if (!empty($donnees['email']) && filter_var($donnees['email'], FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['email'] = 'Adresse email invalide.';
        }

        return $erreurs;
    }

    public static function creer(array $donnees): int
    {
        return Etablissement::create(self::normaliser($donnees) + ['statut' => 'actif']);
    }

    public static function modifier(int $id, array $donnees): void
    {
        Etablissement::update($id, self::normaliser($donnees));
    }

    /**
     * @throws TransitionInvalideException si l'etablissement n'est pas dans un statut
     *   permettant la desactivation (Workflow Engine, tache 1.5)
     */
    public static function desactiver(int $id): void
    {
        $etablissement = self::trouver($id);
        WorkflowEngine::verifierTransition('etablissement', $etablissement['statut'], 'suspendu');
        Etablissement::updateStatut($id, 'suspendu');
    }

    /**
     * @throws TransitionInvalideException si l'etablissement n'est pas dans un statut
     *   permettant la reactivation (Workflow Engine, tache 1.5)
     */
    public static function reactiver(int $id): void
    {
        $etablissement = self::trouver($id);
        WorkflowEngine::verifierTransition('etablissement', $etablissement['statut'], 'actif');
        Etablissement::updateStatut($id, 'actif');
    }

    public static function typesDisponibles(): array
    {
        return Etablissement::types();
    }

    public static function regionsDisponibles(): array
    {
        return Etablissement::distinctValues('region');
    }

    private static function normaliser(array $donnees): array
    {
        return [
            'code_etablissement' => trim($donnees['code_etablissement']),
            'nom' => trim($donnees['nom']),
            'type_etablissement_id' => (int) $donnees['type_etablissement_id'],
            'region' => trim($donnees['region']),
            'departement' => trim($donnees['departement']),
            'commune' => trim($donnees['commune']),
            'adresse' => trim($donnees['adresse']),
            'telephone' => trim($donnees['telephone']),
            'email' => trim($donnees['email'] ?? '') !== '' ? trim($donnees['email']) : null,
            'responsable' => trim($donnees['responsable'] ?? '') !== '' ? trim($donnees['responsable']) : null,
        ];
    }
}
