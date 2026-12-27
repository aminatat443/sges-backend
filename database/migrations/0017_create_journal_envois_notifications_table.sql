CREATE TABLE journal_envois_notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    notification_id INT UNSIGNED NOT NULL,
    canal ENUM('sms', 'email', 'push', 'in_app', 'portail', 'appel_vocal') NOT NULL,
    statut_livraison ENUM('en_file', 'envoye', 'echoue', 'livre') NOT NULL,
    date_envoi TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_journal_envois_notification (notification_id),
    CONSTRAINT fk_journal_envois_notification FOREIGN KEY (notification_id) REFERENCES notifications (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
