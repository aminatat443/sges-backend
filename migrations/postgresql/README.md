# Initialisation PostgreSQL SGES

`0001_initial_schema.sql` is a one-time, transactional schema bootstrap for an empty PostgreSQL database. It defines the 59 tables and their constraints from the local SGES PostgreSQL schema, plus the patient refresh-token table; it contains no `INSERT` or `COPY` statements and creates no user, role seed, permission seed, or patient data.

The script was generated with `pg_dump --schema-only` from PostgreSQL 19 and tested against a fresh local PostgreSQL 19 database. Check the PostgreSQL server version configured in Render before running it. Do not execute it against a database containing tables, and do not use the legacy `database/migrations/*.sql` files with PostgreSQL: those migrations use MySQL syntax.

`0002_patient_refresh_tokens.sql` adds the patient-specific refresh-token table to an already initialized PostgreSQL schema. It also runs transactionally and does not alter patient or user rows.

Neither script is executed by the application or container startup. Apply `0001` only to the confirmed empty Render database; apply `0002` to an existing SGES PostgreSQL schema as needed. Use `psql` and `ON_ERROR_STOP`, after separately arranging required reference data and secure initial staff-account provisioning. Never import `database/postgresql/sges_postgresql.sql` as a substitute; that dump contains data.
