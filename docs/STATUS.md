# Statut SGES

Derniere mise a jour: 2026-12-31

## Connexion unique patient et personnel (2026-12-31)

- Le site public et la page de connexion utilisent un seul libelle « Se connecter » et un seul formulaire e-mail/mot de passe. Le formulaire est affiche avant tout appel API; le serveur reconnait le realm depuis le compte et affiche le profil correspondant apres authentification.
- L'API emet des jetons patient distincts, conserve leurs jetons de rafraichissement dans `jetons_rafraichissement_patients` et refuse les jetons patient sur les routes CRUD reservees au personnel. Les cookies ne sont emis qu'apres l'enregistrement du jeton de session.
- Fichiers modifies: `frontend/index.html`, `frontend/connexion.html`, `frontend/js/portal.js`, `frontend/css/portal.css`, `backend/app/controllers/AuthController.php`, `backend/app/middlewares/JwtAuthMiddleware.php`, `backend/migrations/postgresql/0001_initial_schema.sql`, `backend/migrations/postgresql/0002_patient_refresh_tokens.sql`, `backend/migrations/postgresql/README.md`, `backend/docs/UI_UX_SPECIFICATIONS.md`, `backend/docs/API_SPEC.md`, `backend/docs/SECURITY.md`, `backend/docs/DATABASE_SCHEMA.md` et ce statut.
- Aucune route API n'a ete ajoutee. La migration `0002_patient_refresh_tokens.sql` est requise uniquement pour un schema PostgreSQL deja initialise; le bootstrap `0001_initial_schema.sql` la contient deja.
- Verification locale: bootstrap PostgreSQL applique a une base de test neuve (60 tables, table de refresh patient presente); comptes patient/personnel synthetiques: login et profil 200, renouvellement et deconnexion patient 200, acces patient au CRUD du personnel 403, profil apres deconnexion 401. Preflight Netlify 204 avec credentials, origine non autorisee 403; cookies de configuration production `Secure; SameSite=None`.
- Verification frontend: build Netlify execute dans une copie isolee avec l'origine Render directe; assets et scripts presents. Chrome headless confirme qu'un unique formulaire patient/personnel reste visible et que l'erreur backend reste dans ce formulaire quand l'hote API est inaccessible. Aucun proxy Netlify ajoute.
- Configuration a conserver sur Netlify: `SGES_API_URL=https://sges-backend-bkqp.onrender.com`. Sur Render: autoriser uniquement `https://novacare-s.netlify.app` dans `CORS_ALLOWED_ORIGINS`, avec `APP_ENV=production` et `COOKIE_SAMESITE=None`. Configuration de production non modifiee a distance et aucun deploiement execute.
- Limite restante: l'espace patient Netlify montre le profil valide par l'API, mais les rendez-vous, paiements, consultations et resultats ne sont pas encore exposes par l'API statique. Le test utilise des comptes de test locaux; l'authentification de production depend du schema et de comptes existants sur Render.

## Etat

- Accueil public Netlify autonome: contenu institutionnel, navigation, logo et slider statiques; aucune requete API n'est necessaire au rendu.
- Les cinq images originales du slider etaient deja dans `frontend/images/` (identiques a `frontend/public/assets/images/`); elles restent servies directement depuis Netlify.
- Le formulaire unique patient/personnel s'affiche avant les appels API; les erreurs reseau/CORS sont visibles dans le formulaire et les requetes expirent apres 15 secondes.
- L'utilisateur confirme que la base PostgreSQL Render cible est neuve et vide; un bootstrap PostgreSQL schema-only a ete prepare mais n'a pas ete applique.
- Architecture actuelle: frontend statique sous `frontend/`, API REST sous `backend/`, MVC historique sous `backend/legacy/`.
- Racine du workspace: seuls `backend/` et `frontend/`; documentation, migrations, configuration, stockage et dependances regroupes dans `backend/`.
- Base cible: PostgreSQL.
- Separation cible: deux depots GitHub et deux serveurs independants; non deployes et non crees.
- Premier lot frontend/API termine pour etablissements, utilisateurs et patients.
- Base MySQL originale: conservee jusqu'a validation complete.
- Base PostgreSQL locale `sges` migree depuis la base MySQL active `sgess`; la source est conservee.
- Les dossiers `frontend/` et `backend/` sont crees; le MVC historique reste a migrer.

## Diagnostic et correction - accueil statique et routes directes (2026-12-31)

