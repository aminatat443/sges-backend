# Statut SGES

Derniere mise a jour: 2026-12-27

## Etat

- Architecture actuelle: frontend statique sous `frontend/`, API REST sous `backend/`, MVC historique sous `backend/legacy/`.
- Racine du workspace: seuls `backend/` et `frontend/`; documentation, migrations, configuration, stockage et dependances regroupes dans `backend/`.
- Base cible: PostgreSQL.
- Separation cible: deux depots GitHub et deux serveurs independants; non deployes et non crees.
- Premier lot frontend/API termine pour etablissements, utilisateurs et patients.
- Base MySQL originale: conservee jusqu'a validation complete.
- Base PostgreSQL locale `sges` migree depuis la base MySQL active `sgess`; la source est conservee.
- Les dossiers `frontend/` et `backend/` sont crees; le MVC historique reste a migrer.

## Contraintes en cours

- Lecture obligatoire de STATUS.md avant toute modification.
- Workflow documentaire obligatoire avant chaque phase.
- Respect de docs/UI_UX_SPECIFICATIONS.md pour tout ecran.
- Respect de docs/DATABASE_SCHEMA.md avant toute modification de donnees.
- Respect de docs/API_SPEC.md avant tout endpoint.
- Respect de docs/SECURITY.md pour l'authentification, les autorisations et les donnees medicales.
- Ne pas supprimer Bootstrap ni reecrire inutilement les interfaces.

## Avancement

- Audit preliminaire: PHP, JavaScript, SQL, sessions, JWT et RBAC cartographies.
- Schema PostgreSQL de 58 tables applicatives plus la table de suivi de conversion.
- 645 contraintes PostgreSQL et index generees sur la base de test.
- Script de conversion, import et verification disponibles.
- Import des donnees MySQL actives: 4 000 lignes dans PostgreSQL; les 58 tables source et leurs colonnes correspondent.
- Les jetons de rafraichissement et tentatives de connexion (donnees de session) sont exclus de la migration.
- Les 105 cles etrangeres PostgreSQL sont validees; aucune contrainte non validee.
- Ecrans et modules complets du monolithe conserves dans les fichiers existants.
- Frontend separe avec module centralise SgesApi.
- Frontend statique avec connexion du personnel et listes paginees d'etablissements, utilisateurs et patients selon les permissions.
- Backend API avec authentification JWT, profil, CSRF, refresh et logout; les routes mutantes valident le CSRF.
- API active limitee a etablissements, utilisateurs et patients: RBAC, projections sans secrets/donnees medicales pour les listes, cloisonnement par etablissement et patients medecin limites aux patients referes ou consultes.
- Les autres modules REST ne sont pas exposes avant migration et verification de leurs regles d'acces.
- Requetes PHP principales adaptees aux expressions PostgreSQL courantes.
- Renouvellement frontend du JWT et bootstrap CSRF dans chaque onglet.

## Elements restant a finaliser

- Adapter toutes les requetes SQL MySQL residuelles hors des chemins critiques.
- Executer les tests CRUD authentifies sur PostgreSQL; aucun parcours CRUD n'a ete teste dans ce lot.
- Migrer les autres modules selon `docs/DEVELOPMENT_ORDER.md` et leurs specifications; les routes non migrees restent desactivees.
- Migrer les 138 vues PHP restantes vers le frontend statique, puis finaliser le portail patient.
- Preparer les deux depots GitHub et les deux deploys apres choix des serveurs; aucun depot distant, push ou deploiement n'a ete effectue.

## Tests effectues

