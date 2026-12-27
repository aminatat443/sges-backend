-- Table 90 : journal strictement en ajout des administrations d'actes (tracabilite totale).
CREATE TABLE administrations_traitement (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    traitement_id INT UNSIGNED NOT NULL,
    acte_id INT UNSIGNED NOT NULL,
    administre_par INT UNSIGNED NOT NULL,
    statut ENUM('administre', 'probleme') NOT NULL DEFAULT 'administre',
    observations VARCHAR(255) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_administrations_traitement (traitement_id),
    KEY idx_administrations_acte (acte_id),
    KEY idx_administrations_auteur (administre_par),
    KEY idx_administrations_date (created_at),
    CONSTRAINT fk_administrations_traitement FOREIGN KEY (traitement_id) REFERENCES traitements (id),
    CONSTRAINT fk_administrations_acte FOREIGN KEY (acte_id) REFERENCES actes_traitement (id),
    CONSTRAINT fk_administrations_auteur FOREIGN KEY (administre_par) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
