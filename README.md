# SGES Backend

API PHP REST utilisant PostgreSQL via PDO, avec le MVC historique sous `legacy/`.

Le dossier de travail `sgess/` ne contient que `backend/` et `frontend/`. Dans ce depot,
la configuration, la documentation, les migrations, les dependances et le stockage sont
regroupes sous `backend/`. Les dumps de base, fichiers `.env`, journaux, televersements et
cles locales ne doivent pas etre publies.

## Configuration

Depuis ce dossier, copier `.env.example` vers `.env`, renseigner les variables PostgreSQL et JWT,
fixer `CORS_ALLOWED_ORIGINS` a l'origine frontend exacte, puis installer les dependances.
`COOKIE_SAMESITE=Lax` convient aux sous-domaines du meme site; utiliser `None` uniquement avec
HTTPS lorsque frontend et backend sont cross-site. `FRONTEND_URL` doit contenir l'URL publique de
base du frontend (sans `/public`); elle sert aux retours vers l'accueil public.
Le frontend Netlify appelle directement l'origine API HTTPS Render (sans chemin `/api`, car les routes
incluent deja `/api/v1`). Dans Render, definir `CORS_ALLOWED_ORIGINS=https://novacare-s.netlify.app`,
`APP_ENV=production` et `COOKIE_SAMESITE=None`; les cookies d'authentification sont HttpOnly et Secure.
En developpement uniquement, ajouter l'origine locale exacte a `CORS_ALLOWED_ORIGINS`. Les navigateurs
qui bloquent les cookies tiers peuvent empecher l'authentification cross-site; un domaine API personnalise
sur le meme site principal peut etre necessaire.
Le portail PHP historique n'est pas servi par le frontend statique sans proxy et reste a migrer vers
l'API avant de retrouver toutes ses fonctions patient.

```bash
composer install
php -S 127.0.0.1:8080 -t public public/index.php
```

En production, servir `backend/public/` comme racine web afin que les routes `/api/v1/...` et
les cookies d'authentification aient un chemin stable. Les API d'etablissements, utilisateurs
et patients appliquent les permissions RBAC, le cloisonnement par etablissement et des
projections sans donnees medicales ou secrets dans les listes. Les autres modules restent
desactives jusqu'a migration de leurs regles d'acces et projections.

Le MVC historique conserve des routes sous `/frontend/...`; `/frontend/public/` est uniquement le
chemin physique du front controller en local. Sur Render, le front controller du backend distribue
ces routes vers le MVC, et les vues chargent CSS, JavaScript et images depuis le site Netlify configure.
L'accueil public original, son diaporama et sa modale unifiee sont ainsi conserves.

## Docker

Depuis la racine du depot backend, creer `.env` depuis `.env.example`, renseigner les secrets
et l'adresse PostgreSQL accessible depuis le conteneur, puis construire et lancer l'image:

```bash
docker build -t sges-backend .
docker run --rm -p 8080:80 --env-file .env sges-backend
```

Le conteneur expose uniquement `public/` via Apache; les migrations ne sont pas lancees au
demarrage. `.env`, les dependances locales, les donnees de stockage et les dumps SQL sont exclus
du contexte de build.
# sges-backend