- Import PostgreSQL complet: reussi sur 59 tables.
- Syntaxe PHP backend: reussie pour tous les fichiers.
- Frontend: aucune connexion PHP ou base detectee dans les fichiers statiques.
- API /api/v1/auth/profile: HTTP 401 JSON valide sans authentification.
- Route API inconnue: HTTP 404 JSON valide.
- Preflight CORS OPTIONS: HTTP 204.
- Premier lot (2026-12-23): syntaxe PHP et JS valides, test `AuthorizationServiceTest.php` reussi, endpoint CSRF HTTP 200, ressource REST non migree HTTP 404; serveur statique frontend et ses fichiers CSS/JS/logo HTTP 200.
- Connexion PostgreSQL verifiee par `SELECT 1`; aucun test de CRUD authentifie n'a ete execute.
- Reorganisation de la racine (2026-12-27): `backend/` contient les ressources partagees du backend; `frontend/` reste statique et independant. Les dumps et donnees locales sont exclus du depot.

## Prochaine phase

1. Configurer l'environnement API PostgreSQL puis valider les parcours authentifies du premier lot.
2. Continuer la migration des modules dans l'ordre officiel, sans exposer de route generique non securisee.
3. Migrer les ecrans restants avant de preparer les deux depots et les deux serveurs.

## Cloture - migration PostgreSQL (2026-12-13)

- Fichiers modifies: `database/postgresql/migrate_live_mysql.php`, `docs/STATUS.md`.
- Base source `sgess` conservee; 4 000 lignes metier ont ete copiees vers la base PostgreSQL `sges`.
- Les comptes correspondent sur les 56 tables importees; les 58 tables et colonnes source sont compatibles avec le schema.
- Les tables `jetons_rafraichissement` et `tentatives_connexion` sont exclues pour ne pas transferer les sessions et etats de limitation.
- Verification: 105 cles etrangeres validees, aucune contrainte non validee, aucun ecart de comptes par table; `verify_integrity.php` reussi.
- Aucune route ni migration de schema applicative ajoutee; le schema PostgreSQL existant a ete utilise.
- Incident restant: l'application n'a pas encore d'identifiants PostgreSQL dans `.env`; la connexion runtime reste a configurer.

## Cloture - identite CHU Novacare (2026-12-14)

- Fichiers modifies: interfaces/layouts, controllers, services PDF/e-mail/assistant, assets SVG/PNG, manifestes, documentation, seeds et snapshots SQL; migration `database/migrations/0142_rename_establishment_chnu_novacare.sql`.
- Nom visible actualise en CHU Novacare dans le portail, espaces, pages de connexion, assistance, reçus, cartes, courriels et documents PDF.
- Nom de l'etablissement id 5 mis a jour en MySQL et PostgreSQL; code interne `CHNU-F` conserve.
- Adresse, telephone, e-mail, responsable, services, horaires, routes, permissions et schema inchanges.
- Verification: pages publiques servies, recherches d'occurrences dans les interfaces, syntaxe PHP, logos, donnees operationnelles et cinq PDF generes/extraits.
- Aucune route ajoutee; migration de donnees uniquement, sans changement de structure.
- Incident restant: le code d'etablissement historique `CHNU-F` est conserve dans les identifiants techniques, sans affichage utilisateur.

## Cloture - nouveau logo CHU Novacare (2026-12-14)

- Fichiers modifies: logos SVG/PNG publics et frontend, icones PWA 192/512, `public/sw.js`, `docs/STATUS.md`.
- Nouveau logo fourni installe dans les emplacements du portail, de l'authentification, des PDF et des copies frontend; les icones PWA reprennent egalement cette identite.
- Le cache du service worker est versionne pour invalider les anciens logos hors ligne.
- Fonctionnalites, design general, routes, services, horaires, coordonnees, schema et permissions inchanges.
- Verification: dimensions/format des images, SVG embarquant un PNG valide, manifestes PWA JSON valides et syntaxe du service worker.
- Routes et migrations de donnees: aucune.
- Incident restant: aucun.

## Cloture - correction de la connexion locale (2026-12-14)