- Le message d'indisponibilite etait du HTML statique dans `frontend/index.html`, pas un etat conditionnel. La racine Netlify sert maintenant une page institutionnelle statique; CSS, JavaScript, logo et les cinq images originales du slider sont construits depuis `frontend/`. Aucun appel API n'est fait au chargement de l'accueil.
- L'URL exacte qui renvoie « Route introuvable » est `GET /` (et egalement `GET /api/v1`): l'API n'a pas d'index a ces chemins. Ce 404 est attendu et n'est pas appele par le frontend. Les endpoints valides sont sous `/api/v1/...`; `GET /api/v1/auth/csrf` renvoie 200 en production et `/api/v1/auth/profile` renvoie 401 sans session.
- Le frontend configure l'origine Render sans suffixe `/api`; `SgesApi` ajoute lui-meme `/api/v1/...`. `netlify.toml` n'a aucune regle de proxy ou de redirection API, et aucun fichier `_redirects` n'existe.
- Le test de production a aussi revele que le deploiement Render actuel n'inclut pas les derniers correctifs: `/api/v1/patients` renvoie encore un fatal PHP HTML avec HTTP 200. Les handlers CRUD omettaient leur argument ressource; `backend/routes/api.php` injecte maintenant explicitement la ressource et l'identifiant. Les erreurs non gerees de l'API sont journalisees et renvoyees en JSON generique HTTP 500, sans trace.
- Les erreurs reseau du navigateur sont traitees localement et les appels API expirent apres 15 secondes. Le formulaire de connexion est rendu avant le controle asynchrone de session.
- CORS production confirme: OPTIONS depuis `https://novacare-s.netlify.app` = 204 avec origin exact, credentials, Authorization, Content-Type, X-CSRF-Token et GET/POST/PUT/PATCH/DELETE/OPTIONS; origine non autorisee = 403. La configuration CORS existante suffisait; aucun wildcard ajoute.
- Fichiers modifies: `frontend/index.html`, `frontend/js/public.js`, `frontend/css/portail.css`, `frontend/js/api.js`, `frontend/js/portal.js`, `frontend/README.md`, `backend/routes/api.php`, `backend/public/index.php`, `backend/migrations/postgresql/0001_initial_schema.sql`, `backend/migrations/postgresql/README.md`, `docs/API_SPEC.md`, `docs/DATABASE_SCHEMA.md`, `docs/SECURITY.md`, `docs/UI_UX_SPECIFICATIONS.md` et ce statut.
- Fonctionnalites conservees: contenu public, services, navigation, images et controles du slider; connexion du personnel et CRUD deja exposes restent directs vers l'API. Aucun changement de donnees ou route ajoutee; le bootstrap schema-only n'a pas ete execute en production.
- Verification locale: build Netlify avec l'origine Render; scripts JS et PHP lintes; `AuthorizationServiceTest.php`; `git diff --check`; tests locaux des routes auth et CRUD non authentifiees (401 attendus, POST login vide 422, CSRF 200, OPTIONS 204); bootstrap applique avec succes a une base locale vide (59 tables, `utilisateurs` present, 0 ligne dans `utilisateurs` et `roles`); aucun import de donnees ni ecriture metier.
- Verification navigateur avec l'API locale arretee: accueil et connexion continuent de s'afficher; les cinq images chargent; le slider avance automatiquement et le bouton suivant fonctionne; aucune requete API ne part de l'accueil. Les mesures Chrome a 1366, 768, 390 et 320 px ne montrent pas de debordement horizontal. Une requete backend bloquee laisse le formulaire de connexion visible avec l'erreur dans le formulaire.
- Incident de production restant: l'utilisateur confirme que la base Render cible est neuve et vide; l'absence de `utilisateurs` vient donc du schema non initialise. Les migrations historiques `database/migrations/*.sql` sont MySQL; le dump PostgreSQL existant contient des lignes et n'a pas ete importe. Un bootstrap PostgreSQL schema-only sans donnees a ete prepare; verifier la version serveur Render et l'executer uniquement sur cette base vide, puis provisionner les roles/permissions et un premier compte de personnel de facon securisee.
- L'authentification patient et l'affichage d'un profil minimal sont disponibles dans le frontend statique; les rendez-vous, paiements, consultations et resultats ne sont pas encore migres vers l'API. La base Render vide ne contient pas encore de comptes de production; les connexions production et le CRUD authentifie n'ont pas ete testes.
- Les changements sont locaux et non deployes. Aucun acces de gestion ou d'ecriture en production n'a ete effectue. Prochaine phase: verifier la version PostgreSQL Render, appliquer le bootstrap sur la base confirmee vide, configurer les donnees de reference et un compte initial, publier les deux depots, puis retester les endpoints et sessions sur le domaine Netlify.

## Correction - echec du build Render (2026-12-30)

