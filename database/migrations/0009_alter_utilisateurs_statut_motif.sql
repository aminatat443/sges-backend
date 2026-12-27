ALTER TABLE utilisateurs
    MODIFY statut ENUM('actif', 'suspendu', 'desactive') NOT NULL DEFAULT 'actif',
    ADD motif_statut VARCHAR(255) NULL DEFAULT NULL AFTER statut;
