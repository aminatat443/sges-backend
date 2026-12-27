-- Notifications du portail patient (realm patient, cloisonne du personnel).
-- Sert notamment aux rappels de rendez-vous, consultations (admissions) et examens a venir.
-- 21/07/2026.
CREATE TABLE IF NOT EXISTS notifications_patients (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id INT UNSIGNED NOT NULL,
    type VARCHAR(50) NOT NULL,
    titre VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    lien VARCHAR(255) NULL,
    reference_type VARCHAR(30) NULL,
    reference_id INT UNSIGNED NULL,
    canal_email TINYINT(1) NOT NULL DEFAULT 0,
    statut ENUM('non_lu', 'lu') NOT NULL DEFAULT 'non_lu',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_notifp_patient (patient_id, statut, deleted_at),
    KEY idx_notifp_reference (patient_id, reference_type, reference_id, type),
    CONSTRAINT fk_notifp_patient FOREIGN KEY (patient_id) REFERENCES patients (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