- Le journal complet confirme que Composer echouait en extrayant les distributions ZIP: l'image n'avait ni l'extension PHP `zip`, ni les commandes `unzip`/`7z`.
- Le paquet systeme `unzip` est ajoute au Dockerfile afin de permettre a Composer d'extraire les dependances, sans ajouter d'extension PHP inutile au runtime.
- Fichiers modifies: `backend/Dockerfile` et ce statut. Fonctionnalites conservees; aucune route ni migration ajoutee.
- Verification: manifestes Composer valides, installation reelle des dependances avec les options du Dockerfile reussie localement sous PHP 8.4, `git diff --check` reussi. Aucun manifeste Composer n'a ete modifie.
- Verification restante: construire et redeployer l'image sur Render; Docker n'est pas installe dans cet environnement.
- Prochaine phase: relancer le deploy Render et verifier l'etat HTTP du portail et de l'API.

## Correction - proxy transparent Netlify (2026-12-30)

- L'accueil Netlify redirigeait le navigateur vers l'URL Render. Le JavaScript de redirection et sa configuration de build sont retires.
- Netlify relaie maintenant `/` au portail PHP `/frontend/?portal=1`, `/frontend/...` aux routes MVC, `/api/...` a l'API REST, et les anciens chemins `/frontend/assets/...` aux assets statiques. Les appels API du navigateur utilisent l'origine Netlify; l'adresse Render n'est pas incluse dans le bundle frontend.
- Le portail PHP existant continue de produire ses pages; aucune migration complete en SPA ni endpoint API n'est ajoute. Fonctionnalites preservees; migrations de base: aucune.
- Fichiers modifies: `frontend/netlify.toml`, `frontend/netlify-build.mjs`, `frontend/assets-config.js`, `frontend/index.html`, suppression de `frontend/js/home.js` et `frontend/portal-config.js`, `frontend/README.md`, `backend/docs/UI_UX_SPECIFICATIONS.md`, `backend/docs/API_SPEC.md`, `backend/docs/SECURITY.md`, `backend/README.md` et ce statut.
- Verification: build frontend sans variable d'URL portail, syntaxe JS, base API verifiee sur l'origine Netlify, routes de proxy verifiees, bundle sans URL Render, `git diff --check`.
- Incident restant: la configuration n'est pas publiee. Le depot frontend doit etre pousse et redeploye sur Netlify; le code PHP/API Render n'a pas change. Les mises a jour documentaires backend sont a publier avec ce depot.
- Prochaine phase: redeployer Netlify, confirmer `FRONTEND_URL`, `SGES_FRONTEND_STATIC_URL` et `CORS_ALLOWED_ORIGINS` cote Render, puis verifier la navigation, les assets, les cookies de session et les appels API sur l'origine Netlify.

## Diagnostic - erreur connexion Google sur Netlify (2026-12-31)

- Le site public et son formulaire s'affichent via le proxy Netlify. Le formulaire poste vers `/frontend/connexion/google`; une requete sans jeton CSRF est rejetee en 403, confirmant que la route PHP est atteinte.
- Le navigateur a ensuite observe un POST avec un jeton CSRF valide retournant HTTP 500. Le proxy transmet la reponse (`x-render-origin-server: Apache`); la cause est cote application PHP et ne peut pas etre determinee a partir des seuls en-tetes.
- `ErrorHandler` enregistre le detail des exceptions dans `backend/storage/logs/app.log` et les erreurs PDO de connexion dans `backend/storage/logs/database.log`, pas dans la sortie standard; les Runtime Logs Render peuvent donc ne rien montrer.
- Aucune connexion ni creation de compte de test n'a ete rejouee. Aucune modification du flux Google ou des donnees patient.
- Incident restant: lire l'exception horodatee dans Render Shell avant tout correctif du flux d'authentification.
- Prochaine phase: extraire uniquement le type/code d'erreur et le fichier:ligne des journaux, sans partager les cookies, jetons CSRF, courriels ou donnees patient, puis corriger et retester.

## Architecture directe Netlify -> API (2026-12-31)

