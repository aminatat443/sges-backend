<?php

declare(strict_types=1);

use App\Controllers\AccueilController;
use App\Controllers\AllergieController;
use App\Controllers\AssistantController;
use App\Controllers\CaissePaiementController;
use App\Controllers\FinanceController;
use App\Controllers\QuotaController;
use App\Controllers\AntecedentController;
use App\Controllers\AssuranceController;
use App\Controllers\AuthController;
use App\Controllers\EspacePatientController;
use App\Controllers\BlocOperatoireController;
use App\Controllers\CardController;
use App\Controllers\CompteController;
use App\Controllers\ConsultationController;
use App\Controllers\ContactUrgenceController;
use App\Controllers\DeuxFaController;
use App\Controllers\DocumentMedicalController;
use App\Controllers\EquipementController;
use App\Controllers\EtablissementController;
use App\Controllers\ExamenController;
use App\Controllers\FannController;
use App\Controllers\FusionController;
use App\Controllers\HomeController;
use App\Controllers\HospitalisationController;
use App\Controllers\ServiceHospitalierController;
use App\Controllers\JournalAccesController;
use App\Controllers\ListeAttenteController;
use App\Controllers\NotificationController;
use App\Controllers\ReferentielMedicamentController;
use App\Controllers\PatientController;
use App\Controllers\PlanningController;
use App\Controllers\RendezVousController;
use App\Controllers\StockController;
use App\Controllers\TicketController;
use App\Controllers\RessourcePlanifiableController;
use App\Controllers\SamuController;
use App\Controllers\TraitementController;
use App\Controllers\TransfertController;
use App\Controllers\UrgenceController;
use App\Controllers\UtilisateurController;
use App\Controllers\VaccinationController;
use App\Controllers\Vue360Controller;

/** @var App\Services\Router $router */
$router->get('/', [HomeController::class, 'index']);
$router->get('/dashboard', [HomeController::class, 'dashboard']);
$router->get('/synthese', [HomeController::class, 'synthese']);

// Page publique de detail d'un service.
$router->get('/service/{slug}', [AccueilController::class, 'service']);
// Verification publique d'un recu (QR scanne par le vigile).
$router->get('/ticket/verifier', [AccueilController::class, 'verifierTicket']);

// Assistant du site (chat) : endpoint JSON public.
$router->post('/assistant/demander', [AssistantController::class, 'demander']);

// Tableau de bord SAMU (situation temps reel des urgences).
$router->get('/samu', [SamuController::class, 'index']);
$router->get('/samu/flux', [SamuController::class, 'fluxJson']);
$router->post('/samu/pre-alerte', [SamuController::class, 'creerPreAlerte']);
$router->post('/samu/pre-alerte/{id}/statut', [SamuController::class, 'changerStatutPreAlerte']);

$router->get('/connexion', [AuthController::class, 'connexionForm']);
$router->post('/connexion', [AuthController::class, 'connexion']);
$router->post('/connexion/google', [AuthController::class, 'connexionGoogle']);
$router->get('/connexion/google/callback', [AuthController::class, 'googleCallback']);
$router->get('/inscription/google', [AuthController::class, 'inscriptionGoogleForm']);
$router->post('/inscription/google', [AuthController::class, 'inscriptionGoogle']);
$router->get('/connexion/2fa', [AuthController::class, 'deuxFaForm']);
$router->post('/connexion/2fa', [AuthController::class, 'deuxFa']);
$router->get('/inscription', [AuthController::class, 'inscriptionForm']);
$router->post('/inscription', [AuthController::class, 'inscription']);
$router->post('/deconnexion', [AuthController::class, 'deconnexion']);