- Fichiers modifies: `app/models/TentativeConnexion.php`, `docs/STATUS.md`; configuration locale `.env` ignoree par Git.
- Connexion PostgreSQL configuree avec un role applicatif dedie aux operations de lecture/ecriture requises; secrets JWT et chiffrement generes localement et fichier `.env` protege.
- Correction d'une erreur de syntaxe PHP dans la requete de comptage des tentatives recentes, qui provoquait une reponse HTTP 500 lors de la connexion.
- Verification: syntaxe PHP valide, acces PostgreSQL depuis le compte web, aller-retour JWT et chiffrement valides; connexion du compte de demonstration avec redirection vers `/tickets` (HTTP 200).
- Routes, schema, permissions applicatives, fonctionnalites et migrations: inchanges.
- Incident restant lie a cette connexion: aucun.
- Prochaine phase: tests CRUD autorises sur les donnees migrees.

## Cloture - separation des dossiers frontend/backend (2026-12-22)

- Fichiers et dossiers de l'application MVC deplaces vers `backend/legacy/`; ses fichiers publics et prototypes HTML sont sous `frontend/`; le simulateur DPU est sous `backend/public/`.
- Autoload Composer, chemins de configuration, stockage, assets, migrations et tache planifiee adaptes a la nouvelle structure.
- Rewrites Apache ajustes pour conserver les URLs historiques, les anciens liens `/public/`, les assets et les routes API imbriquees; `docs/`, `database/`, `config/`, `storage/` et `vendor/` restent a la racine.
- Fonctionnalites conservees: application MVC, frontend statique, API REST et compatibilite des URLs.
- Migrations et nouvelles routes metier: aucune.
- Verification: validation Composer et autoload, syntaxe PHP, JSON du manifeste PWA, site et URL historiques HTTP 200, API profil HTTP 401 sans authentification et route inconnue HTTP 404.
- Incident restant: le simulateur DPU renvoie HTTP 500 tant que la cle publique de demonstration n'est pas installee dans `storage/keys/`.
- Prochaine phase: tests CRUD autorises sur les donnees migrees.

## Cloture - premier lot frontend/API (2026-12-23)

- Connexion du personnel et listes paginees des etablissements, utilisateurs et patients ajoutees au frontend statique.
- API de ces trois ressources limitee par RBAC et etablissement; projections sans empreintes de mots de passe, secrets 2FA ni details medicaux; patients d'un medecin limites aux referes et consultations qui lui sont associes.
- Cookies d'authentification, rotation transactionnelle des refresh tokens, bootstrap CSRF multi-onglet, profil et permissions mis en place. Les modules non migres renvoient 404 et restent bloques.
- Documentation API, securite, UI, deploiement frontend/backend et statut mise a jour.
- Verification: lint PHP/JS, test RBAC, endpoint CSRF HTTP 200, ressource non migree HTTP 404, assets statiques HTTP 200.
- Validation CRUD authentifiee indisponible faute de `backend/.env`; les 138 vues PHP, le portail patient et les depots/deploiements distincts restent a terminer.

## Cloture - racine limitee a backend et frontend (2026-12-27)

- Documentation, migrations, configuration, stockage, dependances Composer et fichiers du workspace ont ete regroupes sous `backend/`; les fichiers statiques et regles propres au frontend restent sous `frontend/`.
- Le dump SQL historique et le fichier de cookies locaux ont ete deplaces sous `backend/database/legacy/` et `backend/storage/private/`; le dump et les donnees locales sont ignores par Git.
- Chemins de bootstrap, config, migrations, logs, dependances et tache planifiee adaptes au nouvel emplacement. `SGES_ROOT` reste la racine commune pour les references historiques frontend/backend.
- Verification: racine avec exactement deux dossiers, Composer valide et autoload optimise, syntaxe PHP, test RBAC, connexion PostgreSQL, CSRF HTTP 200, profil HTTP 401, module non migre HTTP 404, assets statiques HTTP 200 et accueil MVC HTTP 200.
- Aucun depot distant ni deploiement n'a ete cree.
