-- L'infirmier urgentiste herite des permissions de l'infirmier (role 6).
INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT (SELECT id FROM roles WHERE nom = 'infirmier_urgentiste'), module, action, autorise
FROM matrice_rbac
WHERE role_id = 6 AND deleted_at IS NULL;
