CREATE TABLE disponibilites_ressources (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ressource_id INT UNSIGNED NOT NULL,
    type ENUM('recurrente', 'exception') NOT NULL,
    jour_semaine TINYINT UNSIGNED NULL DEFAULT NULL,
    date DATE NULL DEFAULT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    KEY idx_disponibilites_ressource (ressource_id),
    KEY idx_disponibilites_type (type),
    CONSTRAINT fk_disponibilites_ressource FOREIGN KEY (ressource_id) REFERENCES ressources_planifiables (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
