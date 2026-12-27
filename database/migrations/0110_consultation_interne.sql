-- L'interne n'a pas de rendez-vous : il ne traite que les consultations que le medecin
-- generaliste lui affecte (16/07/2026). Colonne interne_id nullable sur les consultations.
ALTER TABLE consultations
    ADD COLUMN interne_id INT UNSIGNED NULL DEFAULT NULL AFTER professionnel_id,
    ADD KEY idx_consultations_interne (interne_id),
    ADD CONSTRAINT fk_consultations_interne FOREIGN KEY (interne_id) REFERENCES utilisateurs (id);
