-- L'urgentiste herite des permissions du medecin (role 4) : memes modules, memes actions.
INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT (SELECT id FROM roles WHERE nom = 'urgentiste'), module, action, autorise
FROM matrice_rbac
WHERE role_id = 4 AND deleted_at IS NULL;
