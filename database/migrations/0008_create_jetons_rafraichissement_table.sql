CREATE TABLE jetons_rafraichissement (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    jeton_hache VARCHAR(64) NOT NULL,
    expire_a TIMESTAMP NOT NULL,
    revoque TINYINT(1) NOT NULL DEFAULT 0,
    user_agent VARCHAR(255) NULL,
    adresse_ip VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_jetons_rafraichissement_hache (jeton_hache),
    KEY idx_jetons_rafraichissement_utilisateur (utilisateur_id),
    CONSTRAINT fk_jetons_rafraichissement_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
