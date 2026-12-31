# Initialisation PostgreSQL SGES

`0001_initial_schema.sql` is a one-time, transactional schema bootstrap for an empty PostgreSQL database. It defines the 59 tables and their constraints from the local SGES PostgreSQL schema; it contains no `INSERT` or `COPY` statements and creates no user, role seed, permission seed, or patient data.

The script was generated with `pg_dump --schema-only` from PostgreSQL 19 and tested against a fresh local PostgreSQL 19 database. Check the PostgreSQL server version configured in Render before running it. Do not execute it against a database containing tables, and do not use the legacy `database/migrations/*.sql` files with PostgreSQL: those migrations use MySQL syntax.

This script is not executed by the application or container startup. Apply it only to the confirmed empty Render database with `psql` and `ON_ERROR_STOP`, after separately arranging required reference data and secure initial staff-account provisioning. Never import `database/postgresql/sges_postgresql.sql` as a substitute; that dump contains data.
