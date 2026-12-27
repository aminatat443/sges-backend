<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Database;
use App\Services\FannValidationManager;
use PDO;

/**
 * Ecran de validation & synchronisation DPU (module demo CHU Novacare) : visualise l'avancement
 * des dossiers (statut_validation) et l'etat DPU des patientes, et permet au decideur habilite
 * (specialiste / chirurgien) de CLOTURER, SIGNER et transmettre au DPU national via le
 * FannValidationManager. Additif : nouveau controleur, ne modifie aucun module existant.
 */
final class FannController extends Controller
{
    private const ROLES_ACCES = ['medecin', 'medecin_specialiste', 'chirurgien', 'administrateur_etablissement', 'super_administrateur'];

    public function validation(): void
    {
        $this->requireAuth();
        $role = (string) ($_SESSION['role'] ?? '');
        if (!in_array($role, self::ROLES_ACCES, true)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $utilisateurId = (int) $_SESSION['utilisateur_id'];
        $flash = $_SESSION['fann_flash'] ?? null;
        unset($_SESSION['fann_flash']);

        // A4 : le medecin (generaliste) ne voit que les dossiers DPU de SES patients (ses
        // consultations). Le chirurgien ne voit que son propre planning operatoire. Le
        // specialiste et l'administration gardent la vue etablissement (ils valident au-dela).
        $scopeConsultations = $role === 'medecin' ? $utilisateurId : null;
        $scopePlanning = $role === 'chirurgien' ? $utilisateurId : null;

        $this->view('fann/validation', [
            'titre' => 'Validation & synchro DPU',
            'consultations' => $this->listerRessources('consultations', $etablissementId, $scopeConsultations),
            'planning' => $this->listerRessources('planning_operatoire', $etablissementId, $scopePlanning),
            'peutSignerConsultation' => in_array($role, ['medecin_specialiste', 'chirurgien'], true),
            'peutSignerPlanning' => $role === 'chirurgien',
            // Le medecin peut consulter et modifier le brouillon (interne / soins infirmier) avant validation.
            'peutEditerConsultation' => in_array($role, ['medecin', 'medecin_specialiste'], true),
            'flash' => $flash,
        ]);
    }

    public function signer(): void
    {
        $this->requireAuth();

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $type = (string) ($_POST['type'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);

        // Anti-IDOR : la ressource doit appartenir a l'etablissement de l'utilisateur.
        if (!in_array($type, FannValidationManager::TYPES, true) || !$this->ressourceDansEtablissement($type, $id, (int) $_SESSION['etablissement_id'])) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        $resultat = (new FannValidationManager())->cloturerEtSignerDossier(
            $type,
            $id,
            (int) $_SESSION['utilisateur_id'],
            (string) ($_SESSION['role'] ?? '')
        );

        $_SESSION['fann_flash'] = [
            'ok' => $resultat['ok'],
            'message' => $resultat['message'] . ($resultat['reference'] !== null ? ' (Ref. ' . $resultat['reference'] . ')' : ''),
        ];
        $this->redirect('/fann/validation');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listerRessources(string $table, int $etablissementId, ?int $praticienId = null): array
    {
        $colPraticien = $table === 'consultations' ? 'professionnel_id' : 'chirurgien_id';
        $colDate = $table === 'consultations' ? 'date_consultation' : 'date_prevue';
        $colLibelle = $table === 'consultations' ? 'diagnostic_principal' : 'intervention';

        $filtrePraticien = $praticienId !== null ? " AND r.{$colPraticien} = :praticien" : '';
        $params = ['e' => $etablissementId];
        if ($praticienId !== null) {
            $params['praticien'] = $praticienId;
        }

        $stmt = Database::getConnection()->prepare(
            "SELECT r.id, r.statut_validation, r.{$colDate} AS date_ref, r.{$colLibelle} AS libelle,
                    p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient, p.dpu_status, p.id_national_sante,
                    u.nom AS praticien_nom, u.prenom AS praticien_prenom
             FROM {$table} r
             INNER JOIN patients p ON p.id = r.patient_id
             LEFT JOIN utilisateurs u ON u.id = r.{$colPraticien}
             WHERE r.etablissement_id = :e AND r.deleted_at IS NULL{$filtrePraticien}
             ORDER BY r.{$colDate} DESC
             LIMIT 40"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function ressourceDansEtablissement(string $type, int $id, int $etablissementId): bool
    {
        $table = $type === 'consultation' ? 'consultations' : 'planning_operatoire';
        $stmt = Database::getConnection()->prepare("SELECT 1 FROM {$table} WHERE id = :id AND etablissement_id = :e");
        $stmt->execute(['id' => $id, 'e' => $etablissementId]);

        return $stmt->fetchColumn() !== false;
    }
}