// Portail patient (espace personnel, realm patient) - 18/07/2026.
$router->get('/espace', [EspacePatientController::class, 'index']);
$router->get('/espace/profil', [EspacePatientController::class, 'profil']);
$router->post('/espace/profil', [EspacePatientController::class, 'profilMaj']);
$router->get('/espace/rendez-vous', [EspacePatientController::class, 'rendezVous']);
$router->get('/espace/rendez-vous/nouveau', [EspacePatientController::class, 'nouveauRdv']);
$router->get('/espace/rendez-vous/creneaux', [EspacePatientController::class, 'creneauxRdv']);
$router->get('/espace/rendez-vous/jours', [EspacePatientController::class, 'joursRdv']);
$router->post('/espace/rendez-vous', [EspacePatientController::class, 'reserverRdv']);
$router->get('/espace/rendez-vous/{id}/paiement', [EspacePatientController::class, 'paiementRdv']);
$router->post('/espace/rendez-vous/{id}/payer', [EspacePatientController::class, 'payerRdv']);
$router->get('/espace/consultations', [EspacePatientController::class, 'consultations']);
$router->get('/espace/examens', [EspacePatientController::class, 'examens']);
$router->get('/espace/examens/{id}/resultat', [EspacePatientController::class, 'resultatExamen']);
$router->get('/espace/operations', [EspacePatientController::class, 'operations']);
$router->get('/espace/notifications', [EspacePatientController::class, 'notifications']);
$router->post('/espace/notifications/tout-lire', [EspacePatientController::class, 'notificationsToutLire']);
$router->post('/espace/notifications/{id}/lire', [EspacePatientController::class, 'notificationLire']);
$router->post('/espace/visite-guidee/vue', [EspacePatientController::class, 'visiteGuideeVue']);
// Ticket d'admission directe (medecine generale / sage-femme) + recu a presenter au vigile.
$router->get('/espace/admission/{slug}', [EspacePatientController::class, 'admissionForm']);
$router->post('/espace/admission/{slug}/payer', [EspacePatientController::class, 'admissionPayer']);
$router->get('/espace/rendez-vous/{id}/reporter', [EspacePatientController::class, 'reporterForm']);
$router->post('/espace/rendez-vous/{id}/reporter', [EspacePatientController::class, 'reporter']);
$router->get('/espace/tickets/{id}/recu', [EspacePatientController::class, 'recu']);
$router->get('/espace/tickets/{id}/recu-pdf', [EspacePatientController::class, 'recuPdf']);
// Paiement mobile money (Wave / Orange Money) : ecran fournisseur + retour (callback).
$router->get('/espace/paiement/rdv/{id}', [EspacePatientController::class, 'providerRdv']);
$router->post('/espace/paiement/rdv/{id}', [EspacePatientController::class, 'providerRdvConfirmer']);
$router->get('/espace/paiement/admission/{slug}', [EspacePatientController::class, 'providerAdmission']);
$router->post('/espace/paiement/admission/{slug}', [EspacePatientController::class, 'providerAdmissionConfirmer']);

$router->get('/parametres/2fa/configurer', [DeuxFaController::class, 'configurerForm']);
$router->post('/parametres/2fa/activer', [DeuxFaController::class, 'activer']);

$router->get('/etablissements', [EtablissementController::class, 'index']);
$router->get('/etablissements/creer', [EtablissementController::class, 'create']);
$router->post('/etablissements', [EtablissementController::class, 'store']);
$router->get('/etablissements/{id}', [EtablissementController::class, 'show']);
$router->get('/etablissements/{id}/modifier', [EtablissementController::class, 'edit']);
$router->post('/etablissements/{id}', [EtablissementController::class, 'update']);
$router->post('/etablissements/{id}/desactiver', [EtablissementController::class, 'desactiver']);
$router->post('/etablissements/{id}/reactiver', [EtablissementController::class, 'reactiver']);

$router->get('/utilisateurs', [UtilisateurController::class, 'index']);
$router->get('/utilisateurs/creer', [UtilisateurController::class, 'create']);
$router->post('/utilisateurs', [UtilisateurController::class, 'store']);
$router->get('/utilisateurs/{id}', [UtilisateurController::class, 'show']);
$router->get('/utilisateurs/{id}/modifier', [UtilisateurController::class, 'edit']);
$router->post('/utilisateurs/{id}', [UtilisateurController::class, 'update']);
$router->post('/utilisateurs/{id}/suspendre', [UtilisateurController::class, 'suspendre']);
$router->post('/utilisateurs/{id}/reactiver', [UtilisateurController::class, 'reactiver']);
$router->post('/utilisateurs/{id}/desactiver', [UtilisateurController::class, 'desactiver']);
$router->post('/utilisateurs/{id}/reinitialiser-mot-de-passe', [UtilisateurController::class, 'reinitialiserMotDePasse']);

