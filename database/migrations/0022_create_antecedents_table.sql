CREATE TABLE antecedents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    categorie ENUM('maladie_chronique', 'chirurgie', 'antecedent_familial', 'psychiatrique', 'obstetrical') NOT NULL,
    libelle TEXT NOT NULL,
    gravite ENUM('faible', 'moderee', 'importante', 'critique') NOT NULL,
    statut ENUM('actif', 'resolu', 'sous_surveillance', 'critique', 'archive') NOT NULL DEFAULT 'actif',
    date_debut DATE NULL DEFAULT NULL,
    commentaires TEXT NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    KEY idx_antecedents_patient (patient_id),
    KEY idx_antecedents_categorie (categorie),
    KEY idx_antecedents_statut (statut),
    CONSTRAINT fk_antecedents_patient FOREIGN KEY (patient_id) REFERENCES patients (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