- Selon le choix de l'utilisateur, toutes les regles proxy/rewrite Netlify vers Render sont retirees; aucun fichier `_redirects` ni fallback SPA n'existait a conserver.
- Le build Netlify exige `SGES_API_URL`, valide une origine HTTPS sans chemin ni secret, et genere `api-config.js`. `SgesApi` vise directement cette origine et ajoute les chemins existants `/api/v1/...`; aucun fallback relatif ou localhost en production.
- Le middleware CORS du backend n'autorise que les origines exactes configurees; les credentials et en-tetes CORS sont emis pour une origine autorisee, le preflight OPTIONS refuse les origines non autorisees. `.env.example` contient uniquement des origines localhost de developpement.
- Configuration de production a appliquer manuellement: Netlify `SGES_API_URL=https://sges-backend-bkqp.onrender.com`; Render `CORS_ALLOWED_ORIGINS=https://novacare-s.netlify.app`, `APP_ENV=production`, `COOKIE_SAMESITE=None`.
- Fichiers modifies: `frontend/netlify.toml`, `frontend/netlify-build.mjs`, `frontend/api-config.js`, `frontend/assets-config.js`, `frontend/index.html`, `frontend/connexion.html`, `frontend/README.md`, `backend/app/middlewares/CorsMiddleware.php`, `backend/.env.example`, `backend/README.md`, `backend/docs/API_SPEC.md`, `backend/docs/SECURITY.md`, `backend/docs/UI_UX_SPECIFICATIONS.md` et ce statut.
- Fonctionnalites API conservees; routes et migrations ajoutees: aucune. L'authentification existante utilise des cookies HttpOnly/CSRF; la prise en charge des cookies tiers varie selon le navigateur.
- Limitation fonctionnelle acceptee temporairement: le portail public MVC patient (accueil, Google/patients, rendez-vous, paiements et examens) n'est pas migre vers l'API; il ne sera plus servi par Netlify apres suppression du proxy. L'API disponible couvre authentification du personnel et CRUD autorises des etablissements, utilisateurs et patients.
- Verification: build frontend avec URL API HTTPS valide; build refuse si `SGES_API_URL` manque; syntaxe JS/PHP; configuration generee utilise directement l'origine Render; audit confirme aucune regle Netlify proxy/rewrite ni fichier `_redirects`; serveur PHP local confirme OPTIONS 204 et ACAO/credentials pour Netlify, OPTIONS 403 pour origine non autorisee; `AuthorizationServiceTest.php`; `git diff --check`.
- Etat production observe avant deploiement de ces changements: le preflight Render renvoie les methodes/credentials mais aucun `Access-Control-Allow-Origin`; `GET /api/v1/auth/csrf` emet encore `SameSite=Lax`. Les variables Render et le middleware modifie ne sont donc pas encore actifs.
- Incident restant: aucun test de navigateur post-deploiement, connexion, deconnexion, renouvellement cross-site ou CRUD authentifie n'a ete effectue. L'API n'expose que les CRUD etablissements, utilisateurs et patients; aucun formulaire de connexion ou parcours complet patient n'est encore migre vers le frontend statique.
- Prochaine phase: pousser les deux depots, configurer les variables de production indiquees, redeployer, puis valider les cookies sur navigateurs cibles; migrer ensuite les modules patient manquants avant de restaurer le portail public.

## Identite visuelle - nouveau logo (2026-12-29)

- Le nouveau logo CHU Novacare fourni par l'utilisateur remplace les anciennes variantes dans les interfaces publiques et de connexion, les barres laterales, les favicons, les recus et les documents PDF.
- Les icones PWA / application utilisent le symbole du nouveau logo; le cache du service worker est versionne en `v5` pour forcer le renouvellement des assets.
- Les copies PNG/SVG conservees dans les chemins frontend historiques et actifs sont synchronisees.
- Verification: fichiers image valides et dimensions controlees, copie byte-identique entre chemins, manifestes PWA JSON valides, service worker et pages HTTP servent les nouveaux logos.

## Correction profil patient (2026-12-29)

- `/frontend/espace/profil` ne renvoie plus une erreur 500 si les donnees chiffrees d'allergies sont illisibles; l'incident est journalise sans valeur medicale.
- L'interface signale explicitement que les allergies sont indisponibles, sans afficher « Aucune connue », et demande un choix Annuler / Corriger / Continuer avant d'ouvrir le reste du profil.
- Aucune route, migration ou modification de donnees ajoutee; informations patient et cartes conservees.
- Verification: profil avec session patient de test et donnees chiffrees illisibles HTTP 200, alerte et confirmation presentes, libelle trompeur absent; lint PHP et `git diff --check`.
- Investigation de recuperation en lecture seule: les 58 enregistrements de la source MySQL conservee sont egalement chiffres; aucun de ses 116 champs non vides n'est dechiffre par la cle chargee. Aucun ancien secret n'est present dans les fichiers du projet.
- Incident restant: retrouver/restaurer la cle `APP_ENCRYPTION_KEY` d'origine depuis la sauvegarde serveur est necessaire pour relire ces valeurs; ne pas generer une nouvelle cle pour remplacer l'ancienne. Aucune donnee n'a ete modifiee.

## Correctifs portail (2026-12-29)

