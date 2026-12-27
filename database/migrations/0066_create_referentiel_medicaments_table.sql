CREATE TABLE referentiel_medicaments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dci VARCHAR(150) NOT NULL,
    nom_commercial VARCHAR(150) NULL DEFAULT NULL,
    classe_therapeutique VARCHAR(150) NULL DEFAULT NULL,
    formes_disponibles VARCHAR(255) NULL DEFAULT NULL,
    dosages_disponibles VARCHAR(255) NULL DEFAULT NULL,
    statut_generique ENUM('generique', 'princeps') NOT NULL DEFAULT 'generique',
    statut_controle ENUM('libre', 'sur_ordonnance', 'securise') NOT NULL DEFAULT 'sur_ordonnance',
    contre_indications TEXT NULL DEFAULT NULL,
    interactions_referencees TEXT NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    KEY idx_referentiel_medicaments_dci (dci)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
