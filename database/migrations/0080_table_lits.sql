-- Table 86 (13/07/2026) : lits et etat temps reel. 'occupe' est pilote par les
-- admissions/sorties d'hospitalisation, jamais modifiable a la main (Workflow Engine, type lit).
CREATE TABLE lits (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    chambre_id INT UNSIGNED NOT NULL,
    numero VARCHAR(50) NOT NULL,
    statut ENUM('disponible', 'reserve', 'occupe', 'nettoyage', 'hors_service') NOT NULL DEFAULT 'disponible',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_lits_chambre (chambre_id),
    KEY idx_lits_statut (statut),
    CONSTRAINT fk_lits_chambre FOREIGN KEY (chambre_id) REFERENCES chambres (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
