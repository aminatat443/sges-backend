CREATE TABLE versions_consultations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT UNSIGNED NOT NULL,
    motif_correction VARCHAR(255) NOT NULL,
    contenu_avant JSON NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_versions_consultations_consultation (consultation_id),
    KEY idx_versions_consultations_utilisateur (utilisateur_id),
    CONSTRAINT fk_versions_consultations_consultation FOREIGN KEY (consultation_id) REFERENCES consultations (id),
    CONSTRAINT fk_versions_consultations_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
