-- Gestion des quotas de consultations (21/07/2026).
-- Chaque service a une capacite quotidienne repartie entre les consultations reservables EN LIGNE
-- (ex. 200) et celles reservees aux patients qui achetent leur ticket SUR PLACE (ex. 100).
-- Quand le quota en ligne d'un service pour un jour est atteint, la reservation en ligne est bloquee
-- pour ce jour (les places restantes sont reservees au guichet).

-- Canal d'achat du ticket : en ligne (portail) ou sur place (guichet).
ALTER TABLE tickets_admission
    ADD COLUMN canal ENUM('en_ligne', 'sur_place') NOT NULL DEFAULT 'en_ligne' AFTER statut;

-- Les tickets deja encaisses par un agent sont, retroactivement, des ventes « sur place ».
UPDATE tickets_admission SET canal = 'sur_place' WHERE encaisse_par IS NOT NULL;

CREATE TABLE IF NOT EXISTS quotas_consultations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    etablissement_id INT UNSIGNED NOT NULL,
    service_slug VARCHAR(80) NOT NULL,
    service_libelle VARCHAR(150) NOT NULL,
    quota_en_ligne INT UNSIGNED NOT NULL DEFAULT 200,
    quota_sur_place INT UNSIGNED NOT NULL DEFAULT 100,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_quota_service (etablissement_id, service_slug)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Quotas par defaut pour les services « ticket » du portail (etablissement 5) : 200 en ligne / 100 sur place.
INSERT INTO quotas_consultations (etablissement_id, service_slug, service_libelle, quota_en_ligne, quota_sur_place)
VALUES
    (5, 'medecine-generale', 'Médecine générale', 200, 100),
    (5, 'maternite', 'Maternité & Sage-femme', 200, 100)
ON DUPLICATE KEY UPDATE service_libelle = VALUES(service_libelle);
