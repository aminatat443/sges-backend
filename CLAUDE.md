# SGES

**Systeme de Gestion des Etablissements de Sante du Senegal**

## 1. Description du projet

SGES est une plateforme web professionnelle de gestion des etablissements de sante du Senegal (hopitaux, cliniques, centres de sante, cabinets medicaux), permettant au personnel medical et administratif de gerer les patients, dossiers medicaux, consultations, hospitalisations, rendez-vous, operations chirurgicales, paiements, factures, tickets de caisse et echanges securises de dossiers medicaux.

**Portail patient (decision du 18/07/2026 - reactivation).** Le systeme comporte desormais deux espaces distincts et cloisonnes :

1. **Back-office interne** (le coeur historique) : le personnel de sante gere patients, dossiers, consultations, hospitalisations, urgences, caisse, etc. selon ses permissions RBAC. Le dossier medical appartient a l'etablissement.
2. **Portail patient public** (nouveau) : le site public de l'etablissement **CHU Novacare** sert de page principale. Un patient peut **creer un compte et se connecter** (email/mot de passe ou Google) pour prendre un rendez-vous sur les creneaux libres, acheter un ticket de consultation (paiement Wave / Orange Money), consulter son profil, ses consultations, ses rendez-vous, ses operations et ses examens (radio/scanner/IRM) avec telechargement des resultats, et recevoir des notifications/emails. Le personnel du **SAMU** dispose d'un acces temps reel a la situation des urgences (lits disponibles, saturation).

**Cloisonnement d'authentification** : le personnel s'authentifie via la table `utilisateurs` (session `utilisateur_id`, RBAC) ; les patients via la table `patients` (session `patient_id`, aucun acces au back-office). La page de connexion est **unifiee** (email + mot de passe pour tous, plus un bouton Google reserve aux patients) : un membre du personnel est redirige vers son dashboard, un patient vers son espace. Cette decision **remplace** l'orientation "interne uniquement" du 10/07/2026 (ancien Portail Patient supprime alors, migrations 0071-0073) : le portail est reintroduit sur des bases nouvelles.

**Paiements & Google** : integrations **simulees** dans un premier temps (flux complets et realistes, branchables sur les vraies API Wave/Orange Money et Google OAuth des que les cles seront fournies).

## 2. Objectif

Developper une plateforme moderne, rapide, securisee, responsive et facilement evolutive.

Le code doit rester propre, modulaire et documente.

## 3. Technologies

### Frontend

- HTML5
- CSS3 personnalise (Design System SGES, voir `docs/DESIGN_CHARTER.md`)
- Bootstrap 5 en usage restreint uniquement : modales, toasts, alertes, grille et quelques utilitaires
- JavaScript ES6

Tous les composants principaux (sidebar, navbar, cartes, boutons, formulaires, tableaux, badges, pagination, pages de connexion) sont construits en CSS personnalise conformement au Design System - jamais avec les composants standards Bootstrap.

### Backend

- PHP 8+ : API REST et application MVC historique sous `legacy/`.

### Base de donnees

- MySQL

## 4. Architecture

Le workspace parent ne contient que `frontend/` et `backend/`. Ce depot contient l'API REST,
les ressources de donnees et l'application MVC historique sous `legacy/`.

- Aucun code metier ne doit etre place dans les vues.
- Les vues affichent uniquement les donnees.
- Les controleurs gerent les traitements.
- Les modeles communiquent avec la base de donnees.

## 5. Regles de developpement

Toujours :

- Utiliser des noms de variables explicites
- Commenter uniquement lorsque necessaire
- Eviter la duplication de code
- Creer des composants reutilisables
- Creer des fonctions courtes
- Utiliser les constantes pour les valeurs fixes

## 6. Structure des dossiers

```text
sgess/
  frontend/             # depot statique separe
  backend/              # racine de ce depot
    app/                 # API REST
    config/
    database/
    docs/
    legacy/              # application MVC historique
    public/
    routes/
    storage/
    vendor/              # dependances locales, ignorees par Git
```

## 7. Responsive

L'application doit fonctionner sur :

- Desktop
- Laptop
- Tablette
- Smartphone

Aucune page ne doit provoquer de defilement horizontal.

## 8. Charte graphique

