CREATE TABLE journal_acces_dossier (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    action ENUM('consultation', 'modification', 'telechargement') NOT NULL,
    module VARCHAR(50) NULL DEFAULT NULL,
    adresse_ip VARCHAR(45) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_journal_acces_patient (patient_id),
    KEY idx_journal_acces_utilisateur (utilisateur_id),
    CONSTRAINT fk_journal_acces_patient FOREIGN KEY (patient_id) REFERENCES patients (id),
    CONSTRAINT fk_journal_acces_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
