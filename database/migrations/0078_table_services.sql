-- Module Services + Hospitalisations (13/07/2026), table 85 : services de l'etablissement.
CREATE TABLE services (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    etablissement_id INT UNSIGNED NOT NULL,
    nom VARCHAR(150) NOT NULL,
    description VARCHAR(255) NULL DEFAULT NULL,
    statut ENUM('actif', 'archive') NOT NULL DEFAULT 'actif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_services_etablissement (etablissement_id),
    CONSTRAINT fk_services_etablissement FOREIGN KEY (etablissement_id) REFERENCES etablissements (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
