-- Rattachement d'un utilisateur a PLUSIEURS services (15/07/2026) : en cas de manque de
-- personnel, un infirmier ou une secretaire peut couvrir plusieurs services et voit alors
-- les infos des deux/trois services. Remplace la colonne simple utilisateurs.service_id (0103)
-- par une table pivot many-to-many, en migrant les rattachements existants.
CREATE TABLE utilisateur_services (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    utilisateur_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_utilisateur_service (utilisateur_id, service_id),
    KEY idx_us_utilisateur (utilisateur_id),
    KEY idx_us_service (service_id),
    CONSTRAINT fk_us_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id),
    CONSTRAINT fk_us_service FOREIGN KEY (service_id) REFERENCES services (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO utilisateur_services (utilisateur_id, service_id)
SELECT id, service_id FROM utilisateurs WHERE service_id IS NOT NULL;

ALTER TABLE utilisateurs DROP FOREIGN KEY fk_utilisateurs_service, DROP COLUMN service_id;
