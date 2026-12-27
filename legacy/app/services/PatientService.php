<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Patient;
use InvalidArgumentException;

final class PatientService
{
    private const PAR_PAGE = 20;

    public static function lister(
        int $page,
        array $filtres,
        ?string $search,
        string $sort,
        string $direction,
        ?int $etablissementId
    ): array {
        $page = max(1, $page);

        $resultat = Patient::paginate($page, self::PAR_PAGE, $filtres, $search, $sort, $direction, $etablissementId);

        return [
            'patients' => $resultat['data'],
            'total' => $resultat['total'],
            'page' => $page,
            'parPage' => self::PAR_PAGE,
            'totalPages' => (int) max(1, ceil($resultat['total'] / self::PAR_PAGE)),
        ];
    }

    /**
     * Dashboard : nombre de patients actifs de l'etablissement.
     */
    public static function compterActifs(int $etablissementId): int
    {
        return Patient::compterActifs($etablissementId);
    }

    public static function trouver(int $id): array
    {
        $patient = Patient::find($id);

        if ($patient === null) {
            throw new InvalidArgumentException('Patient introuvable.');
        }

        return $patient;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (trim($donnees['nom'] ?? '') === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }

        if (trim($donnees['prenom'] ?? '') === '') {
            $erreurs['prenom'] = 'Le prenom est obligatoire.';
        }

        if (trim($donnees['date_naissance'] ?? '') === '') {
            $erreurs['date_naissance'] = 'La date de naissance est obligatoire.';
        } elseif (strtotime($donnees['date_naissance']) === false || $donnees['date_naissance'] > date('Y-m-d')) {
            $erreurs['date_naissance'] = 'Date de naissance invalide.';
        }

        if (!in_array($donnees['sexe'] ?? '', ['M', 'F'], true)) {
            $erreurs['sexe'] = 'Le sexe est obligatoire.';
        }

        if (!empty($donnees['email']) && filter_var($donnees['email'], FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['email'] = 'Adresse email invalide.';
        }

        return $erreurs;
    }

    /**
     * @return array<string, string>
     */
    public static function validerCoordonnees(array $donnees): array
    {
        $erreurs = [];

        if (!empty($donnees['email']) && filter_var($donnees['email'], FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['email'] = 'Adresse email invalide.';
        }

        return $erreurs;
    }

    /**
     * Recherche anti-doublon obligatoire avant creation (3.4.3). Retourne les patients
     * potentiellement similaires ; une liste vide signifie qu'on peut creer sans confirmation.
     */
    public static function detecterDoublons(array $donnees, ?int $idExclu = null): array
    {
        return Patient::trouverDoublons(
            trim($donnees['nom']),
            trim($donnees['prenom']),
            $donnees['date_naissance'],
            trim($donnees['telephone'] ?? '') !== '' ? trim($donnees['telephone']) : null,
            trim($donnees['email'] ?? '') !== '' ? trim($donnees['email']) : null,
            $idExclu
        );
    }

    public static function creer(int $etablissementId, array $donnees): int
    {
        return Patient::create([
            'etablissement_id' => $etablissementId,
            'nom' => trim($donnees['nom']),
            'prenom' => trim($donnees['prenom']),
            'date_naissance' => $donnees['date_naissance'],
            'sexe' => $donnees['sexe'],
            'adresse' => trim($donnees['adresse'] ?? '') !== '' ? trim($donnees['adresse']) : null,
            'telephone' => trim($donnees['telephone'] ?? '') !== '' ? trim($donnees['telephone']) : null,
            'email' => trim($donnees['email'] ?? '') !== '' ? trim($donnees['email']) : null,
            'groupe_sanguin' => trim($donnees['groupe_sanguin'] ?? '') !== '' ? $donnees['groupe_sanguin'] : 'inconnu',
            'statut' => 'actif',
        ]);
    }

    public static function definirConfidentialite(int $id, bool $confidentiel, ?int $medecinReferentId): void
    {
        Patient::definirConfidentialite($id, $confidentiel, $medecinReferentId);
    }

    public static function modifier(int $id, array $donnees): void
    {
        Patient::update($id, [
            'nom' => trim($donnees['nom']),
            'prenom' => trim($donnees['prenom']),
            'date_naissance' => $donnees['date_naissance'],
            'sexe' => $donnees['sexe'],
            'adresse' => trim($donnees['adresse'] ?? '') !== '' ? trim($donnees['adresse']) : null,
            'telephone' => trim($donnees['telephone'] ?? '') !== '' ? trim($donnees['telephone']) : null,
            'email' => trim($donnees['email'] ?? '') !== '' ? trim($donnees['email']) : null,
            'groupe_sanguin' => trim($donnees['groupe_sanguin'] ?? '') !== '' ? $donnees['groupe_sanguin'] : 'inconnu',
        ]);
    }

    /**
     * @throws TransitionInvalideException si le patient n'est pas dans un statut
     *   permettant l'archivage (Workflow Engine, tache 1.5)
     */
    public static function archiver(int $id): void
    {
        $patient = self::trouver($id);
        WorkflowEngine::verifierTransition('patient', $patient['statut'], 'archive');
        Patient::updateStatut($id, 'archive');
    }

    /**
     * Restauration (3.4.16) : un dossier archive retrouve directement l'etat actif.
     *
     * @throws TransitionInvalideException
     */
    public static function restaurer(int $id): void
    {
        $patient = self::trouver($id);
        WorkflowEngine::verifierTransition('patient', $patient['statut'], 'actif');
        Patient::updateStatut($id, 'actif');
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function declarerDeces(int $id, string $dateDeces): void
    {
        $patient = self::trouver($id);
        WorkflowEngine::verifierTransition('patient', $patient['statut'], 'decede');
        Patient::declarerDeces($id, $dateDeces);
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function anonymiser(int $id): void
    {
        $patient = self::trouver($id);
        WorkflowEngine::verifierTransition('patient', $patient['statut'], 'anonymise');
        Patient::anonymiser($id);
    }
}
