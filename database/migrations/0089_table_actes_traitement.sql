-- Table 89 : composants d'un traitement (medicaments, perfusions, soins, surveillance...).
CREATE TABLE actes_traitement (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    traitement_id INT UNSIGNED NOT NULL,
    type ENUM('medicament', 'perfusion', 'injection', 'soin_infirmier', 'surveillance', 'examen', 'recommandation') NOT NULL,
    libelle VARCHAR(200) NOT NULL,
    details VARCHAR(255) NULL DEFAULT NULL,
    frequence_par_jour TINYINT UNSIGNED NULL DEFAULT NULL,
    duree_jours SMALLINT UNSIGNED NULL DEFAULT NULL,
    statut ENUM('actif', 'arrete') NOT NULL DEFAULT 'actif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_actes_traitement (traitement_id),
    CONSTRAINT fk_actes_traitement FOREIGN KEY (traitement_id) REFERENCES traitements (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
