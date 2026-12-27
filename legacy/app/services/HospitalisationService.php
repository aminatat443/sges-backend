<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Hospitalisation;
use App\Models\Chambre;
use App\Models\Lit;
use InvalidArgumentException;

/**
 * Hospitalisations (chapitre 3.9-B, 13/07/2026, perimetre de base). L'admission et la
 * sortie pilotent l'etat du lit de maniere transactionnelle : le statut occupe d'un lit
 * n'est jamais ecrit ailleurs que dans ce service.
 */
final class HospitalisationService
{
    /**
     * Etats manuels desormais portes par la CHAMBRE (le lit n'est plus que disponible/occupe et son
     * occupation est pilotee par les admissions).
     */
    public const STATUTS_CHAMBRE_MANUELS = ['active', 'nettoyage', 'hors_service'];

    /**
     * @var array<string, string>
     */
    public const LIBELLES_STATUT_LIT = [
        'disponible' => 'Disponible',
        'occupe' => 'Occupe',
    ];

    /** @var array<string, string> */
    public const LIBELLES_STATUT_CHAMBRE = [
        'active' => 'Active',
        'nettoyage' => 'En nettoyage',
        'hors_service' => 'Hors service',
    ];

    public static function trouver(int $id): array
    {
        $hospitalisation = Hospitalisation::find($id);

        if ($hospitalisation === null) {
            throw new InvalidArgumentException('Hospitalisation introuvable.');
        }

        return $hospitalisation;
    }

    /**
     * @return array<string, string>
     */
    public static function validerAdmission(array $donnees, int $patientId, int $etablissementId): array
    {
        $erreurs = [];

        if (Hospitalisation::trouverEnCoursPourPatient($patientId) !== null) {
            $erreurs['patient'] = 'Ce patient a deja une hospitalisation en cours.';
        }

        if (trim($donnees['motif'] ?? '') === '') {
            $erreurs['motif'] = "Le motif d'admission est obligatoire.";
        }

        $lit = Lit::find((int) ($donnees['lit_id'] ?? 0));

        if ($lit === null || (int) $lit['etablissement_id'] !== $etablissementId) {
            $erreurs['lit_id'] = 'Choisir un lit de votre etablissement.';
        } elseif ($lit['statut'] !== 'disponible') {
            $erreurs['lit_id'] = 'Ce lit est deja occupe.';
        } elseif (($lit['chambre_statut'] ?? 'active') !== 'active') {
            $erreurs['lit_id'] = 'La chambre de ce lit est ' . (self::LIBELLES_STATUT_CHAMBRE[$lit['chambre_statut']] ?? $lit['chambre_statut']) . '.';
        }

        $sortiePrevue = trim($donnees['date_sortie_prevue'] ?? '');

        if ($sortiePrevue !== '' && $sortiePrevue < date('Y-m-d')) {
            $erreurs['date_sortie_prevue'] = 'La date de sortie prevue ne peut pas etre dans le passe.';
        }

        return $erreurs;
    }

