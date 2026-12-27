CREATE TABLE cartes_patients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    numero_carte VARCHAR(20) NOT NULL UNIQUE,
    version TINYINT UNSIGNED NOT NULL DEFAULT 1,
    qr_code VARCHAR(255) NOT NULL,
    type ENUM('numerique') NOT NULL DEFAULT 'numerique',
    statut ENUM('active', 'suspendue', 'desactivee', 'expiree') NOT NULL DEFAULT 'active',
    date_emission DATE NOT NULL,
    date_expiration DATE NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    KEY idx_cartes_patient (patient_id),
    KEY idx_cartes_statut (statut),
    CONSTRAINT fk_cartes_patient FOREIGN KEY (patient_id) REFERENCES patients (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
