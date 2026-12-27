<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FusionPatient;
use App\Models\Patient;
use InvalidArgumentException;

/**
 * Fusion des doublons (3.4.14). Perimetre "de base" documente dans DATABASE_SCHEMA.md
 * table 28 : detection reutilisee de PatientService::detecterDoublons(), fusion limitee
 * a la reassignation des tables liees deja construites, pas de moteur de score IA.
 */
final class FusionService
{
    /**
     * Tables dont les lignes doivent etre reassignees au patient conserve (voir
     * DATABASE_SCHEMA.md table 28 pour la justification de cette liste).
     */
    private const TABLES_LIEES = [
        'allergies', 'antecedents', 'vaccinations', 'documents_medicaux',
        'contacts_urgence', 'assurances_patient', 'preferences_notifications', 'transferts_dossiers',
    ];

    /**
     * Fusions ou ce patient est implique (conserve ou fusionne) - utilise par le Timeline
     * Medical (3.4.4).
     */
    public static function listerPourPatient(int $patientId): array
    {
        return FusionPatient::listerPourPatient($patientId);
    }

    /**
     * Candidats a la fusion pour un patient donne : reutilise la detection anti-doublon de
     * 2.1, restreinte a l'etablissement du patient (la fusion ne franchit jamais les
     * etablissements dans ce perimetre "de base").
     */
    public static function detecterCandidats(array $patient): array
    {
        $candidats = PatientService::detecterDoublons([
            'nom' => $patient['nom'],
            'prenom' => $patient['prenom'],
            'date_naissance' => $patient['date_naissance'],
            'telephone' => $patient['telephone'],
            'email' => $patient['email'],
        ], (int) $patient['id']);

        return array_values(array_filter(
            $candidats,
            static fn (array $candidat): bool => (int) $candidat['etablissement_id'] === (int) $patient['etablissement_id']
                && $candidat['statut'] === 'actif'
        ));
    }

    /**
     * @throws InvalidArgumentException si les deux identifiants sont identiques
     * @throws TransitionInvalideException si le dossier fusionne n'est pas archivable
     */
    public static function fusionner(int $patientConserveId, int $patientFusionneId, string $motif, int $effectuePar): void
    {
        if ($patientConserveId === $patientFusionneId) {
            throw new InvalidArgumentException('Impossible de fusionner un dossier avec lui-meme.');
        }

        $patientFusionne = PatientService::trouver($patientFusionneId);
        WorkflowEngine::verifierTransition('patient', $patientFusionne['statut'], 'archive');

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            foreach (self::TABLES_LIEES as $table) {
                $stmt = $pdo->prepare("UPDATE {$table} SET patient_id = :conserve WHERE patient_id = :fusionne");
                $stmt->execute(['conserve' => $patientConserveId, 'fusionne' => $patientFusionneId]);
            }

            Patient::updateStatut($patientFusionneId, 'archive');

            FusionPatient::create([
                'patient_conserve_id' => $patientConserveId,
                'patient_fusionne_id' => $patientFusionneId,
                'effectue_par' => $effectuePar,
                'motif' => trim($motif),
                'tables_reassignees' => implode(', ', self::TABLES_LIEES),
            ]);

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();

            throw $exception;
        }
    }
}
