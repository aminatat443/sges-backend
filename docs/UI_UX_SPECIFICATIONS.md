# Specifications UI/UX SGES

## Application interne

- Layout principal avec sidebar, navbar, contenu, footer et notifications.
- Le tableau de bord du personnel est accessible apres connexion sur `/frontend/dashboard`; `/frontend/` reste l'accueil public.
- Connexion du personnel: e-mail et mot de passe, erreurs explicites, aucun jeton expose dans le stockage navigateur.
- Navigation des etablissements, utilisateurs et patients selon les permissions du compte; listes responsives, paginees et avec etats chargement/vide/erreur.
- Liste des patients: identite et coordonnees uniquement; les informations medicales ne sont chargees que par les ecrans autorises du dossier.
- Dashboards adaptant les widgets au role.
- Le tableau des urgences conserve une largeur lisible pour ses colonnes sur grand ecran; sur petit ecran, ses lignes deviennent des cartes avec leurs libelles.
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
- Utiliser le logo officiel CHU Novacare fourni par l'utilisateur dans les interfaces, documents PDF et icones installables; ne pas afficher les anciennes variantes du logo principal.
- Si des donnees medicales chiffrees ne peuvent pas etre dechiffrees, ne pas afficher « aucune connue » ni masquer l'erreur : afficher une alerte, demander une confirmation avant de poursuivre et permettre de contacter le personnel.

### Accueil public statique

- `/frontend/` sur Netlify redirige vers la page publique d'origine CHU Novacare rendue par le portail PHP historique sous `/frontend/` sur le backend; `SGES_PATIENT_PORTAL_URL` contient cette URL complete. Les routes publiques utilisent `/frontend/...`; `/frontend/public/` est un chemin physique local uniquement.
- Le backend sert le portail MVC historique sous `/frontend/...` et conserve l'API REST sous `/api/v1/...`; CSS, JavaScript et images du portail proviennent du site frontend statique configure.
- Sur Netlify, `SGES_PATIENT_PORTAL_URL` est une variable de build obligatoire; la configuration de build injecte l'URL et refuse de publier une page d'accueil sans portail configure.
- Aucun ecran intermediaire visible ni bouton « Ouvrir le site » : redirection automatique; seul un message d'erreur apparait si l'URL du portail manque ou est invalide.
- L'accueil conserve le vrai layout, le diaporama des photos hospitalieres, les services, les parcours patients, les horaires et les interactions existantes; ne pas le remplacer par une page de substitution simplifiee.
- Le formulaire unifie patient/personnel et l'inscription s'ouvrent dans la modale deja presente sur cet accueil, avec les controles CSRF et les deux realms cloisonnes.
- Les routes explicites d'authentification restent accessibles; les acces a la racine du portail pour l'accueil utilise le parametre `portal=1` pour eviter une redirection en boucle vers le point d'entree statique.
- Les liens d'inscription, de rendez-vous et de paiement pointent vers le portail historique configure; ils ne simulent pas une integration API absente.
- Respecter les styles, images et exigences responsive du portail existant.
- Dans le chat d'assistance, l'en-tete et le champ de saisie restent visibles; seul le fil de messages defile et ne doit pas etre masque par le formulaire.

## Comportement sensible

Toute erreur, incoherence, suppression, annulation, transfert, modification medicale ou changement de statut
affichera: Annuler, Corriger, Continuer. Le blocage initial est obligatoire jusqu'au choix explicite.

## Frontend statique connecte a l'API

- Le frontend utilise exclusivement `SgesApi` pour les donnees; aucun acces PDO ni logique metier dans les vues.
- Les cookies d'authentification restent HttpOnly cote API; le CSRF est transmis au client par une reponse JSON et conserve uniquement en session navigateur.
- Les listes d'etablissements, utilisateurs et patients respectent les permissions serveur, l'etablissement du compte et la pagination de l'API; la liste medecin est limitee aux patients referes ou suivis en consultation.
- Une erreur API est affichee clairement; aucune action d'ecriture ne se poursuit apres un echec.
