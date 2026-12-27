<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MatriceRbac;
use App\Services\AllergieService;
use App\Services\AntecedentService;
use App\Services\AssuranceService;
use App\Services\AuditService;
use App\Services\CardService;
use App\Services\ConsultationService;
use App\Services\ContactUrgenceService;
use App\Services\DocumentMedicalService;
use App\Services\FusionService;
use App\Services\JournalAccesDossierService;
use App\Services\PatientService;
use App\Services\TransfertService;
use App\Services\VaccinationService;
use InvalidArgumentException;

/**
 * Patient 360° et Timeline Medical Unifie (3.4.4, 3.4.5). Derniere tache de la Phase 2,
 * vue agregee : aucune nouvelle donnee, aucun nouveau service metier - uniquement une
 * orchestration de lecture a travers les modules deja construits (voir DATABASE_SCHEMA.md,
 * note sous le chapitre 3.4). Suit la convention deja etablie dans ce projet : un controleur
 * orchestre plusieurs services, un service n'appelle jamais un autre service directement
 * (voir par ex. FusionController::resumerDonneesLiees()).
 */
final class Vue360Controller extends Controller
{
    private const COULEURS = [
        'patient' => 'primary',
        'allergie' => 'danger',
        'antecedent' => 'warning',
        'vaccination' => 'success',
        'document' => 'secondary',
        'contact_urgence' => 'info',
        'assurance' => 'info',
        'carte' => 'dark',
        'transfert' => 'primary',
        'fusion' => 'dark',
        'acces' => 'secondary',
        'consultation' => 'primary',
        'traitement' => 'success',
    ];

    /** La Vue 360 / Timeline (synthese medicale) est interdite au secretaire et a l'agent d'accueil. */
    private function refuserSecretaire(): bool
    {
        if (in_array($_SESSION['role'] ?? '', ['secretaire', 'agent_accueil'], true)) {
            http_response_code(404);
            $this->view('errors/404');

            return true;
        }

        return false;
    }

    public function show(int $id): void
    {
        if ($this->refuserSecretaire()) {
            return;
        }

        $patient = $this->trouverPatientAutorise($id);

        if ($patient === null) {
            return;
        }

        AuditService::enregistrer('patients', 'consultation_360', "Consultation du Patient 360 #{$id}");

        $autorisations = $this->autorisationsCategories();
        $allergiesActives = $autorisations['allergie'] ? $this->allergiesActives($id) : [];

        $this->view('vue360/afficher', [
            'titre' => 'Vue 360 - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'alertesCritiques' => $this->alertesCritiques($id, $autorisations),
            'pathologiesChroniques' => $autorisations['antecedent'] ? $this->pathologiesChroniques($id) : [],
            'allergiesActives' => $allergiesActives,
            'assurancePrincipale' => $autorisations['assurance'] ? $this->assurancePrincipale($id) : null,
            'documentsRecents' => $autorisations['document'] ? array_slice(DocumentMedicalService::listerPourPatient($id), 0, 5) : [],
            'timelineApercu' => array_slice($this->construireTimeline($id, $autorisations), 0, 8),
        ]);
    }

    public function timeline(int $id): void
    {
        if ($this->refuserSecretaire()) {
            return;
        }

        $patient = $this->trouverPatientAutorise($id);

        if ($patient === null) {
            return;
        }

        AuditService::enregistrer('patients', 'consultation_timeline', "Consultation du Timeline Medical #{$id}");

        $autorisations = $this->autorisationsCategories();
        $evenements = $this->construireTimeline($id, $autorisations);

        $categorieFiltre = $_GET['categorie'] ?? '';
        if ($categorieFiltre !== '') {
            $evenements = array_values(array_filter(
                $evenements,
                static fn (array $e): bool => $e['categorie'] === $categorieFiltre
            ));
        }

        $recherche = trim($_GET['q'] ?? '');
        if ($recherche !== '') {
            $evenements = array_values(array_filter(
                $evenements,
                static fn (array $e): bool => stripos($e['titre'], $recherche) !== false
            ));
        }

        $this->view('vue360/timeline', [
            'titre' => 'Timeline Medical - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'evenements' => $evenements,
            'categoriesDisponibles' => array_keys(array_filter($autorisations)),
            'categorieFiltre' => $categorieFiltre,
            'recherche' => $recherche,
        ]);
    }