    /**
     * Admission transactionnelle : cree l'hospitalisation puis passe le lit a occupe.
     */
    public static function admettre(int $patientId, int $etablissementId, int $medecinId, array $donnees): int
    {
        $pdo = Database::getConnection();
        $lit = Lit::find((int) $donnees['lit_id']);

        $pdo->beginTransaction();

        try {
            $id = Hospitalisation::create([
                'patient_id' => $patientId,
                'etablissement_id' => $etablissementId,
                'service_id' => (int) $lit['service_id'],
                'lit_id' => (int) $lit['id'],
                'medecin_id' => $medecinId,
                'motif' => trim($donnees['motif']),
                'date_admission' => date('Y-m-d H:i:s'),
                'date_sortie_prevue' => trim($donnees['date_sortie_prevue'] ?? '') !== '' ? $donnees['date_sortie_prevue'] : null,
            ]);

            WorkflowEngine::verifierTransition('lit', $lit['statut'], 'occupe');
            Lit::updateStatut((int) $lit['id'], 'occupe');

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        return $id;
    }

    /**
     * Sortie : l'hospitalisation passe a terminee (Workflow Engine), le lit part en nettoyage.
     *
     * @throws TransitionInvalideException
     */
    public static function sortir(int $id): void
    {
        $hospitalisation = self::trouver($id);
        WorkflowEngine::verifierTransition('hospitalisation', $hospitalisation['statut'], 'terminee');

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            Hospitalisation::terminer($id);

            $lit = Lit::find((int) $hospitalisation['lit_id']);

            if ($lit !== null && $lit['statut'] === 'occupe') {
                // Le lit redevient disponible ; si la chambre doit etre nettoyee, c'est une action
                // manuelle au niveau de la CHAMBRE (le nettoyage n'est plus un etat du lit).
                Lit::updateStatut((int) $lit['id'], 'disponible');
            }

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * Transfert de lit au sein de l'etablissement : l'ancien lit redevient disponible,
     * le nouveau devient occupe, le service suit le nouveau lit.
     *
     * @return array<string, string> erreurs (vide si le transfert a eu lieu)
     */
    public static function changerLit(int $id, int $nouveauLitId, int $etablissementId): array
    {
        $hospitalisation = self::trouver($id);

        if ($hospitalisation['statut'] !== 'en_cours') {
            return ['lit_id' => 'Cette hospitalisation est terminee.'];
        }

        $nouveauLit = Lit::find($nouveauLitId);

        if ($nouveauLit === null || (int) $nouveauLit['etablissement_id'] !== $etablissementId) {
            return ['lit_id' => 'Choisir un lit de votre etablissement.'];
        }

        if ((int) $nouveauLit['id'] === (int) $hospitalisation['lit_id']) {
            return ['lit_id' => 'Le patient occupe deja ce lit.'];
        }

        if ($nouveauLit['statut'] !== 'disponible' || ($nouveauLit['chambre_statut'] ?? 'active') !== 'active') {
            return ['lit_id' => 'Ce lit n\'est pas disponible (lit occupe ou chambre indisponible).'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $ancienLit = Lit::find((int) $hospitalisation['lit_id']);

            if ($ancienLit !== null && $ancienLit['statut'] === 'occupe') {
                Lit::updateStatut((int) $ancienLit['id'], 'disponible');
            }

            Lit::updateStatut((int) $nouveauLit['id'], 'occupe');
            Hospitalisation::changerLit($id, (int) $nouveauLit['id']);

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        return [];
    }

    /**
     * Changement d'etat manuel d'un lit (liberer apres nettoyage, reserver, hors service...).
     * occupe n'est jamais atteignable ici : il est pilote par les admissions.
     *
     * @throws TransitionInvalideException
     */
    public static function changerStatutChambre(int $chambreId, string $statutCible, int $etablissementId): void
    {
        if (!in_array($statutCible, self::STATUTS_CHAMBRE_MANUELS, true)) {
            throw new TransitionInvalideException("L'etat {$statutCible} n'est pas un etat de chambre valide.");
        }

        $chambre = Chambre::find($chambreId);
        if ($chambre === null || (int) $chambre['etablissement_id'] !== $etablissementId) {
            throw new InvalidArgumentException('Chambre introuvable.');
        }

        // Une chambre ne peut passer hors service / nettoyage que si aucun de ses lits n'est occupe.
        if ($statutCible !== 'active') {
            $stmt = Database::getConnection()->prepare(
                "SELECT COUNT(*) FROM lits WHERE chambre_id = :c AND statut = 'occupe' AND deleted_at IS NULL"
            );
            $stmt->execute(['c' => $chambreId]);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new TransitionInvalideException('Cette chambre a des lits occupes : liberez-les avant de la mettre ' . (self::LIBELLES_STATUT_CHAMBRE[$statutCible] ?? $statutCible) . '.');
            }
        }

        WorkflowEngine::verifierTransition('chambre', (string) $chambre['statut'], $statutCible);
        Chambre::changerStatut($chambreId, $statutCible, $etablissementId);
    }
}
