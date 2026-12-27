CREATE TABLE tentatives_connexion (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    reussie TINYINT(1) NOT NULL DEFAULT 0,
    user_agent VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_tentatives_email (email),
    KEY idx_tentatives_ip (ip),
    KEY idx_tentatives_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