    /**
     * @return list<array{categorie: string, couleur: string, titre: string, date: string, lien: ?string}>
     */
    private function construireTimeline(int $patientId, array $autorisations): array
    {
        $evenements = [];

        if ($autorisations['patient']) {
            $patient = PatientService::trouver($patientId);
            $evenements[] = $this->evenement('patient', 'Dossier patient cree', $patient['created_at'], null);
        }

        if ($autorisations['allergie']) {
            foreach (AllergieService::listerPourPatient($patientId) as $allergie) {
                $evenements[] = $this->evenement(
                    'allergie',
                    'Allergie enregistree : ' . $allergie['nom_allergene'],
                    $allergie['created_at'],
                    "/patients/{$patientId}/allergies"
                );
            }
        }

        if ($autorisations['antecedent']) {
            foreach (AntecedentService::listerPourPatient($patientId) as $antecedent) {
                $evenements[] = $this->evenement(
                    'antecedent',
                    'Antecedent enregistre : ' . $antecedent['libelle'],
                    $antecedent['created_at'],
                    "/patients/{$patientId}/antecedents"
                );
            }
        }

        if ($autorisations['vaccination']) {
            foreach (VaccinationService::listerPourPatient($patientId) as $vaccination) {
                $evenements[] = $this->evenement(
                    'vaccination',
                    'Vaccination : ' . $vaccination['vaccin'] . ' (' . str_replace('_', ' ', $vaccination['statut']) . ')',
                    $vaccination['date_administration'],
                    "/patients/{$patientId}/vaccinations"
                );
            }
        }

        if ($autorisations['document']) {
            foreach (DocumentMedicalService::listerPourPatient($patientId) as $document) {
                $evenements[] = $this->evenement(
                    'document',
                    'Document ajoute : ' . $document['titre'],
                    $document['date_document'],
                    "/patients/{$patientId}/documents"
                );
            }
        }

        if ($autorisations['contact_urgence']) {
            foreach (ContactUrgenceService::listerPourPatient($patientId) as $contact) {
                $evenements[] = $this->evenement(
                    'contact_urgence',
                    "Contact d'urgence ajoute : " . $contact['prenom'] . ' ' . $contact['nom'],
                    $contact['created_at'],
                    "/patients/{$patientId}/contacts-urgence"
                );
            }
        }

        if ($autorisations['assurance']) {
            foreach (AssuranceService::listerPourPatient($patientId) as $assurance) {
                $evenements[] = $this->evenement(
                    'assurance',
                    'Assurance ajoutee : ' . $assurance['compagnie'],
                    $assurance['created_at'],
                    "/patients/{$patientId}/assurances"
                );
            }
        }

        if ($autorisations['carte']) {
            foreach (CardService::listerHistorique($patientId) as $carte) {
                $evenements[] = $this->evenement(
                    'carte',
                    'Carte patient emise (version ' . $carte['version'] . ')',
                    $carte['created_at'],
                    "/patients/{$patientId}/carte"
                );
            }
        }

        if ($autorisations['transfert']) {
            foreach (TransfertService::listerPourPatient($patientId) as $transfert) {
                $evenements[] = $this->evenement(
                    'transfert',
                    'Transfert demande vers ' . $transfert['etablissement_destinataire_nom'],
                    $transfert['created_at'],
                    "/patients/{$patientId}/transferts"
                );

                if ($transfert['date_reponse'] !== null) {
                    $evenements[] = $this->evenement(
                        'transfert',
                        'Transfert ' . ($transfert['statut'] === 'accepte' ? 'accepte' : 'refuse'),
                        $transfert['date_reponse'],
                        "/patients/{$patientId}/transferts"
                    );
                }
            }
        }

        if ($autorisations['fusion']) {
            foreach (FusionService::listerPourPatient($patientId) as $fusion) {
                $libelle = (int) $fusion['patient_conserve_id'] === $patientId
                    ? 'Fusion : dossier #' . $fusion['patient_fusionne_id'] . ' fusionne dans celui-ci'
                    : 'Ce dossier a ete fusionne dans le dossier #' . $fusion['patient_conserve_id'];
                $evenements[] = $this->evenement('fusion', $libelle, $fusion['created_at'], null);
            }
        }

        // RCS-006 (tache 3.8) : les consultations alimentent le Timeline Medical.
        if ($autorisations['consultation']) {
            foreach (ConsultationService::listerPourPatient($patientId) as $consultation) {
                $titre = 'Consultation'
                    . ($consultation['statut'] === 'cloturee' && $consultation['diagnostic_principal'] !== null
                        ? ' : ' . $consultation['diagnostic_principal']
                        : ' (en cours) : ' . $consultation['motif']);
                $evenements[] = $this->evenement(
                    'consultation',
                    $titre,
                    $consultation['heure_debut'],
                    '/consultations/' . $consultation['id']
                );
            }
        }

        // Les traitements alimentent le Timeline Medical (3.9-D ; le module Prescriptions
        // a ete supprime le 14/07/2026 sur decision utilisateur).
        if ($autorisations['traitement']) {
            foreach (\App\Models\Traitement::listerPourPatient($patientId) as $traitement) {
                $evenements[] = $this->evenement(
                    'traitement',
                    'Traitement « ' . $traitement['libelle'] . ' » (' . str_replace('_', ' ', $traitement['statut']) . ')',
                    $traitement['created_at'],
                    '/traitements/' . $traitement['id']
                );
            }
        }

        if ($autorisations['acces']) {
            foreach (JournalAccesDossierService::listerPourPatient($patientId) as $acces) {
                if ($acces['action'] === 'consultation') {
                    continue;
                }

                $libelle = $acces['action'] === 'modification' ? 'Dossier modifie' : 'Document telecharge';
                $evenements[] = $this->evenement('acces', $libelle, $acces['created_at'], null);
            }
        }

        usort($evenements, static fn (array $a, array $b): int => strcmp($b['date'], $a['date']));

        return $evenements;
    }