La reference officielle et **unique** UX/UI est **`docs/DESIGN_CHARTER.md`** (« SGES Design System » v1.0 : vision, identite visuelle, composants). Ses valeurs sont implementees dans `public/assets/css/variables.css` (jetons `--sges-*`) et `public/assets/css/app.css`. Toute nouvelle interface doit s'y conformer ; tout composant qui rappelle Bootstrap/AdminLTE doit etre redesigne. (Les anciennes specifications `DESIGN_SYSTEM*.md` ont ete supprimees le 17/07/2026 au profit de ce fichier unique.)

**Refonte palette du 15/07/2026** (demande utilisateur) : la primaire et la secondaire sont **echantillonnees sur le logo SGES** (`public/assets/images/logo.png`) - primaire = **bleu EXACT du logo `#3DB1E1`** (partout), secondaire = **vert du logo `#44B374`** (succes / sante). Tertiaire orange `#F59E0B` et toutes les autres couleurs conservees (erreur `#EF4444`, info `#3B82F6`, accent `#8B5CF6`, neutres Slate). **Ces deux couleurs etant claires, tout element a fond primaire/succes utilise un texte FONCE `#0F172A`** (le blanc manque de contraste) - voir `.sges-btn-primary`, `.btn-success`, pagination active ; les boutons s'assombrissent au survol (`#1E9AD1`/`#197EAD`). Les jetons `--sges-*` de `variables.css` refletent cette palette.

Rappel des fondamentaux (charte §2) :

| Usage | Valeur |
| --- | --- |
| Couleur primaire (bleu exact du logo) | `#3DB1E1` (texte fonce sur fond primaire) |
| Succes / sante / secondaire (vert du logo) | `#44B374` (texte fonce sur fond) |
| Avertissement | `#F59E0B` |
| Erreur | `#EF4444` |
| Accent (elements speciaux) | `#8B5CF6` |
| Texte principal / secondaire / discret | `#0F172A` / `#475569` / `#94A3B8` |
| Bordures | `#E2E8F0` |
| Fond application (jamais blanc pur) | `#F8FAFC` |
| Sidebar / Navbar | `#FFFFFF` (jamais noire), 280px / 72px |
| Rayons | 8 / 12 (champs, boutons) / 18 (cartes) / 24 (modales) |
| Police | Inter (repli Manrope puis System UI) |
| Icones | Lucide (SVG inline, trait fin, 18-20px) |

## 9. Composants

Toutes les pages utilisent les memes composants.

- Sidebar
- Navbar
- Footer
- Cartes
- Tableaux
- Formulaires
- Boutons
- Modales
- Alertes
- Toasts
- Pagination

Aucun composant duplique.

## 10. Authentification

- Connexion securisee
- Hash des mots de passe avec `password_hash()`
- Sessions securisees
- Deconnexion apres periode d'inactivite
- Protection CSRF
- Protection XSS
- Protection contre les injections SQL avec PDO et requetes preparees

## 11. Autorisations (Authorization Rules)

### Administrateur

- Acces total

### Directeur d'etablissement

- Acces uniquement a son etablissement

### Medecin

- Acces uniquement a ses patients et consultations

### Chirurgien

- Acces uniquement aux operations qui lui sont affectees

### Infirmier

- Lecture des dossiers autorises
- Ajout des observations
- Aucune suppression

### Secretaire

- Gestion des patients
- Gestion des rendez-vous
- Aucune suppression medicale

### Caissier

- Paiements
- Factures
- Tickets de caisse
- Aucun acces medical

### Pharmacien

- Traitement et delivrance des ordonnances
- Verification d'authenticite des ordonnances
- Aucune prescription

### Laborantin

- Gestion des examens de laboratoire
- Saisie des resultats

### Gestionnaire de stock

- Stocks et inventaires (pharmacie, consommables)
- Aucun acces medical

### Responsable administratif

- Rapports et statistiques de son etablissement
- Aucune ecriture medicale

**Note :** le patient n'est pas un utilisateur du systeme (voir §1). Aucun role "Patient" n'existe.

## 12. Regles de securite

- Aucune suppression physique
- Utiliser le Soft Delete
- Journaliser toutes les actions
- Limiter les tentatives de connexion
- Verifier les permissions avant chaque action
- Uploader uniquement les formats autorises
- Scanner les fichiers uploades

## 13. Base de donnees

Toutes les tables utilisent :

- `id`
- `created_at`
- `updated_at`

Les suppressions utilisent `deleted_at`.

Toutes les cles etrangeres sont indexees.

