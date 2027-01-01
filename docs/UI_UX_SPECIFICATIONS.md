# Specifications UI/UX SGES

## Application interne

- Layout principal avec sidebar, navbar, contenu, footer et notifications.
- Le tableau de bord du personnel est accessible apres connexion sur `/frontend/dashboard`; `/frontend/` reste l'accueil public.
- Connexion unifiee par un seul formulaire e-mail/mot de passe pour patients et personnel, sans choix de type de compte ni lien « Acces professionnel »; le serveur reconnait le realm depuis le compte et redirige vers l'espace correspondant.
- Apres connexion patient, afficher uniquement les donnees de son profil validees par l'API; ne jamais ouvrir les modules ou donnees du back-office au realm patient.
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

### Accueil public sur Netlify

- Netlify sert directement les fichiers statiques du frontend; aucune regle de proxy ou de redirection vers le backend n'est configuree.
- L'accueil public (textes institutionnels, navigation, logo, CSS, JavaScript et cinq images originales du slider) est servi depuis `frontend/`; il s'affiche sans requete API et conserve les interactions du diaporama en mode hors-ligne.
- Le formulaire unique patient/personnel reste visible avant toute requete API; les erreurs d'authentification reseau ou HTTP restent dans le formulaire.
- L'origine HTTPS publique du backend est injectee par `SGES_API_URL`; le navigateur appelle directement les routes `/api/v1/...` et charge les assets depuis Netlify.
- Les ressources disponibles via l'API sont actuellement l'authentification du personnel et les CRUD autorises des etablissements, utilisateurs et patients; les autres modules MVC ne sont pas exposes par l'API.
- La migration du portail patient PHP n'est pas terminee. Les comptes patients/Google, rendez-vous, paiements et examens ne sont pas servis par le site statique; ne pas presenter ces fonctions comme disponibles avant leur migration.
- L'API accepte l'authentification e-mail/mot de passe des comptes patient existants et retourne un profil patient minimal. En attendant la migration des donnees patient, son espace Netlify n'affiche pas de dossiers, rendez-vous ou resultats non servis par l'API.
- Respecter les styles SGES et les exigences responsive lors de la migration des ecrans.
- Dans le chat d'assistance, l'en-tete et le champ de saisie restent visibles; seul le fil de messages defile et ne doit pas etre masque par le formulaire.

## Comportement sensible

Toute erreur, incoherence, suppression, annulation, transfert, modification medicale ou changement de statut
affichera: Annuler, Corriger, Continuer. Le blocage initial est obligatoire jusqu'au choix explicite.

## Frontend statique connecte a l'API

- Le frontend utilise exclusivement `SgesApi` pour les donnees; aucun acces PDO ni logique metier dans les vues.
- Les cookies d'authentification restent HttpOnly cote API; le CSRF est transmis au client par une reponse JSON et conserve uniquement en session navigateur.
- Les listes d'etablissements, utilisateurs et patients respectent les permissions serveur, l'etablissement du compte et la pagination de l'API; la liste medecin est limitee aux patients referes ou suivis en consultation.
- Une erreur API est affichee clairement; aucune action d'ecriture ne se poursuit apres un echec.
