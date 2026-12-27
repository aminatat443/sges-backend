-- Table 12 (revisee 13/07/2026) : chambres rattachees a un service, typees, sans statut
-- propre (l'etat de disponibilite vit au niveau du lit, table 86).
CREATE TABLE chambres (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    etablissement_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    nom VARCHAR(100) NOT NULL,
    type_chambre ENUM('chambre', 'salle_commune', 'salle_urgence') NOT NULL DEFAULT 'chambre',
    etage VARCHAR(30) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_chambres_etablissement (etablissement_id),
    KEY idx_chambres_service (service_id),
    CONSTRAINT fk_chambres_etablissement FOREIGN KEY (etablissement_id) REFERENCES etablissements (id),
    CONSTRAINT fk_chambres_service FOREIGN KEY (service_id) REFERENCES services (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