// Services + Hospitalisations (chapitre 3.9-B, 13/07/2026)
$router->get('/services', [ServiceHospitalierController::class, 'index']);
$router->get('/services/creer', [ServiceHospitalierController::class, 'create']);
$router->post('/services', [ServiceHospitalierController::class, 'store']);
$router->get('/services/{id}', [ServiceHospitalierController::class, 'show']);
$router->get('/services/{id}/modifier', [ServiceHospitalierController::class, 'edit']);
$router->post('/services/{id}', [ServiceHospitalierController::class, 'update']);
$router->post('/services/{id}/statut', [ServiceHospitalierController::class, 'changerStatut']);
$router->post('/services/{id}/chambres', [ServiceHospitalierController::class, 'storeChambre']);

// Quotas de consultations (en ligne / au guichet), reserve aux administrateurs (permission `services`).
$router->get('/quotas', [QuotaController::class, 'index']);
$router->post('/quotas', [QuotaController::class, 'enregistrer']);

// Gestion financiere de la caisse (recettes par mois + export), permission `tickets` (caissier).
$router->get('/caisse/finances', [FinanceController::class, 'index']);
$router->get('/caisse/finances/export-csv', [FinanceController::class, 'exportCsv']);
$router->get('/caisse/finances/export-pdf', [FinanceController::class, 'exportPdf']);

// Encaissement present iel par QR : le caissier affiche le QR (attente + polling), le patient paie.
$router->get('/caisse/paiement/{code}/attente', [CaissePaiementController::class, 'attente']);
$router->get('/caisse/paiement/{code}/statut', [CaissePaiementController::class, 'statut']);
// Public (le patient scanne le QR depuis son telephone) :
$router->get('/payer/{code}', [CaissePaiementController::class, 'payer']);
$router->post('/payer/{code}/confirmer', [CaissePaiementController::class, 'payerConfirmer']);

// Traitements et soins infirmiers (chapitre 3.9-D, 14/07/2026)
$router->get('/tickets', [TicketController::class, 'index']);
$router->post('/tickets', [TicketController::class, 'store']);

$router->get('/fann/validation', [FannController::class, 'validation']);
$router->post('/fann/signer', [FannController::class, 'signer']);

$router->get('/soins', [TraitementController::class, 'soins']);
$router->get('/traitements', [TraitementController::class, 'index']);
$router->get('/traitements/{id}', [TraitementController::class, 'show']);
$router->post('/traitements/{id}/actes', [TraitementController::class, 'ajouterActe']);
$router->post('/traitements/{id}/actes/{acteId}/arreter', [TraitementController::class, 'arreterActe']);
$router->post('/traitements/{id}/administrer', [TraitementController::class, 'administrer']);
$router->post('/traitements/{id}/statut', [TraitementController::class, 'changerStatut']);
$router->post('/traitements/{id}/affecter', [TraitementController::class, 'affecter']);
$router->post('/traitements/{id}/observer', [TraitementController::class, 'observer']);
$router->post('/traitements/{id}/renouveler', [TraitementController::class, 'renouveler']);
$router->get('/patients/{patientId}/traitements', [TraitementController::class, 'indexPourPatient']);
$router->get('/patients/{patientId}/traitements/creer', [TraitementController::class, 'create']);
$router->post('/patients/{patientId}/traitements', [TraitementController::class, 'store']);

