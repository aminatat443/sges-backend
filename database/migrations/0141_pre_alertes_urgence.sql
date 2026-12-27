-- Pre-alertes SAMU (22/07/2026) : le regulateur SAMU annonce l'arrivee imminente d'un patient aux
-- urgences (patient « en route »). Aucune donnee nominative : motif, niveau de triage, age estime,
-- sexe, moyen de transport et delai d'arrivee estime. Affiche sur le dashboard SAMU + notifie les
-- urgences de l'etablissement pour qu'elles se preparent.
CREATE TABLE pre_alertes_urgence (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etablissement_id INT UNSIGNED NOT NULL,
    motif VARCHAR(255) NOT NULL,
    niveau_triage ENUM('reanimation', 'tres_urgent', 'urgent', 'moins_urgent', 'non_urgent') NOT NULL DEFAULT 'urgent',
    age_estime SMALLINT UNSIGNED NULL,
    sexe ENUM('M', 'F') NULL,
    moyen_transport VARCHAR(100) NULL,
    eta_minutes SMALLINT UNSIGNED NULL,
    statut ENUM('en_route', 'arrive', 'annule') NOT NULL DEFAULT 'en_route',
    cree_par INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    KEY idx_prealerte_etab_statut (etablissement_id, statut, deleted_at),
    CONSTRAINT fk_prealerte_etab FOREIGN KEY (etablissement_id) REFERENCES etablissements (id),
    CONSTRAINT fk_prealerte_user FOREIGN KEY (cree_par) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
