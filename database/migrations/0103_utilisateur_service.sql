-- Rattachement d'un utilisateur (notamment un infirmier) a un service (15/07/2026) :
-- l'infirmier ne voit alors que les lits de SON service. Nullable : les roles non concernes
-- (medecin, administration...) restent sans service et gardent la vue etablissement complete.
ALTER TABLE utilisateurs
    ADD COLUMN service_id INT UNSIGNED NULL DEFAULT NULL AFTER etablissement_id,
    ADD KEY idx_utilisateurs_service (service_id),
    ADD CONSTRAINT fk_utilisateurs_service FOREIGN KEY (service_id) REFERENCES services (id);