// Urgences (chapitre 3.9-C, 14/07/2026)
$router->get('/urgences', [UrgenceController::class, 'index']);
$router->get('/urgences/flux', [UrgenceController::class, 'fluxJson']);
$router->get('/urgences/arrivee', [UrgenceController::class, 'arrivee']);
$router->post('/urgences', [UrgenceController::class, 'enregistrer']);
$router->post('/urgences/arrivee-inconnu', [UrgenceController::class, 'enregistrerInconnu']);
$router->get('/urgences/{id}', [UrgenceController::class, 'show']);
$router->get('/urgences/{id}/trier', [UrgenceController::class, 'trierForm']);
$router->post('/urgences/{id}/trier', [UrgenceController::class, 'trier']);
$router->post('/urgences/{id}/prendre-en-charge', [UrgenceController::class, 'prendreEnCharge']);
$router->post('/urgences/{id}/attribuer-lit', [UrgenceController::class, 'attribuerLit']);
$router->post('/urgences/{id}/affecter', [UrgenceController::class, 'affecter']);
$router->post('/urgences/{id}/soins', [UrgenceController::class, 'enregistrerSoins']);
$router->post('/urgences/{id}/sortir', [UrgenceController::class, 'sortir']);
$router->post('/urgences/{id}/demander-hospitalisation', [UrgenceController::class, 'demanderHospitalisation']);
$router->post('/urgences/{id}/hospitaliser', [UrgenceController::class, 'hospitaliser']);
$router->get('/urgences/{id}/bon-sortie', [UrgenceController::class, 'bonSortie']);

$router->get('/hospitalisations', [HospitalisationController::class, 'index']);
$router->get('/mes-hospitalisations', [HospitalisationController::class, 'mesPatients']);
$router->get('/hospitalisations/{id}', [HospitalisationController::class, 'show']);
$router->get('/hospitalisations/{id}/bon-sortie', [HospitalisationController::class, 'bonSortiePdf']);
$router->post('/hospitalisations/{id}/sortir', [HospitalisationController::class, 'sortir']);
$router->post('/hospitalisations/{id}/transferer', [HospitalisationController::class, 'transferer']);
$router->post('/chambres/{id}/statut', [HospitalisationController::class, 'changerStatutChambre']);
$router->post('/chambres/{id}/nettoyage', [HospitalisationController::class, 'nettoyerChambre']);
$router->get('/patients/{patientId}/hospitalisations/creer', [HospitalisationController::class, 'create']);
$router->post('/patients/{patientId}/hospitalisations', [HospitalisationController::class, 'store']);

$router->get('/notifications', [NotificationController::class, 'index']);
$router->get('/notifications/compteur', [NotificationController::class, 'compteur']);
$router->post('/notifications/tout-lire', [NotificationController::class, 'toutLire']);
$router->post('/notifications/{id}/lire', [NotificationController::class, 'lire']);

$router->get('/patients', [PatientController::class, 'index']);
$router->get('/patients/creer', [PatientController::class, 'create']);
$router->post('/patients', [PatientController::class, 'store']);
$router->get('/patients/{id}', [PatientController::class, 'show']);
$router->get('/patients/{id}/modifier', [PatientController::class, 'edit']);
$router->post('/patients/{id}', [PatientController::class, 'update']);
$router->post('/patients/{id}/archiver', [PatientController::class, 'archiver']);
$router->post('/patients/{id}/confidentialite/activer', [PatientController::class, 'activerConfidentialite']);
$router->post('/patients/{id}/confidentialite/desactiver', [PatientController::class, 'desactiverConfidentialite']);
$router->post('/patients/{id}/restaurer', [PatientController::class, 'restaurer']);
$router->get('/patients/{id}/declarer-deces', [PatientController::class, 'declarerDecesForm']);
$router->post('/patients/{id}/declarer-deces', [PatientController::class, 'declarerDeces']);
$router->get('/patients/{id}/certificat-deces', [PatientController::class, 'certificatDeces']);
$router->post('/patients/{id}/anonymiser', [PatientController::class, 'anonymiser']);

$router->get('/patients/{patientId}/allergies', [AllergieController::class, 'index']);
$router->get('/patients/{patientId}/allergies/creer', [AllergieController::class, 'create']);
$router->post('/patients/{patientId}/allergies', [AllergieController::class, 'store']);
$router->get('/patients/{patientId}/allergies/{id}/modifier', [AllergieController::class, 'edit']);
$router->post('/patients/{patientId}/allergies/{id}', [AllergieController::class, 'update']);
$router->post('/patients/{patientId}/allergies/{id}/archiver', [AllergieController::class, 'archiver']);

$router->get('/patients/{patientId}/antecedents', [AntecedentController::class, 'index']);
$router->get('/patients/{patientId}/antecedents/creer', [AntecedentController::class, 'create']);
$router->post('/patients/{patientId}/antecedents', [AntecedentController::class, 'store']);
$router->get('/patients/{patientId}/antecedents/{id}/modifier', [AntecedentController::class, 'edit']);
$router->post('/patients/{patientId}/antecedents/{id}', [AntecedentController::class, 'update']);
$router->post('/patients/{patientId}/antecedents/{id}/archiver', [AntecedentController::class, 'archiver']);

