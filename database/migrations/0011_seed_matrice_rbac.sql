INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'etablissements' AS module, 'view' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'etablissements', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'etablissements', 'view', 'directeur'
    UNION ALL SELECT 'etablissements', 'create', 'super_administrateur'
    UNION ALL SELECT 'etablissements', 'update', 'super_administrateur'
    UNION ALL SELECT 'etablissements', 'update', 'administrateur_etablissement'
    UNION ALL SELECT 'etablissements', 'desactiver', 'super_administrateur'
    UNION ALL SELECT 'utilisateurs', 'view', 'super_administrateur'
    UNION ALL SELECT 'utilisateurs', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'utilisateurs', 'view', 'directeur'
    UNION ALL SELECT 'utilisateurs', 'create', 'super_administrateur'
    UNION ALL SELECT 'utilisateurs', 'create', 'administrateur_etablissement'
    UNION ALL SELECT 'utilisateurs', 'update', 'super_administrateur'
    UNION ALL SELECT 'utilisateurs', 'update', 'administrateur_etablissement'
    UNION ALL SELECT 'utilisateurs', 'desactiver', 'super_administrateur'
    UNION ALL SELECT 'utilisateurs', 'desactiver', 'administrateur_etablissement'
) m
WHERE r.nom = m.role_nom;
