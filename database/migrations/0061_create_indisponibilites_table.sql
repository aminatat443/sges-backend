CREATE TABLE indisponibilites (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ressource_id INT UNSIGNED NOT NULL,
    date_debut DATETIME NOT NULL,
    date_fin DATETIME NOT NULL,
    motif ENUM('conge', 'maladie', 'formation', 'mission', 'maintenance', 'fermeture_exceptionnelle', 'greve', 'autre') NOT NULL,
    commentaire VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    KEY idx_indisponibilites_ressource (ressource_id),
    KEY idx_indisponibilites_periode (date_debut, date_fin),
    CONSTRAINT fk_indisponibilites_ressource FOREIGN KEY (ressource_id) REFERENCES ressources_planifiables (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