- `/frontend/` redirige sans ecran intermediaire visible; le bouton « Ouvrir le site » est retire. Une erreur reste affichee si l'URL configuree est invalide ou absente.
- `?portal=1` force l'accueil public meme avec une session personnel, sans boucle vers le dashboard.
- Les etats des jetons de rafraichissement utilisent `0/1`, conformes au type PostgreSQL `SMALLINT`, pour la deconnexion, la revocation et le renouvellement.
- Le dossier `backend/storage/logs` est accessible en ecriture au groupe `www-data`; les exceptions applicatives sont maintenant journalisees.
- Verification: POST deconnexion avec session de test HTTP 302; requetes de jetons et audit executees puis annulees dans une transaction PostgreSQL; accueil `portal=1` avec session personnel HTTP 200; routes publiques, lint PHP/JS et `git diff --check`.
- Le rendu du profil avec une session patient reelle n'a pas ete rejoue; les requetes de profil precedemment corrigees sont conservees.

## Correction - connexion du personnel et dashboard urgentiste (2026-12-29)

- Le tableau de bord personnel est maintenant accessible par `/frontend/dashboard`; la racine `/frontend/` reste l'accueil public. Apres authentification, le personnel est redirige vers ce tableau de bord; le role `samu` conserve sa redirection vers sa situation des urgences.
- Les liens Dashboard, logo et fil d'Ariane du layout interne pointent vers le tableau de bord.
- Une tentative de connexion dont le jeton CSRF est invalide reste bloquee, mais revient a la modale avec un message de session expiree au lieu de la page generique « Acces refuse ».
- Fichiers modifies: `legacy/app/controllers/AuthController.php`, `legacy/app/controllers/HomeController.php`, `legacy/routes/web.php`, `legacy/app/views/layouts/main.php`, `docs/UI_UX_SPECIFICATIONS.md`, `docs/SECURITY.md` et ce statut.
- Fonctionnalites conservees: accueil public, separation des sessions patient/personnel, validation CSRF, autorisations RBAC et tableau de bord urgentiste; route ajoutee: `GET /dashboard`; migration de base: aucune.
- Verification: lint PHP des quatre fichiers modifies, test `AuthorizationServiceTest.php`, `git diff --check`, POST avec CSRF invalide ramene vers la modale avec message, POST avec CSRF valide suit le flux de validation, `/dashboard` non authentifie redirige vers la connexion.
- Le 500 sur `/dashboard` venait de `FIELD()`, fonction MySQL encore utilisee par le tri de la salle d'attente et de la file des urgences; ces deux tris utilisent maintenant `CASE`, compatible PostgreSQL, sans changer l'ordre des priorites.
- Fichiers de requetes modifies: `legacy/app/models/RendezVous.php` et `legacy/app/models/PassageUrgence.php`; aucune route ni migration ajoutee.
- Verification complementaire: lint des deux modeles, requetes de salle d'attente et de file active executees sur PostgreSQL sans afficher de donnees patient, tableau de bord et cockpit des urgences rendus avec une session urgentiste synthetique.
- Incident restant: le parcours avec le vrai compte urgentiste n'a pas ete rejoue. La cle `APP_ENCRYPTION_KEY` actuellement configuree ne dechiffre pas les anciennes allergies; retrouver la cle historique dans une sauvegarde reste necessaire. Ne pas la remplacer par une nouvelle cle et ne pas la partager dans le chat.
- Prochaine phase: tester `/frontend/dashboard` avec le compte urgentiste; restaurer localement la cle historique depuis une sauvegarde securisee.

## Correction - texte coupe dans le tableau des urgences (2026-12-29)

- Le tableau de la file des urgences avait sept colonnes compressees dans la largeur disponible, coupant les noms et les libelles caractere par caractere.
- Une largeur minimale et des largeurs de colonnes lisibles sont appliquees au tableau sur grand ecran; le conteneur garde son defilement horizontal interne. Sous 992 px, le tableau garde sa presentation en cartes et annule la largeur minimale.
- Fichiers modifies: `frontend/public/assets/css/app.css`, `backend/docs/UI_UX_SPECIFICATIONS.md` et ce statut.
- Fonctionnalites conservees: recherche, filtre de statut, tri, actions d'urgence et presentation responsive; routes et migrations ajoutees: aucune.
- Verification: Chrome headless avec donnees fictives a 1366 px confirme la largeur de colonne, le defilement du tableau seul et l'absence de defilement horizontal de page; a 390 px confirme le rendu en cartes sans debordement; lint PHP et `git diff --check`.
- Incident restant: aucun connu.
- Prochaine phase: recharger `/frontend/dashboard` avec un rafraichissement complet.

