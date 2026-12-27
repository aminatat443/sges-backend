-- =====================================================================================
-- Module Examens / Imagerie & Laboratoire (Lot B) - 16/07/2026
-- Chaine : le medecin prescrit un examen (radio, IRM, scanner, echo, analyse) depuis la
-- consultation -> ordonnance PDF + envoi au secretariat (notification) -> le secretaire planifie
-- (planning des examens) -> le service concerne (Radiologie / IRM / Laboratoire) realise et saisit
-- le resultat -> notification + resultat au medecin prescripteur. Suivi temps reel par notifications.
-- Aucune suppression physique (soft delete via deleted_at, CLAUDE.md §12).
-- =====================================================================================

-- 1. Role radiologue (imagerie : radio / scanner / echo / IRM). Le laborantin existe deja.
INSERT INTO roles (nom, description, created_at, updated_at)
SELECT 'radiologue', 'Realisation et interpretation des examens d''imagerie (radio, scanner, echographie, IRM)', NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE nom = 'radiologue');

-- 2. Table des examens prescrits.
CREATE TABLE IF NOT EXISTS examens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    etablissement_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NOT NULL,
    consultation_id INT UNSIGNED NULL,
    prescripteur_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NULL,
    type_examen ENUM('radiographie', 'scanner', 'irm', 'echographie', 'analyse_biologique', 'autre') NOT NULL,
    indication VARCHAR(255) NULL,
    precisions TEXT NULL,
    priorite ENUM('normale', 'urgente') NOT NULL DEFAULT 'normale',
    statut ENUM('prescrit', 'planifie', 'en_cours', 'resultat_disponible', 'annule') NOT NULL DEFAULT 'prescrit',
    date_prescription DATETIME NOT NULL,
    date_planifiee DATETIME NULL,
    realise_par INT UNSIGNED NULL,
    resultat_conclusion VARCHAR(500) NULL,
    resultat_detail TEXT NULL,
    date_resultat DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    INDEX idx_examen_etablissement (etablissement_id),
    INDEX idx_examen_patient (patient_id),
    INDEX idx_examen_prescripteur (prescripteur_id),
    INDEX idx_examen_service (service_id),
    INDEX idx_examen_statut (statut),
    CONSTRAINT fk_examen_patient FOREIGN KEY (patient_id) REFERENCES patients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. RBAC module "examens".
-- 3a. Prescription (create) + consultation + annulation : praticiens prescripteurs + admins.
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'examens', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'view' AS action UNION ALL SELECT 'create' UNION ALL SELECT 'annuler') a
WHERE r.nom IN ('medecin', 'medecin_specialiste', 'chirurgien', 'interne', 'urgentiste', 'sage_femme', 'super_administrateur', 'administrateur_etablissement')
  AND NOT EXISTS (SELECT 1 FROM matrice_rbac m WHERE m.role_id = r.id AND m.module = 'examens' AND m.action = a.action);

-- 3b. Planification : secretariat medical + admins.
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'examens', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'view' AS action UNION ALL SELECT 'planifier') a
WHERE r.nom IN ('secretaire', 'agent_accueil', 'super_administrateur', 'administrateur_etablissement')
  AND NOT EXISTS (SELECT 1 FROM matrice_rbac m WHERE m.role_id = r.id AND m.module = 'examens' AND m.action = a.action);

-- 3c. Realisation + saisie de resultat : laborantin (analyses) et radiologue (imagerie) + admins.
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'examens', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'view' AS action UNION ALL SELECT 'realiser' UNION ALL SELECT 'resultat') a
WHERE r.nom IN ('laborantin', 'radiologue', 'super_administrateur', 'administrateur_etablissement')
  AND NOT EXISTS (SELECT 1 FROM matrice_rbac m WHERE m.role_id = r.id AND m.module = 'examens' AND m.action = a.action);
