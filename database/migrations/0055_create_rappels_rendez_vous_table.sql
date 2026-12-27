CREATE TABLE rappels_rendez_vous (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rendez_vous_id INT UNSIGNED NOT NULL,
    canal ENUM('email') NOT NULL DEFAULT 'email',
    statut_envoi ENUM('envoye', 'echoue') NOT NULL,
    date_envoi TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_rappels_rdv_rendez_vous (rendez_vous_id),
    CONSTRAINT fk_rappels_rdv_rendez_vous FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
