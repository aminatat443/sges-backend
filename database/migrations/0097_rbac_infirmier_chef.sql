-- L'infirmier chef herite des permissions actuelles de l'infirmier (role 6), donc deja
-- recentrees sur les soins (rendez-vous / consultations / liste d'attente retires en 0094).
INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT (SELECT id FROM roles WHERE nom = 'infirmier_chef'), module, action, autorise
FROM matrice_rbac
WHERE role_id = 6 AND deleted_at IS NULL;
