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
HTTPS lorsque frontend et API sont cross-site.

```bash
composer install
php -S 127.0.0.1:8080 -t public public/index.php
```

En production, servir `backend/public/` comme racine web afin que les routes `/api/v1/...` et
les cookies d'authentification aient un chemin stable. Les API d'etablissements, utilisateurs
et patients appliquent les permissions RBAC, le cloisonnement par etablissement et des
projections sans donnees medicales ou secrets dans les listes. Les autres modules restent
desactives jusqu'a migration de leurs regles d'acces et projections.

Le MVC historique conserve des references locales au dossier frontend. Seule l'API REST est
autonome pour le deploiement separe en l'etat; la migration des vues PHP reste a terminer.
# sges-backend
