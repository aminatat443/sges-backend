ALTER TABLE rendez_vous
    MODIFY COLUMN type_rendez_vous ENUM('consultation_generale', 'consultation_specialisee', 'teleconsultation', 'vaccination', 'controle', 'administratif', 'urgence', 'visite_domicile') NOT NULL,
    ADD COLUMN serie_id INT UNSIGNED NULL DEFAULT NULL AFTER observations,
    ADD COLUMN adresse_visite VARCHAR(255) NULL DEFAULT NULL AFTER serie_id,
    ADD COLUMN instructions_acces VARCHAR(255) NULL DEFAULT NULL AFTER adresse_visite,
    ADD KEY idx_rendez_vous_serie (serie_id),
    ADD CONSTRAINT fk_rendez_vous_serie FOREIGN KEY (serie_id) REFERENCES rendez_vous (id);
