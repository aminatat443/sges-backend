-- =====================================================================================
-- Module Pharmacie / Stock & Equipements medicaux (#10) - 16/07/2026
-- Gere par le gestionnaire de stock (stock + inventaire + equipements + nettoyage) et,
-- pour la partie pharmacie, par le pharmacien (consultation du stock + delivrance = sortie).
-- Aucune suppression physique : soft delete via deleted_at (CLAUDE.md §12).
-- =====================================================================================

-- 1. Role gestionnaire de stock (CLAUDE.md §11) - absent du referentiel jusqu'ici.
INSERT INTO roles (nom, description, created_at, updated_at)
SELECT 'gestionnaire_stock', 'Gestion des stocks, inventaires et equipements medicaux (aucun acces medical)', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE nom = 'gestionnaire_stock');

-- 2. Articles de stock quantifiables (medicaments de pharmacie + consommables).
CREATE TABLE IF NOT EXISTS stock_articles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etablissement_id INT UNSIGNED NOT NULL,
    categorie ENUM('medicament', 'consommable') NOT NULL DEFAULT 'consommable',
    nom VARCHAR(150) NOT NULL,
    code VARCHAR(60) NULL,
    unite VARCHAR(30) NOT NULL DEFAULT 'unite',
    quantite INT NOT NULL DEFAULT 0,
    seuil_alerte INT NOT NULL DEFAULT 0,
    statut ENUM('actif', 'archive') NOT NULL DEFAULT 'actif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_stock_etablissement (etablissement_id),
    INDEX idx_stock_categorie (categorie)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Mouvements de stock (entrees / sorties = delivrances), tracabilite complete.
CREATE TABLE IF NOT EXISTS mouvements_stock (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    article_id INT UNSIGNED NOT NULL,
    etablissement_id INT UNSIGNED NOT NULL,
    type ENUM('entree', 'sortie') NOT NULL,
    quantite INT NOT NULL,
    motif VARCHAR(255) NULL,
    utilisateur_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mouvement_article (article_id),
    INDEX idx_mouvement_etablissement (etablissement_id),
    CONSTRAINT fk_mouvement_article FOREIGN KEY (article_id) REFERENCES stock_articles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Equipements medicaux avec cycle de nettoyage / maintenance.
CREATE TABLE IF NOT EXISTS equipements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etablissement_id INT UNSIGNED NOT NULL,
    nom VARCHAR(150) NOT NULL,
    code VARCHAR(60) NULL,
    localisation VARCHAR(150) NULL,
    statut ENUM('operationnel', 'en_nettoyage', 'en_maintenance', 'hors_service') NOT NULL DEFAULT 'operationnel',
    frequence_nettoyage_jours SMALLINT UNSIGNED NULL,
    dernier_nettoyage_at DATETIME NULL,
    prochain_nettoyage_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_equipement_etablissement (etablissement_id),
    INDEX idx_equipement_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Journal des nettoyages d'equipement.
CREATE TABLE IF NOT EXISTS nettoyages_equipement (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    equipement_id INT UNSIGNED NOT NULL,
    etablissement_id INT UNSIGNED NOT NULL,
    utilisateur_id INT UNSIGNED NULL,
    observation VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_nettoyage_equipement (equipement_id),
    CONSTRAINT fk_nettoyage_equipement FOREIGN KEY (equipement_id) REFERENCES equipements(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. RBAC - module "stock" : gestionnaire (complet), admins (complet), pharmacien (lecture + mouvement).
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'stock', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'view' AS action UNION ALL SELECT 'create' UNION ALL SELECT 'update' UNION ALL SELECT 'mouvement') a
WHERE r.nom IN ('gestionnaire_stock', 'super_administrateur', 'administrateur_etablissement')
  AND NOT EXISTS (SELECT 1 FROM matrice_rbac m WHERE m.role_id = r.id AND m.module = 'stock' AND m.action = a.action);

INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'stock', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'view' AS action UNION ALL SELECT 'mouvement') a
WHERE r.nom = 'pharmacien'
  AND NOT EXISTS (SELECT 1 FROM matrice_rbac m WHERE m.role_id = r.id AND m.module = 'stock' AND m.action = a.action);

-- 7. RBAC - module "equipements" : gestionnaire (complet), admins (complet).
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'equipements', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'view' AS action UNION ALL SELECT 'create' UNION ALL SELECT 'update' UNION ALL SELECT 'nettoyage') a
WHERE r.nom IN ('gestionnaire_stock', 'super_administrateur', 'administrateur_etablissement')
  AND NOT EXISTS (SELECT 1 FROM matrice_rbac m WHERE m.role_id = r.id AND m.module = 'equipements' AND m.action = a.action);
