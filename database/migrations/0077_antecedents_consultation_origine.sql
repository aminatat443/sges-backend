-- Tracabilite des antecedents automatiques : consultation d'origine (NULL pour les
-- antecedents saisis manuellement). Sert aussi d'anti-doublon (un antecedent auto par consultation).
ALTER TABLE antecedents
    ADD COLUMN consultation_id INT UNSIGNED NULL DEFAULT NULL AFTER patient_id,
    ADD CONSTRAINT fk_antecedents_consultation FOREIGN KEY (consultation_id) REFERENCES consultations (id),
    ADD INDEX idx_antecedents_consultation (consultation_id);