## Correction - erreurs PostgreSQL sur plusieurs pages (2026-12-29)

- L'ecran « Operations effectuees » renvoyait une erreur car son filtre de mois comparait un `TIMESTAMPTZ` avec du texte concatene; la periode utilise maintenant `date_trunc` et des bornes temporelles.
- Audit des requetes applicatives: fonctions MySQL restantes corrigees dans les listes d'examens et pre-alertes (`FIELD`), ainsi que dans le check-in rendez-vous (`IF`). Aucun autre motif MySQL recherche n'est reste sous les dossiers de code applicatif.
- Fichiers modifies: `legacy/app/models/PlanningOperatoire.php`, `legacy/app/models/Examen.php`, `legacy/app/models/PreAlerteUrgence.php`, `legacy/app/models/RendezVous.php` et ce statut.
- Fonctionnalites conservees: ordre des priorites, filtre mensuel, resultats et actions existants; routes et migrations ajoutees: aucune.
- Verification: requetes PostgreSQL operations, pre-alertes et examens executees; requete de check-in executee dans une transaction annulee; vues bloc (planning et operations effectuees) rendues avec role de test autorise; toutes les recherches de fonctions MySQL ciblees sont sans resultat; lint syntaxique des 305 fichiers PHP applicatifs, test d'autorisation et connexion PostgreSQL.
- Incident restant: aucune erreur PostgreSQL recente reproduite sur ces parcours; la revue automatique n'equivaut pas a un parcours manuel authentifie de chaque ecran.
- Prochaine phase: recharger les pages du bloc et continuer la validation fonctionnelle par module.

## Correction - configuration du portail sur Netlify (2026-12-30)

- La page `novacare-s.netlify.app` affichait le message « l'adresse du portail n'est pas configuree »: les variables d'environnement Netlify ne sont pas exposees automatiquement au JavaScript du navigateur.
- Ajout de `netlify.toml` et d'un script Node de build qui genere `dist/portal-config.js` depuis `SGES_PATIENT_PORTAL_URL`; le build echoue explicitement si l'URL HTTPS publique du portail PHP manque ou est invalide. Netlify publie maintenant `dist`.
- L'accueil charge la configuration generee avant son bootstrap; detection automatique locale conservee. README frontend et specification UI/UX documentent la variable a definir dans Netlify.
- Fichiers modifies: `frontend/netlify.toml`, `frontend/netlify-build.mjs`, `frontend/portal-config.js`, `frontend/index.html`, `frontend/.gitignore`, `frontend/README.md`, `backend/docs/UI_UX_SPECIFICATIONS.md` et ce statut.
- Fonctionnalites conservees: accueil et redirection vers le portail PHP avec `portal=1`, URLs locales detectees automatiquement; routes et migrations ajoutees: aucune.
- Verification: build bloque avec message explicite sans variable; build valide avec URL HTTPS fictive, bundle statique complet et redirection navigateur simulee; syntaxe JavaScript et `git diff --check`.
- L'URL Render fournie (`https://sges-backend-bkqp.onrender.com`) correspond au deploiement API: son image a `backend/public/` comme racine et ne sert pas les routes MVC historiques `/frontend/...`. Elle ne peut donc pas etre utilisee comme cible `SGES_PATIENT_PORTAL_URL`.
- Incident restant: il faut soit deployer le portail PHP historique sur Render, soit fournir l'URL HTTPS d'un portail PHP deja deploye. Aucun acces Netlify ni authentification GitHub n'est configure dans cet environnement; le site distant n'a pas ete publie.
- Prochaine phase: confirmer ou fournir l'URL du portail PHP avant de configurer Netlify et relancer le deploy.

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

## Correction - connexion frontend locale (2026-12-27)

- URL de l'API locale detectee automatiquement lorsque le frontend est servi sous `/frontend/`; l'URL de production reste configurable par `SGES_API_URL`.
- Regle Apache ajoutee sous `backend/public/` pour router les chemins API vers le front controller.
- Verification Apache locale: frontend HTTP 200 et amorcage CSRF HTTP 200 via `/sgess/backend/public/api/v1/auth/csrf`; detection JS de l'URL verifiee pour `/sges/frontend/`.

## Cloture - accueil public frontend (2026-12-27)

