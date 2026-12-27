-- Roles specifiques a la demo CHU Novacare (16/07/2026). Chacun herite des permissions d'un
-- role de base existant (copie de matrice_rbac, comme les roles urgentiste/infirmier_urgentiste).
-- Additif : n'altere aucun role existant.

-- Medecin du Service / Specialiste : herite du medecin (peut viser/signer les consultations).
INSERT INTO roles (nom, description) VALUES ('medecin_specialiste', 'Medecin du service / specialiste (visa et cloture des dossiers)');
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT (SELECT id FROM roles WHERE nom = 'medecin_specialiste'), module, action, autorise, NOW(), NOW()
FROM matrice_rbac WHERE role_id = (SELECT id FROM roles WHERE nom = 'medecin') AND deleted_at IS NULL;

-- Interne du medecin generaliste : herite du medecin (saisie anamnese/observation en brouillon).
INSERT INTO roles (nom, description) VALUES ('interne', 'Interne assistant le medecin generaliste (saisie en brouillon)');
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT (SELECT id FROM roles WHERE nom = 'interne'), module, action, autorise, NOW(), NOW()
FROM matrice_rbac WHERE role_id = (SELECT id FROM roles WHERE nom = 'medecin') AND deleted_at IS NULL;

-- Infirmier de bloc operatoire : herite de l'infirmier.
INSERT INTO roles (nom, description) VALUES ('infirmier_bloc', 'Infirmier de bloc operatoire (check-list, soins post-op)');
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT (SELECT id FROM roles WHERE nom = 'infirmier_bloc'), module, action, autorise, NOW(), NOW()
FROM matrice_rbac WHERE role_id = (SELECT id FROM roles WHERE nom = 'infirmier') AND deleted_at IS NULL;

-- Infirmier Major de bloc / organisateur du planning operatoire : herite de l'infirmier chef.
INSERT INTO roles (nom, description) VALUES ('infirmier_major_bloc', 'Infirmier major de bloc (organisation du planning operatoire)');
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT (SELECT id FROM roles WHERE nom = 'infirmier_major_bloc'), module, action, autorise, NOW(), NOW()
FROM matrice_rbac WHERE role_id = (SELECT id FROM roles WHERE nom = 'infirmier_chef') AND deleted_at IS NULL;
