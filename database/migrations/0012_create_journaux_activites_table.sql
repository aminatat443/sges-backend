CREATE TABLE journaux_activites (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NULL DEFAULT NULL,
    action VARCHAR(50) NOT NULL,
    module VARCHAR(50) NOT NULL,
    description VARCHAR(255) NULL DEFAULT NULL,
    adresse_ip VARCHAR(45) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_journaux_activites_utilisateur (utilisateur_id),
    KEY idx_journaux_activites_module (module),
    KEY idx_journaux_activites_created_at (created_at),
    CONSTRAINT fk_journaux_activites_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
