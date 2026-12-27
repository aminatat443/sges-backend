CREATE TABLE ressources_planifiables (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etablissement_id INT UNSIGNED NOT NULL,
    type ENUM('professionnel', 'salle', 'equipement') NOT NULL,
    reference_id INT UNSIGNED NULL DEFAULT NULL,
    nom VARCHAR(150) NOT NULL,
    duree_creneau_minutes SMALLINT UNSIGNED NULL DEFAULT NULL,
    statut ENUM('actif', 'archive') NOT NULL DEFAULT 'actif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    KEY idx_ressources_etablissement (etablissement_id),
    KEY idx_ressources_type (type),
    KEY idx_ressources_statut (statut),
    KEY idx_ressources_reference (reference_id),
    CONSTRAINT fk_ressources_etablissement FOREIGN KEY (etablissement_id) REFERENCES etablissements (id),
    CONSTRAINT fk_ressources_reference FOREIGN KEY (reference_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
