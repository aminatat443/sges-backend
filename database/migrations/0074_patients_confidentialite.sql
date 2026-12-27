-- Dossier medical confidentiel (13/07/2026) : le medecin referent peut verrouiller le
-- dossier ; seuls lui et les administrateurs autorises y accedent ensuite.
ALTER TABLE patients
    ADD COLUMN confidentiel TINYINT(1) NOT NULL DEFAULT 0 AFTER statut,
    ADD COLUMN medecin_referent_id INT UNSIGNED NULL DEFAULT NULL AFTER confidentiel,
    ADD CONSTRAINT fk_patients_medecin_referent FOREIGN KEY (medecin_referent_id) REFERENCES utilisateurs (id),
    ADD INDEX idx_patients_medecin_referent (medecin_referent_id);