## 14. Gestion des erreurs

- Ne jamais afficher une erreur PHP
- Toutes les erreurs sont enregistrees dans les logs
- Afficher uniquement des messages comprehensibles

## 15. Performance

- Pagination obligatoire
- Lazy loading lorsque necessaire
- Optimisation des requetes SQL
- Index sur les colonnes frequemment utilisees
- Compression des images

## 16. Convention de nommage

| Element | Convention |
| --- | --- |
| Tables | `snake_case` |
| Colonnes | `snake_case` |
| Classes | `PascalCase` |
| Fonctions | `camelCase` |
| Variables | `camelCase` |
| Constantes | `UPPER_CASE` |

## 17. Git

- Une branche par fonctionnalite
- Commits clairs
- Merge uniquement apres validation

## 18. Documentation

- Chaque module doit etre documente
- Chaque API doit etre documentee
- Toutes les migrations doivent etre versionnees

## 19. Evolutivite

Le code doit permettre l'ajout futur de :

- Teleconsultation
- Intelligence artificielle
- Application mobile Flutter
- API REST
- Electron Desktop
- Multi-etablissements
- Paiement en ligne
- Signature electronique

## 20. Principe general

Chaque nouvelle fonctionnalite doit respecter :

- La structure MVC
- Les regles de securite
- La charte graphique
- La responsivite
- Les autorisations par role
- Les conventions de nommage
- Les performances
- La maintenabilite
- La reutilisabilite des composants

Aucune nouvelle fonctionnalite ne doit degrader l'experience utilisateur ni casser une fonctionnalite existante.

## 21. Regle de confirmation obligatoire

Lorsque l'application rencontre un probleme, une erreur, une incoherence ou une action sensible, elle ne doit jamais continuer automatiquement sans validation.

### Cas ou l'application doit demander une confirmation

L'application doit demander confirmation avant de continuer dans les cas suivants :

- Erreur lors de l'enregistrement
- Donnees manquantes ou incoherentes
- Echec d'une operation importante
- Suppression ou annulation
- Modification d'un dossier medical
- Transfert d'un dossier patient
- Annulation d'un paiement, ticket ou facture
- Changement de statut important
- Passage a l'etape suivante apres une erreur

### Message attendu

L'application doit afficher un message clair :

> Une erreur ou une incoherence a ete detectee. Voulez-vous continuer malgre cela ?

**Boutons :**

- **Annuler**
- **Corriger**
- **Continuer**

### Regle importante

Par defaut, l'application doit bloquer l'etape suivante tant que l'utilisateur n'a pas confirme son choix.

Aucune action sensible ne doit etre executee automatiquement apres une erreur.

## 22. Regle obligatoire de suivi avec docs/STATUS.md

Aucune tache ne peut commencer tant que `docs/STATUS.md` n'a pas ete lu.

Aucune tache ne peut etre consideree comme terminee tant que `docs/STATUS.md` n'a pas ete mis a jour.

## 23. Regle obligatoire de specification UI/UX

Aucun ecran ne peut etre developpe s'il ne possede pas au prealable une specification dans le document `docs/UI_UX_SPECIFICATIONS.md`.

Avant tout developpement d'ecran, l'IA doit verifier que l'ecran concerne est decrit dans la specification UI/UX.

Si la specification de l'ecran est absente, le developpement doit etre bloque jusqu'a validation ou ajout de la specification correspondante.

## 24. Regle obligatoire de suivi du workflow de developpement

Aucune tache de developpement ne peut commencer sans suivre le processus defini dans `docs/WORKFLOW.md`, qui precise l'ordre exact dans lequel consulter et, si necessaire, completer `docs/UI_UX_SPECIFICATIONS.md`, `docs/DATABASE_SCHEMA.md`, `docs/API_SPEC.md` et `docs/SECURITY.md` avant d'ecrire du code, ainsi que les mises a jour documentaires obligatoires a la cloture de chaque tache.

## 25. Regle obligatoire d'ordre de developpement

Le developpement du SGES suit l'ordre de phases et de dependances defini dans `docs/DEVELOPMENT_ORDER.md`. Un module ne peut etre developpe avant les modules dont il depend fonctionnellement (ex. la Facturation avant les Consultations). Toute demande de developpement hors de cet ordre doit etre signalee a l'utilisateur avant de commencer, conformement a la regle de confirmation obligatoire (§21).
