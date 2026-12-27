-- =====================================================================================
-- RBAC module "bloc_operatoire" (#27) - 16/07/2026
-- Le chef de chirurgie et l'infirmier major de bloc organisent le planning operatoire
-- (voir / creer / modifier / supprimer + replanification drag-drop). L'infirmier de bloc
-- consulte. Les admins ont l'acces complet.
-- =====================================================================================

INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'bloc_operatoire', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'view' AS action UNION ALL SELECT 'create' UNION ALL SELECT 'update' UNION ALL SELECT 'delete') a
WHERE r.nom IN ('chirurgien', 'infirmier_major_bloc', 'super_administrateur', 'administrateur_etablissement')
  AND NOT EXISTS (SELECT 1 FROM matrice_rbac m WHERE m.role_id = r.id AND m.module = 'bloc_operatoire' AND m.action = a.action);

-- L'infirmier de bloc consulte uniquement.
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'bloc_operatoire', 'view', 1, NOW(), NOW()
FROM roles r
WHERE r.nom = 'infirmier_bloc'
  AND NOT EXISTS (SELECT 1 FROM matrice_rbac m WHERE m.role_id = r.id AND m.module = 'bloc_operatoire' AND m.action = 'view');
