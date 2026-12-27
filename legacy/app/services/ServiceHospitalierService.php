<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Chambre;
use App\Models\Lit;
use App\Models\ServiceHospitalier;
use InvalidArgumentException;

/**
 * Services de l'etablissement (chapitre 3.9-B, 13/07/2026) : CRUD administratif et
 * creation de chambres avec generation automatique des lits.
 */
final class ServiceHospitalierService
{
    public const TYPES_CHAMBRE = [
        'chambre' => 'Chambre',
        'salle_commune' => 'Salle commune',
        'salle_urgence' => "Salle d'urgence",
    ];

    private const MAX_LITS_PAR_CHAMBRE = 30;

    public static function trouver(int $id): array
    {
        $service = ServiceHospitalier::find($id);

        if ($service === null) {
            throw new InvalidArgumentException('Service introuvable.');
        }

        return $service;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (trim($donnees['nom'] ?? '') === '') {
            $erreurs['nom'] = 'Le nom du service est obligatoire.';
        }

        return $erreurs;
    }

    public static function creer(int $etablissementId, array $donnees): int
    {
        return ServiceHospitalier::create([
            'etablissement_id' => $etablissementId,
            'nom' => trim($donnees['nom']),
            'description' => trim($donnees['description'] ?? '') !== '' ? trim($donnees['description']) : null,
        ]);
    }

    public static function modifier(int $id, array $donnees): void
    {
        ServiceHospitalier::update($id, [
            'nom' => trim($donnees['nom']),
            'description' => trim($donnees['description'] ?? '') !== '' ? trim($donnees['description']) : null,
        ]);
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function changerStatut(int $id, string $statutCible): void
    {
        $service = self::trouver($id);
        WorkflowEngine::verifierTransition('service', $service['statut'], $statutCible);
        ServiceHospitalier::updateStatut($id, $statutCible);
    }

    /**
     * @return array<string, string>
     */
    public static function validerChambre(array $donnees): array
    {
        $erreurs = [];

        if (trim($donnees['nom'] ?? '') === '') {
            $erreurs['nom'] = 'Le nom de la chambre est obligatoire.';
        }

        if (!array_key_exists($donnees['type_chambre'] ?? '', self::TYPES_CHAMBRE)) {
            $erreurs['type_chambre'] = 'Le type est obligatoire.';
        }

        $nbLits = (int) ($donnees['nb_lits'] ?? 0);

        if ($nbLits < 1 || $nbLits > self::MAX_LITS_PAR_CHAMBRE) {
            $erreurs['nb_lits'] = 'Le nombre de lits doit etre compris entre 1 et ' . self::MAX_LITS_PAR_CHAMBRE . '.';
        }

        return $erreurs;
    }

    /**
     * Cree la chambre et genere automatiquement ses lits "Lit 1..N" (chapitre 3.9-B, ecran 4).
     */
    public static function creerChambre(int $etablissementId, int $serviceId, array $donnees): int
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $chambreId = Chambre::create([
                'etablissement_id' => $etablissementId,
                'service_id' => $serviceId,
                'nom' => trim($donnees['nom']),
                'type_chambre' => $donnees['type_chambre'],
                'etage' => trim($donnees['etage'] ?? '') !== '' ? trim($donnees['etage']) : null,
            ]);

            $nbLits = (int) $donnees['nb_lits'];

            for ($i = 1; $i <= $nbLits; $i++) {
                Lit::create(['chambre_id' => $chambreId, 'numero' => 'Lit ' . $i]);
            }

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        return $chambreId;
    }
}
