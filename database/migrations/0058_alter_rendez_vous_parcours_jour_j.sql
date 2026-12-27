ALTER TABLE rendez_vous
    MODIFY COLUMN statut ENUM('en_attente', 'confirme', 'reporte', 'arrive', 'en_consultation', 'annule', 'termine') NOT NULL DEFAULT 'en_attente',
    ADD COLUMN priorite_salle_attente ENUM('normale', 'urgente', 'tres_urgente') NULL DEFAULT NULL AFTER statut,
    ADD COLUMN heure_arrivee TIMESTAMP NULL DEFAULT NULL AFTER priorite_salle_attente,
    ADD COLUMN heure_appel TIMESTAMP NULL DEFAULT NULL AFTER heure_arrivee,
    ADD COLUMN heure_cloture TIMESTAMP NULL DEFAULT NULL AFTER heure_appel;
