CREATE TABLE modeles_notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type_evenement VARCHAR(50) NOT NULL,
    canal ENUM('sms', 'email', 'push', 'in_app', 'portail', 'appel_vocal') NOT NULL,
    objet VARCHAR(255) NULL DEFAULT NULL,
    contenu_modele TEXT NOT NULL,
    langue VARCHAR(5) NOT NULL DEFAULT 'fr',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    UNIQUE KEY uk_modeles_notifications_type_canal_langue (type_evenement, canal, langue)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
