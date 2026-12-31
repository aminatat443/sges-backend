# Specification API SGES

## Format

- GET lecture, POST creation, PATCH/PUT modification, DELETE suppression logique.
- Reponse JSON: success, message, data, errors.
- Codes HTTP standards, avec 401 pour authentification, 403 pour autorisation et 422 pour validation.

## Domaines

- `/api/v1/auth/csrf`, `/api/v1/auth/login`, `/api/v1/auth/refresh`, `/api/v1/auth/logout`, `/api/v1/auth/profile`
- `/api/v1/etablissements`, `/api/v1/utilisateurs`, `/api/v1/patients`

Les operations CRUD exigent une permission active de `matrice_rbac`. Les listes acceptent `page` et `limit`
(maximum 100) et renvoient les metadonnees de pagination. Les listes generiques d'utilisateurs ne renvoient
jamais les empreintes de mot de passe, secrets 2FA ou jetons; la liste des patients ne renvoie pas les
informations medicales.

`GET /api/v1/auth/csrf` amorce le jeton CSRF avant la lecture du profil, y compris dans un nouvel onglet.
La connexion et le renouvellement renvoient aussi un jeton CSRF dans `data.csrf_token`; le frontend le conserve
dans la session de l'onglet. Les jetons d'acces et de rafraichissement restent dans des cookies. Le profil
renvoie `data.utilisateur` et les permissions actives du role authentifie.

Pour un frontend sur une origine distincte, l'origine exacte est configuree dans `CORS_ALLOWED_ORIGINS`;
les requetes avec cookies utilisent `credentials: include` et un jeton CSRF.
En production Netlify, `/api/*` est relaie en interne vers le backend et le frontend utilise l'origine Netlify
comme base API; les cookies restent ainsi attaches a l'origine visible par le navigateur.
Les ressources sont limitees aux permissions RBAC et a l'etablissement; les patients des medecins sont en plus
limites aux patients qui leur sont referes ou qui figurent dans leurs consultations.
Les autres modules ne sont pas exposes par cette API tant que leurs projections de donnees et leurs regles
d'acces par role ne sont pas migrees et verifiees.

## Documentation

La documentation OpenAPI sera publiee sous backend/public/openapi.yaml.
