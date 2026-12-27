-- =====================================================================================
-- Section "Mon compte" + demandes de modification (#11) - 16/07/2026
-- Un utilisateur ne modifie pas lui-meme ses informations de compte : il soumet une demande
-- qui notifie l'administrateur, lequel la traite (acceptee/refusee) et notifie en retour.
-- Aucune suppression physique (soft delete via deleted_at, CLAUDE.md §12).
-- =====================================================================================

CREATE TABLE IF NOT EXISTS demandes_compte (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    etablissement_id INT UNSIGNED NULL,
    champ VARCHAR(50) NOT NULL,
    valeur_actuelle VARCHAR(255) NULL,
    valeur_souhaitee VARCHAR(255) NOT NULL,
    motif TEXT NULL,
    statut ENUM('en_attente', 'traitee', 'refusee') NOT NULL DEFAULT 'en_attente',
    traite_par INT UNSIGNED NULL,
    traite_le DATETIME NULL,
    reponse_admin VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_demande_compte_utilisateur (utilisateur_id),
    INDEX idx_demande_compte_etablissement (etablissement_id),
    INDEX idx_demande_compte_statut (statut),
    CONSTRAINT fk_demande_compte_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
