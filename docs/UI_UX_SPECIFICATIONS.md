# Specifications UI/UX SGES

## Application interne

- Layout principal avec sidebar, navbar, contenu, footer et notifications.
- Connexion du personnel: e-mail et mot de passe, erreurs explicites, aucun jeton expose dans le stockage navigateur.
- Navigation des etablissements, utilisateurs et patients selon les permissions du compte; listes responsives, paginees et avec etats chargement/vide/erreur.
- Liste des patients: identite et coordonnees uniquement; les informations medicales ne sont chargees que par les ecrans autorises du dossier.
- Dashboards adaptant les widgets au role.
- Patients: listes paginees, consultation, formulaire, carte, documents, allergies, antecedents, vaccinations.
- Agenda: planning, disponibilites, indisponibilites, rendez-vous, priorites et liste d'attente.
- Consultations: formulaire medical, constantes, versions, affichage et signatures.
- Hospitalisation: services, chambres, lits, affectation et suivi.
- Urgences: pre-alertes, triage, passage, salle et hospitalisation.
- Bloc operatoire: planning, interventions, compte rendu.
- Examens: prescription, travail, resultat et telechargement.
- Facturation, caisse, tickets, paiements et documents PDF.

## Portail patient

- Pages publiques du CHU Novacare.
- Connexion, inscription, espace patient, rendez-vous, paiements, examens, notifications et admission.
- Authentification cloisonnee du personnel et du patient.

## Comportement sensible

Toute erreur, incoherence, suppression, annulation, transfert, modification medicale ou changement de statut
affichera: Annuler, Corriger, Continuer. Le blocage initial est obligatoire jusqu'au choix explicite.

## Frontend statique connecte a l'API

- Le frontend utilise exclusivement `SgesApi` pour les donnees; aucun acces PDO ni logique metier dans les vues.
- Les cookies d'authentification restent HttpOnly cote API; le CSRF est transmis au client par une reponse JSON et conserve uniquement en session navigateur.
- Les listes d'etablissements, utilisateurs et patients respectent les permissions serveur, l'etablissement du compte et la pagination de l'API; la liste medecin est limitee aux patients referes ou suivis en consultation.
- Une erreur API est affichee clairement; aucune action d'ecriture ne se poursuit apres un echec.
