# Specification API SGES

## Format

- GET lecture, POST creation, PATCH/PUT modification, DELETE suppression logique.
- Reponse JSON: success, message, data, errors.
- Codes HTTP standards, avec 401 pour authentification, 403 pour autorisation et 422 pour validation.

## Domaines

- `/api/v1/auth/csrf`, `/api/v1/auth/login`, `/api/v1/auth/refresh`, `/api/v1/auth/logout`, `/api/v1/auth/profile`
- `/api/v1/etablissements`, `/api/v1/utilisateurs`, `/api/v1/patients`

L'API n'expose pas de page ou d'index sur `/` ou `/api/v1`; ces chemins repondent 404 par conception.
Les requetes applicatives doivent utiliser une route declaree ci-dessus, sous `/api/v1/...`.

Les operations CRUD exigent une permission active de `matrice_rbac`. Les listes acceptent `page` et `limit`
(maximum 100) et renvoient les metadonnees de pagination. Les listes generiques d'utilisateurs ne renvoient
jamais les empreintes de mot de passe, secrets 2FA ou jetons; la liste des patients ne renvoie pas les
informations medicales.

`POST /api/v1/auth/login` accepte un email et un mot de passe depuis le formulaire unique. L'API reconnait
le realm patient ou personnel cote serveur; le client ne peut pas choisir ni modifier ce realm. Les comptes
patient utilisent leurs propres jetons de rafraichissement et ne recoivent aucune permission du back-office.
`GET /api/v1/auth/csrf` amorce le jeton CSRF avant la lecture du profil, y compris dans un nouvel onglet.
La connexion et le renouvellement renvoient aussi un jeton CSRF dans `data.csrf_token`; le frontend le conserve
dans la session de l'onglet. Les jetons d'acces et de rafraichissement restent dans des cookies. Le profil
renvoie `data.realm` et soit `data.utilisateur` avec ses permissions, soit un objet `data.patient` minimal.

Le frontend utilise l'origine HTTPS du backend configuree par `SGES_API_URL` au build Netlify; chaque
requete vise directement `/api/v1/...` sur ce domaine, sans redirection ni proxy Netlify.
L'accueil public Netlify ne fait aucune requete API; les appels de session et de donnees ne commencent
que sur les ecrans qui en ont besoin.
Le backend autorise uniquement les origines exactes listees dans `CORS_ALLOWED_ORIGINS`. Les requetes
avec cookies utilisent `credentials: include`, `SameSite=None; Secure` en production et un jeton CSRF.
Les navigateurs qui bloquent les cookies tiers peuvent encore empecher la session cross-site; un domaine
API personnalise sur le meme site principal ou une authentification adaptee sera alors necessaire.
Les ressources sont limitees aux permissions RBAC et a l'etablissement; les patients des medecins sont en plus
limites aux patients qui leur sont referes ou qui figurent dans leurs consultations.
Les autres modules ne sont pas exposes par cette API tant que leurs projections de donnees et leurs regles
d'acces par role ne sont pas migrees et verifiees.

## Documentation

La documentation OpenAPI sera publiee sous backend/public/openapi.yaml.
