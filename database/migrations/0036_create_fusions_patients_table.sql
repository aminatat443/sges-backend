CREATE TABLE fusions_patients (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_conserve_id INT UNSIGNED NOT NULL,
    patient_fusionne_id INT UNSIGNED NOT NULL,
    effectue_par INT UNSIGNED NOT NULL,
    motif TEXT NOT NULL,
    tables_reassignees TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_fusions_conserve (patient_conserve_id),
    KEY idx_fusions_fusionne (patient_fusionne_id),
    CONSTRAINT fk_fusions_conserve FOREIGN KEY (patient_conserve_id) REFERENCES patients (id),
    CONSTRAINT fk_fusions_fusionne FOREIGN KEY (patient_fusionne_id) REFERENCES patients (id),
    CONSTRAINT fk_fusions_effectue_par FOREIGN KEY (effectue_par) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
