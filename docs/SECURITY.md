# Securite SGES

## Authentification

- Personnel via utilisateurs; patients via comptes patients.
- Access JWT et refresh token dans des cookies HttpOnly Secure SameSite.
- Le formulaire de connexion du portail public historique est servi via le proxy Netlify et conserve sa validation CSRF de session; l'origine PHP n'est pas exposee dans la barre d'adresse.
- Une validation CSRF de connexion echouee bloque la tentative et ramene vers la modale avec un message de session expiree.
- Jeton CSRF synchronise par cookie et en-tete pour les requetes mutantes; `GET /api/v1/auth/csrf` le fournit a chaque onglet.
- Origines CORS explicites; le proxy Netlify garde les pages et appels API sur la meme origine visible et peut conserver `SameSite=Lax`. Pour un deploiement directement cross-site, utiliser `SameSite=None` avec HTTPS (`Secure`).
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