- `frontend/index.html` devient l'accueil statique CHU Novacare; la connexion du personnel reste disponible dans `frontend/connexion.html`.
- Ajout des sections services, parcours patient, acces/horaires/urgences et liens vers inscription, rendez-vous et ticket de consultation. Les statistiques non verifiees de l'ancien accueil ne sont pas reprises.
- URL du portail patient configurable par `SGES_PATIENT_PORTAL_URL`, avec detection locale; le front controller historique accepte aussi son chemin direct sous `frontend/public`.
- Fonctionnalites conservees: API frontend et portail MVC historique. Routes metier et migrations: aucune ajoutee.
- Verification: syntaxes PHP/JavaScript valides; accueil, connexion, inscription, CSS/JS et amorcage CSRF HTTP 200; route patient protegee redirige vers la connexion (HTTP 302); destinations locales et surcharge de production verifiees.
- Incident restant: le portail historique est distinct du site statique; `SGES_PATIENT_PORTAL_URL` doit pointer vers son hote en production. Les paiements et Google restent soumis aux integrations configurees cote portail.
- Prochaine phase: configurer les URLs de production puis deployer les deux sites selon leurs hebergements respectifs.

## Cloture - conteneur Docker backend (2026-12-27)

- Ajout de `backend/Dockerfile` pour PHP 8.2/Apache, avec PDO PostgreSQL, GD, mbstring, OPcache et `backend/public/` comme racine web.
- Ajout de `.dockerignore` pour exclure les secrets, dependances locales, stockage et dumps; README complete avec les commandes de build/lancement et la configuration runtime.
- Fonctionnalites conservees: API REST et ses routes; migrations et routes ajoutees: aucune, aucune migration automatique au demarrage.
- Verification: Composer valide et exigences PHP sans-dev satisfaites; moteur Docker/Podman absent, image non construite localement.
- Incident restant: build et test HTTP du conteneur a effectuer sur un hote equipe de Docker; l'adresse PostgreSQL doit etre accessible depuis le conteneur.
- Prochaine phase: construire l'image, la tester avec les variables de production puis la deployer.

## Correction - entree frontend publique (2026-12-27)

- `frontend/public/` redirige maintenant vers l'accueil statique `frontend/`, meme si une session personnel est active.
- Les routes historiques explicites de connexion et d'inscription restent accessibles; aucune route metier ni migration ajoutee.
- Verification: front controller PHP valide; URL publique HTTP 302 vers l'accueil, destination HTTP 200; connexion/inscription HTTP 200.
- Incident restant: le dashboard urgentiste historique n'a pas ete diagnostique ni corrige; son URL racine est remplacee par l'accueil public.
- Prochaine phase: utiliser `frontend/` comme page d'accueil et ouvrir les parcours patients via ses liens.

## Correction - listes de traitements PostgreSQL (2026-12-27)

- Remplacement de `FIELD()` (fonction MySQL absente de PostgreSQL) par des expressions `CASE` pour l'ordre des traitements et de leurs actes.
- RBAC, filtres, ordre metier et parcours existants conserves; routes et migrations ajoutees: aucune.
- Verification: syntaxe PHP valide; les deux requetes de liste s'executent sur PostgreSQL pour un perimetre de test vide.
- Incident restant: le rendu depuis la session urgentiste du navigateur n'a pas pu etre rejoue ici.
- Prochaine phase: recharger `/traitements` avec le compte concerne; si l'erreur subsiste, examiner la trace applicative sans exposer de donnees patient.

## Correction - deconnexion (2026-12-27)

- La deconnexion MVC detruit maintenant la session PHP et expire le cookie de session ainsi que les cookies JWT/CSRF du frontend API; la verification CSRF et la revocation des jetons restent actives.
- Verification: syntaxe PHP valide; POST de deconnexion avec CSRF valide redirige et expire `PHPSESSID`, `sges_access`, `sges_refresh` et `sges_csrf`.
- Routes et migrations ajoutees: aucune.
- Incident restant: le POST n'a pas ete rejoue depuis la session authentifiee du navigateur.
- Prochaine phase: verifier la deconnexion depuis le menu du compte.

## Correction - restauration de l'accueil d'origine (2026-12-27)

- La page d'accueil statique de substitution est retiree. `/frontend/` redirige vers l'accueil public PHP original (`AccueilController`, layout public), avec son diaporama d'images, ses services et sa modale patient/personnel.
- `frontend/public/.htaccess` selectionne le front controller PHP; le parametre `portal=1` permet de rendre l'accueil d'origine sans boucle vers le point d'entree statique. Le hash de connexion et les erreurs sont transmis pour ouvrir la modale existante.
- Le formulaire PHP reste sur son origine et garde le CSRF de session; les vues temporaires d'integration en iframe ont ete retirees. Aucun endpoint API ni migration ajoute.
- Documentation UI, securite, backend et frontend actualisee.
- Verification: syntaxes PHP/JS; entree frontend et accueil PHP HTTP 200; presence de la modale et du hero original; les cinq images du diaporama HTTP 200; racine publique sans parametre redirige vers `/frontend/`; route de connexion revient a l'entree avec `#connexion`.
- Incident restant: l'accueil visuel d'origine depend du portail MVC et de ses assets PHP. `SGES_PATIENT_PORTAL_URL` doit pointer vers ce portail sur le serveur backend; une connexion valide n'a pas ete rejouee.
- Prochaine phase: tester le parcours utilisateur sur les deux origines de deploiement, puis migrer l'accueil en statique seulement si l'independance totale du frontend est requise.

