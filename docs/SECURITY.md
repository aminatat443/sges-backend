# Securite SGES

## Authentification

- Personnel via utilisateurs; patients via comptes patients.
- Un formulaire commun, mais des realms d'authentification cloisonnes: le backend determine le type de compte, emet un claim `realm` et stocke les refresh tokens patient separement.
- Les routes CRUD generiques exigent le realm personnel; un JWT patient ne peut jamais autoriser une action du back-office.
- Access JWT et refresh token dans des cookies HttpOnly Secure SameSite.
- L'API est appelee directement depuis le navigateur sur son origine HTTPS; l'origine est configuree au build frontend et n'est pas un secret.
- Une validation CSRF de connexion echouee bloque la tentative et ramene vers la modale avec un message de session expiree.
- Jeton CSRF synchronise par cookie et en-tete pour les requetes mutantes; `GET /api/v1/auth/csrf` le fournit a chaque onglet.
- Origine CORS Netlify explicite et exacte; aucun wildcard. Les preflights OPTIONS ne sont acceptes que pour une origine autorisee.
- Les cookies API HttpOnly utilisent `SameSite=None; Secure` en production cross-site. Les politiques anti-cookies tiers des navigateurs peuvent bloquer ces cookies; ne pas les contourner en exposant les secrets ou en desactivant les protections.
- Les exceptions non gerees de l'API sont journalisees cote serveur et renvoient un JSON generique HTTP 500, sans trace PHP ni details SQL au navigateur.
- JWT_SECRET, JWT_TTL, JWT_REFRESH_TTL et APP_ENCRYPTION_KEY uniquement depuis l'environnement.
- Revocation des refresh tokens, rotation et enregistrement des sessions.

## Autorisation

- Verifier RBAC et etablissement sur chaque route.
- Ne jamais exposer les hash de mots de passe, secrets 2FA ou donnees medicales dans les listes generiques.
- Les patients visibles par un medecin sont limites a ceux qui lui sont referes ou associes a ses consultations.
- Les modules non migres ne doivent pas etre exposes par les routes REST generiques.
- Aucun role patient dans le back-office.
- Limiter les ressources patients aux utilisateurs autorises.

## Donnees

- Requetes preparees PDO PostgreSQL.
- Validation serveur stricte.
- Echappement XSS.
- Soft delete uniquement.
- Journaliser les actions sensibles sans inscrire les secrets ou mots de passe.
- Rate limiting, CORS restreint, HTTPS obligatoire en production.
