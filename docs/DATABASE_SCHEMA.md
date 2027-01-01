# Schema PostgreSQL cible

## Principes

- PostgreSQL est l'unique moteur cible.
- Toutes les tables utilisent BIGSERIAL/BIGINT ou UUID pour les identifiants selon le schema existant.
- created_at et updated_at sont TIMESTAMPTZ.
- deleted_at est TIMESTAMPTZ pour le soft delete.
- Toutes les clefs etrangeres sont indexees sauf exception documentee.
- ENUM MySQL sera converti en domaines CHECK ou types enum PostgreSQL.
- Auto-increment MySQL sera converti en IDENTITY ou BIGSERIAL.
- Valeurs NULL, dates, precision numerique et sequences doivent etre conserves.

## Migrations

- Les migrations existantes dans database/migrations restent la source fonctionnelle.
- Une conversion PostgreSQL doit etre ajoutee sous backend/migrations ou database/migrations.
- Aucun remplacement aveugle mysql_* ou mysql: ne vaut validation PostgreSQL.
- Chaque migration sera transactionnelle.
- `backend/migrations/postgresql/0001_initial_schema.sql` est un bootstrap transactionnel de schema uniquement, destine a une base PostgreSQL vide. Il ne contient pas de lignes ni de comptes; verifier la version PostgreSQL cible et les seeds necessaires avant execution.
- `backend/migrations/postgresql/0002_patient_refresh_tokens.sql` cree le stockage de rotation des sessions patient pour les bases deja initialisees; le bootstrap initial inclut aussi cette table.
- Les fichiers `database/migrations/*.sql` historiques utilisent MySQL et ne doivent pas etre executes sur PostgreSQL. Le dump `database/postgresql/sges_postgresql.sql` contient aussi des donnees et ne remplace pas un bootstrap schema-only.

## Verification

Comparer pour chaque table: nombre de lignes, clef primaire, nombre de valeurs NULL, dates minimales/maximales,
controle des FK, et empreinte de lignes stabilisee avant validation.