$router->get('/patients/{patientId}/vaccinations', [VaccinationController::class, 'index']);
$router->get('/patients/{patientId}/vaccinations/creer', [VaccinationController::class, 'create']);
$router->post('/patients/{patientId}/vaccinations', [VaccinationController::class, 'store']);
$router->get('/patients/{patientId}/vaccinations/{id}/modifier', [VaccinationController::class, 'edit']);
$router->post('/patients/{patientId}/vaccinations/{id}', [VaccinationController::class, 'update']);
$router->post('/patients/{patientId}/vaccinations/{id}/statut/{cible}', [VaccinationController::class, 'changerStatut']);
$router->post('/patients/{patientId}/vaccinations/{id}/archiver', [VaccinationController::class, 'archiver']);

$router->get('/patients/{patientId}/documents', [DocumentMedicalController::class, 'index']);
$router->get('/patients/{patientId}/documents/creer', [DocumentMedicalController::class, 'create']);
$router->post('/patients/{patientId}/documents', [DocumentMedicalController::class, 'store']);
$router->get('/patients/{patientId}/documents/{id}/modifier', [DocumentMedicalController::class, 'edit']);
$router->post('/patients/{patientId}/documents/{id}', [DocumentMedicalController::class, 'update']);
$router->post('/patients/{patientId}/documents/{id}/archiver', [DocumentMedicalController::class, 'archiver']);
$router->get('/patients/{patientId}/documents/{id}/telecharger', [DocumentMedicalController::class, 'telecharger']);

$router->get('/patients/{patientId}/contacts-urgence', [ContactUrgenceController::class, 'index']);
$router->get('/patients/{patientId}/contacts-urgence/creer', [ContactUrgenceController::class, 'create']);
$router->post('/patients/{patientId}/contacts-urgence', [ContactUrgenceController::class, 'store']);
$router->get('/patients/{patientId}/contacts-urgence/{id}/modifier', [ContactUrgenceController::class, 'edit']);
$router->post('/patients/{patientId}/contacts-urgence/{id}', [ContactUrgenceController::class, 'update']);
$router->post('/patients/{patientId}/contacts-urgence/{id}/archiver', [ContactUrgenceController::class, 'archiver']);

$router->get('/patients/{patientId}/assurances', [AssuranceController::class, 'index']);
$router->get('/patients/{patientId}/assurances/creer', [AssuranceController::class, 'create']);
$router->post('/patients/{patientId}/assurances', [AssuranceController::class, 'store']);
$router->get('/patients/{patientId}/assurances/{id}/modifier', [AssuranceController::class, 'edit']);
$router->post('/patients/{patientId}/assurances/{id}', [AssuranceController::class, 'update']);
$router->post('/patients/{patientId}/assurances/{id}/statut/{cible}', [AssuranceController::class, 'changerStatut']);
$router->post('/patients/{patientId}/assurances/{id}/archiver', [AssuranceController::class, 'archiver']);

$router->get('/patients/{patientId}/fusion', [FusionController::class, 'index']);
$router->get('/patients/{patientId}/fusion/comparer/{candidatId}', [FusionController::class, 'comparer']);
$router->post('/patients/{patientId}/fusion/comparer/{candidatId}', [FusionController::class, 'fusionner']);

$router->get('/transferts', [TransfertController::class, 'index']);
$router->get('/transferts/{id}/imprimer', [TransfertController::class, 'imprimer']);
$router->get('/transferts/{id}/pdf', [TransfertController::class, 'pdf']);
$router->post('/transferts/{id}/accepter', [TransfertController::class, 'accepter']);
$router->post('/transferts/{id}/refuser', [TransfertController::class, 'refuser']);

$router->get('/patients/{patientId}/transferts', [TransfertController::class, 'pourPatient']);
$router->get('/patients/{patientId}/transferts/creer', [TransfertController::class, 'create']);
$router->post('/patients/{patientId}/transferts', [TransfertController::class, 'store']);
$router->post('/patients/{patientId}/transferts/{id}/annuler', [TransfertController::class, 'annuler']);