## Correction - fil de discussion de l'assistant coupe (2026-12-27)

- Le selecteur CSS `.assistant` correspondait a la fois au widget et aux messages de l'assistant, positionnant chaque reponse en fixe et la faisant passer sous la saisie. Le widget est maintenant cible par son id `#assistant`.
- La fenetre utilise une colonne flex: en-tete et saisie restent dans le flux, tandis que le fil occupe l'espace restant et defile sans chevauchement.
- Fichiers modifies: copies de `portail.css` (source et assets servis), `assistant-widget.php`, `UI_UX_SPECIFICATIONS.md` et ce statut.
- Fonctionnalites conservees: ouverture via le hub, suggestions, envoi des questions, defilement du fil; aucune route ni migration ajoutee.
- Verification: page ouverte dans Chrome headless aux tailles desktop 1366x685 et mobile 390x660/430; messages sans position fixe, champ de saisie dans la fenetre et aucune superposition; lint PHP et `git diff --check` valides.
- Incident restant: aucun sur l'instance locale; le deploiement n'a pas ete effectue.
- Prochaine phase: recharger l'accueil avec un rafraichissement complet pour invalider l'ancienne feuille CSS en cache.

## Correction - adresse du portail public (2026-12-27)

- Mention « Fann Résidence » retiree de l'adresse affichee dans la section Accès & horaires et le pied de page; rue, boite postale, Dakar et Sénégal conserves.
- Fichiers modifies: vues `accueil/index.php`, `layouts/public.php` et ce statut.
- Fonctionnalites conservees; routes et migrations ajoutees: aucune.
- Verification: lint PHP des deux vues; rendu local confirme la nouvelle adresse et ne contient plus l'ancienne mention; `git diff --check` valide.
- Incident restant: aucun.
- Prochaine phase: aucune action requise.

## Correction - erreur a l'ouverture du paiement rendez-vous (2026-12-27)

- Cause: la requete PostgreSQL du modele `RessourcePlanifiable` comparait `r.type` a `"professionnel"`; PostgreSQL interprete ces doubles guillemets comme un identifiant de colonne et renvoyait une exception au chargement de la page de paiement.
- Correction: `find()` et `listerPourEtablissement()` utilisent maintenant un parametre PDO `:type` pour la valeur `professionnel`.
- Fichier modifie: `legacy/app/models/RessourcePlanifiable.php`; parcours de paiement conserve; routes, schema et migrations: inchanges.
- Verification: lint PHP; requetes PostgreSQL de recherche de ressource et de liste par etablissement executees avec succes; `git diff --check` valide.
- Incident restant: le parcours complet n'a pas ete rejoue depuis une session patient authentifiee.
- Prochaine phase: recharger `/espace/rendez-vous/60/paiement` et poursuivre le paiement.

## Correction - profil patient et URL frontend publique (2026-12-27)

- Cause du 500 sur le profil: `Allergie::listerPourPatient()` utilisait `"critique"` comme identifiant PostgreSQL; le tri utilise maintenant un parametre PDO.
- Les URL visibles et liens internes du portail utilisent maintenant `/frontend/...`; le `.htaccess` racine route les pages MVC et les assets PHP, et les anciens chemins `/frontend/public/...` redirigent vers l'URL propre.
- Detection locale du portail, fallback `FRONTEND_URL` et documentation frontend/backend/UI actualises.
- Fichiers modifies: modele `Allergie`, `frontend/.htaccess`, `assets-config.js`, `public/index.php`, `AuthController`, README frontend/backend, specification UI/UX et ce statut.
- Fonctionnalites conservees; routes d'application, schema et migrations: inchanges.
- Verification: lint PHP; requete allergies avec perimetre vide; detection et redirection JavaScript; portail, assets, route profil sans session, connexion et redirections des anciennes URL verifies via HTTP; `git diff --check` valide.
- Incident restant: le profil n'a pas ete rejoue dans la session patient authentifiee; aucune modification n'a ete deployee sur un serveur distant.
- Prochaine phase: recharger `/frontend/espace/profil`; `FRONTEND_URL` en production doit viser l'entree publique `/frontend` (pas `/frontend/public`).
