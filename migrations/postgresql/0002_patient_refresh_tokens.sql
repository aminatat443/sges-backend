BEGIN;

CREATE TABLE IF NOT EXISTS "public"."jetons_rafraichissement_patients" (
    "id" BIGSERIAL PRIMARY KEY,
    "patient_id" BIGINT NOT NULL REFERENCES "public"."patients" ("id"),
    "jeton_hache" VARCHAR(64) NOT NULL UNIQUE,
    "expire_a" TIMESTAMPTZ NOT NULL,
    "revoque" SMALLINT NOT NULL DEFAULT 0,
    "user_agent" VARCHAR(255),
    "adresse_ip" VARCHAR(45),
    "created_at" TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS "idx_jetons_rafraichissement_patients_patient"
    ON "public"."jetons_rafraichissement_patients" ("patient_id");

COMMIT;