$router->get('/patients/{patientId}/journal-acces', [JournalAccesController::class, 'index']);

$router->get('/patients/{patientId}/carte', [CardController::class, 'show']);
$router->post('/patients/{patientId}/carte/renouveler', [CardController::class, 'renouveler']);
$router->post('/patients/{patientId}/carte/suspendre', [CardController::class, 'suspendre']);
$router->post('/patients/{patientId}/carte/reactiver', [CardController::class, 'reactiver']);
$router->post('/patients/{patientId}/carte/desactiver', [CardController::class, 'desactiver']);
$router->get('/cartes/verifier', [CardController::class, 'verifier']);

$router->get('/patients/{id}/360', [Vue360Controller::class, 'show']);
$router->get('/patients/{id}/timeline', [Vue360Controller::class, 'timeline']);

$router->get('/agenda/ressources', [RessourcePlanifiableController::class, 'index']);
$router->get('/agenda/ressources/creer', [RessourcePlanifiableController::class, 'create']);
$router->post('/agenda/ressources', [RessourcePlanifiableController::class, 'store']);
$router->get('/agenda/ressources/{id}', [RessourcePlanifiableController::class, 'show']);
$router->get('/agenda/ressources/{id}/modifier', [RessourcePlanifiableController::class, 'edit']);
$router->post('/agenda/ressources/{id}', [RessourcePlanifiableController::class, 'update']);
$router->post('/agenda/ressources/{id}/archiver', [RessourcePlanifiableController::class, 'archiver']);
$router->post('/agenda/ressources/{id}/reactiver', [RessourcePlanifiableController::class, 'reactiver']);
$router->post('/agenda/ressources/{id}/disponibilites', [RessourcePlanifiableController::class, 'storeDisponibilite']);
$router->post('/agenda/ressources/{id}/disponibilites/{disponibiliteId}/supprimer', [RessourcePlanifiableController::class, 'supprimerDisponibilite']);
$router->post('/agenda/ressources/{id}/indisponibilites', [RessourcePlanifiableController::class, 'storeIndisponibilite']);
$router->post('/agenda/ressources/{id}/indisponibilites/{indisponibiliteId}/lever', [RessourcePlanifiableController::class, 'leverIndisponibilite']);
$router->get('/agenda/ressources/{id}/exporter-ics', [RessourcePlanifiableController::class, 'exporterIcs']);

$router->get('/planning', [PlanningController::class, 'semaine']);
$router->get('/planning/reserver', [PlanningController::class, 'reserverForm']);
$router->post('/planning/reserver', [PlanningController::class, 'reserver']);

// Section "Mon compte" + demandes de modification (#11). Routes statiques avant tout {id}.
$router->get('/compte', [CompteController::class, 'index']);
$router->post('/compte/demande', [CompteController::class, 'demander']);
$router->get('/compte/demandes', [CompteController::class, 'demandes']);
$router->post('/compte/demandes/{id}/traiter', [CompteController::class, 'traiter']);

// Module Pharmacie / Stock & Equipements (#10). Routes statiques avant les routes {id}.
$router->get('/stock', [StockController::class, 'index']);
$router->get('/stock/creer', [StockController::class, 'create']);
$router->post('/stock', [StockController::class, 'store']);
$router->get('/stock/{id}/modifier', [StockController::class, 'edit']);
$router->post('/stock/{id}', [StockController::class, 'update']);
$router->post('/stock/{id}/mouvement', [StockController::class, 'mouvement']);
$router->post('/stock/{id}/archiver', [StockController::class, 'archiver']);

$router->get('/equipements', [EquipementController::class, 'index']);
$router->get('/equipements/creer', [EquipementController::class, 'create']);
$router->post('/equipements', [EquipementController::class, 'store']);
$router->get('/equipements/{id}/modifier', [EquipementController::class, 'edit']);
$router->post('/equipements/{id}', [EquipementController::class, 'update']);
$router->post('/equipements/{id}/nettoyer', [EquipementController::class, 'nettoyer']);
$router->post('/equipements/{id}/statut', [EquipementController::class, 'changerStatut']);
$router->post('/equipements/{id}/archiver', [EquipementController::class, 'archiver']);