    private function evenement(string $categorie, string $titre, string $date, ?string $lien): array
    {
        return [
            'categorie' => $categorie,
            'couleur' => self::COULEURS[$categorie] ?? 'secondary',
            'titre' => $titre,
            'date' => $date,
            'lien' => $lien,
        ];
    }

    /**
     * Zone 2 (3.4.5) : allergies actives de gravite elevee/critique (deja construit en 2.2)
     * + antecedents au statut "critique".
     */
    private function alertesCritiques(int $patientId, array $autorisations): array
    {
        $alertes = [];

        if ($autorisations['allergie']) {
            foreach ($this->allergiesActives($patientId) as $allergie) {
                if (in_array($allergie['niveau_gravite'], ['elevee', 'critique'], true)) {
                    $alertes[] = 'Allergie : ' . $allergie['nom_allergene'];
                }
            }
        }

        if ($autorisations['antecedent']) {
            foreach (AntecedentService::listerPourPatient($patientId) as $antecedent) {
                if ($antecedent['statut'] === 'critique') {
                    $alertes[] = 'Antecedent : ' . $antecedent['libelle'];
                }
            }
        }

        return $alertes;
    }

    private function allergiesActives(int $patientId): array
    {
        return array_values(array_filter(
            AllergieService::listerPourPatient($patientId),
            static fn (array $a): bool => $a['statut'] === 'actif'
        ));
    }

    private function pathologiesChroniques(int $patientId): array
    {
        return array_values(array_filter(
            AntecedentService::listerPourPatient($patientId),
            static fn (array $a): bool => $a['categorie'] === 'maladie_chronique'
                && in_array($a['statut'], ['actif', 'sous_surveillance'], true)
        ));
    }

    private function assurancePrincipale(int $patientId): ?array
    {
        foreach (AssuranceService::listerPourPatient($patientId) as $assurance) {
            if ((bool) $assurance['principale']) {
                return $assurance;
            }
        }

        return null;
    }

    /**
     * Reutilise les permissions RBAC deja etablies module par module (approxime les
     * "Timeline clinique/financiere/administrative" de 3.4.4 : chaque utilisateur ne voit
     * que les categories qu'il a deja le droit de consulter individuellement).
     */
    private function autorisationsCategories(): array
    {
        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        return [
            'patient' => true,
            'allergie' => MatriceRbac::estAutorise($roleId, 'allergies', 'view'),
            'antecedent' => MatriceRbac::estAutorise($roleId, 'antecedents', 'view'),
            'vaccination' => MatriceRbac::estAutorise($roleId, 'vaccinations', 'view'),
            'document' => MatriceRbac::estAutorise($roleId, 'documents', 'view'),
            'contact_urgence' => MatriceRbac::estAutorise($roleId, 'contacts_urgence', 'view'),
            'assurance' => MatriceRbac::estAutorise($roleId, 'assurances', 'view'),
            'carte' => MatriceRbac::estAutorise($roleId, 'cartes_patients', 'view'),
            'transfert' => MatriceRbac::estAutorise($roleId, 'transferts', 'view'),
            'fusion' => MatriceRbac::estAutorise($roleId, 'fusions', 'view'),
            'acces' => MatriceRbac::estAutorise($roleId, 'journal_acces_dossier', 'view'),
            'consultation' => MatriceRbac::estAutorise($roleId, 'consultations', 'view'),
            'traitement' => MatriceRbac::estAutorise($roleId, 'traitements', 'view'),
        ];
    }

    private function trouverPatientAutorise(int $patientId): ?array
    {
        $this->requirePermission('patients', 'view');

        try {
            $patient = PatientService::trouver($patientId);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return null;
        }

        return $patient;
    }
}
