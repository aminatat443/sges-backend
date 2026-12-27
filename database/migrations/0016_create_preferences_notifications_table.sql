CREATE TABLE preferences_notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NULL DEFAULT NULL,
    patient_id INT UNSIGNED NULL DEFAULT NULL,
    type_evenement VARCHAR(50) NOT NULL,
    canal_active ENUM('sms', 'email', 'push', 'in_app', 'portail', 'appel_vocal') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    KEY idx_preferences_notifications_utilisateur (utilisateur_id),
    CONSTRAINT fk_preferences_notifications_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