// Bloc operatoire (#27). Routes statiques avant les routes {id}.
$router->get('/bloc', [BlocOperatoireController::class, 'index']);
$router->post('/bloc/reordonner', [BlocOperatoireController::class, 'reordonner']);
$router->get('/bloc/effectuees', [BlocOperatoireController::class, 'effectuees']);
$router->get('/bloc/creer', [BlocOperatoireController::class, 'create']);
$router->post('/bloc', [BlocOperatoireController::class, 'store']);
$router->get('/bloc/{id}/modifier', [BlocOperatoireController::class, 'edit']);
$router->post('/bloc/{id}', [BlocOperatoireController::class, 'update']);
$router->post('/bloc/{id}/deplacer', [BlocOperatoireController::class, 'deplacer']);
$router->post('/bloc/{id}/statut', [BlocOperatoireController::class, 'changerStatut']);
$router->post('/bloc/{id}/demarrer', [BlocOperatoireController::class, 'demarrer']);
$router->post('/bloc/{id}/terminer', [BlocOperatoireController::class, 'terminer']);
$router->post('/bloc/{id}/compte-rendu', [BlocOperatoireController::class, 'compteRendu']);
$router->get('/bloc/{id}/compte-rendu-pdf', [BlocOperatoireController::class, 'compteRenduPdf']);
$router->post('/bloc/{id}/archiver', [BlocOperatoireController::class, 'archiver']);
$router->get('/bloc/{id}', [BlocOperatoireController::class, 'show']);

$router->get('/rendez-vous', [RendezVousController::class, 'index']);
$router->get('/rendez-vous/creneaux', [RendezVousController::class, 'creneaux']);
$router->get('/rendez-vous/nouveau', [RendezVousController::class, 'nouveau']);
$router->post('/rendez-vous/nouveau', [RendezVousController::class, 'nouveauStore']);
$router->get('/rendez-vous/{id}', [RendezVousController::class, 'show']);
$router->get('/rendez-vous/{id}/modifier', [RendezVousController::class, 'edit']);
$router->post('/rendez-vous/{id}', [RendezVousController::class, 'update']);
$router->post('/rendez-vous/{id}/confirmer', [RendezVousController::class, 'confirmer']);
$router->get('/rendez-vous/{id}/annuler', [RendezVousController::class, 'annulerForm']);
$router->post('/rendez-vous/{id}/annuler', [RendezVousController::class, 'annuler']);
$router->get('/rendez-vous/{id}/reporter', [RendezVousController::class, 'reporterForm']);
$router->post('/rendez-vous/{id}/reporter', [RendezVousController::class, 'reporter']);
$router->post('/rendez-vous/{id}/rappel', [RendezVousController::class, 'rappeler']);
$router->get('/salle-attente', [RendezVousController::class, 'salleAttente']);
$router->post('/rendez-vous/{id}/checkin', [RendezVousController::class, 'checkin']);
$router->get('/rendez-vous/{id}/reorganiser-priorite', [RendezVousController::class, 'prioriteForm']);
$router->post('/rendez-vous/{id}/reorganiser-priorite', [RendezVousController::class, 'reorganiserPriorite']);
$router->post('/rendez-vous/{id}/appeler', [RendezVousController::class, 'appeler']);
$router->post('/rendez-vous/{id}/checkout', [RendezVousController::class, 'checkout']);
$router->get('/patients/{patientId}/rendez-vous', [RendezVousController::class, 'indexPourPatient']);
$router->get('/patients/{patientId}/rendez-vous/creer', [RendezVousController::class, 'create']);
$router->post('/patients/{patientId}/rendez-vous', [RendezVousController::class, 'store']);
$router->get('/patients/{patientId}/rendez-vous/serie', [RendezVousController::class, 'serieForm']);
$router->post('/patients/{patientId}/rendez-vous/serie', [RendezVousController::class, 'serieStore']);
$router->get('/patients/{patientId}/rendez-vous/urgence', [RendezVousController::class, 'urgenceForm']);
$router->post('/patients/{patientId}/rendez-vous/urgence', [RendezVousController::class, 'urgenceStore']);

