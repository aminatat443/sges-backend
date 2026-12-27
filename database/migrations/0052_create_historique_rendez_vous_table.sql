CREATE TABLE historique_rendez_vous (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rendez_vous_id INT UNSIGNED NOT NULL,
    type_evenement ENUM('annulation', 'report', 'confirmation') NOT NULL,
    ancien_statut ENUM('en_attente', 'confirme', 'reporte', 'annule', 'termine') NULL DEFAULT NULL,
    nouveau_statut ENUM('en_attente', 'confirme', 'reporte', 'annule', 'termine') NULL DEFAULT NULL,
    ancienne_date_rdv DATE NULL DEFAULT NULL,
    ancienne_heure_rdv TIME NULL DEFAULT NULL,
    motif_categorie VARCHAR(50) NULL DEFAULT NULL,
    commentaire TEXT NULL DEFAULT NULL,
    utilisateur_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historique_rdv_rendez_vous (rendez_vous_id),
    KEY idx_historique_rdv_utilisateur (utilisateur_id),
    CONSTRAINT fk_historique_rdv_rendez_vous FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous (id),
    CONSTRAINT fk_historique_rdv_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