$router->get('/referentiel-medicaments', [ReferentielMedicamentController::class, 'index']);
$router->get('/referentiel-medicaments/creer', [ReferentielMedicamentController::class, 'create']);
$router->post('/referentiel-medicaments', [ReferentielMedicamentController::class, 'store']);
$router->get('/referentiel-medicaments/{id}/modifier', [ReferentielMedicamentController::class, 'edit']);
$router->post('/referentiel-medicaments/{id}', [ReferentielMedicamentController::class, 'update']);

$router->get('/consultations', [ConsultationController::class, 'index']);
$router->get('/activite', [ConsultationController::class, 'activite']);
$router->get('/consultations/nouvelle', [ConsultationController::class, 'creerLibre']);
$router->post('/consultations/nouvelle', [ConsultationController::class, 'storeLibre']);
$router->get('/consultations/{id}', [ConsultationController::class, 'show']);
$router->get('/consultations/{id}/modifier', [ConsultationController::class, 'edit']);
$router->post('/consultations/{id}', [ConsultationController::class, 'update']);
$router->get('/consultations/{id}/constantes', [ConsultationController::class, 'constantesForm']);
$router->post('/consultations/{id}/constantes', [ConsultationController::class, 'constantesStore']);
$router->post('/consultations/{id}/cloturer', [ConsultationController::class, 'cloturer']);
$router->post('/consultations/{id}/programmer-suivi', [ConsultationController::class, 'programmerSuivi']);
$router->post('/consultations/{id}/statut', [ConsultationController::class, 'changerStatut']);

// Module Examens / Imagerie (Lot B). Prescription depuis la consultation.
$router->get('/consultations/{consultationId}/examens', [ExamenController::class, 'pourConsultation']);
$router->get('/consultations/{consultationId}/examens/prescrire', [ExamenController::class, 'prescrireForm']);
$router->post('/consultations/{consultationId}/examens', [ExamenController::class, 'prescrire']);
// Routes statiques /examens/* AVANT /examens/{id}.
$router->get('/examens/planning', [ExamenController::class, 'planning']);
$router->get('/examens/travail', [ExamenController::class, 'travail']);
$router->get('/examens/mes-examens', [ExamenController::class, 'mesExamens']);
$router->post('/examens/{id}/planifier', [ExamenController::class, 'planifier']);
$router->post('/examens/{id}/demarrer', [ExamenController::class, 'demarrer']);
$router->get('/examens/{id}/resultat', [ExamenController::class, 'resultatForm']);
$router->post('/examens/{id}/resultat', [ExamenController::class, 'enregistrerResultat']);
$router->get('/examens/{id}/pdf', [ExamenController::class, 'pdf']);
$router->post('/examens/{id}/annuler', [ExamenController::class, 'annuler']);
$router->get('/examens/{id}', [ExamenController::class, 'show']);
$router->post('/consultations/{id}/assigner-interne', [ConsultationController::class, 'assignerInterne']);
$router->get('/consultations/{id}/corriger', [ConsultationController::class, 'corrigerForm']);
$router->post('/consultations/{id}/corriger', [ConsultationController::class, 'corriger']);
$router->get('/patients/{patientId}/consultations', [ConsultationController::class, 'indexPourPatient']);
$router->get('/patients/{patientId}/consultations/creer', [ConsultationController::class, 'create']);
$router->post('/patients/{patientId}/consultations', [ConsultationController::class, 'store']);

$router->get('/liste-attente', [ListeAttenteController::class, 'index']);
$router->post('/liste-attente/{id}/proposer', [ListeAttenteController::class, 'proposer']);
$router->post('/liste-attente/{id}/satisfaire', [ListeAttenteController::class, 'satisfaire']);
$router->post('/liste-attente/{id}/refuser', [ListeAttenteController::class, 'refuser']);
$router->post('/liste-attente/{id}/expirer', [ListeAttenteController::class, 'expirer']);
$router->get('/patients/{patientId}/liste-attente', [ListeAttenteController::class, 'indexPourPatient']);
$router->get('/patients/{patientId}/liste-attente/creer', [ListeAttenteController::class, 'create']);
$router->post('/patients/{patientId}/liste-attente', [ListeAttenteController::class, 'store']);
