INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'patients' AS module, 'view' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'patients', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'patients', 'view', 'directeur'
    UNION ALL SELECT 'patients', 'view', 'medecin'
    UNION ALL SELECT 'patients', 'view', 'chirurgien'
    UNION ALL SELECT 'patients', 'view', 'infirmier'
    UNION ALL SELECT 'patients', 'view', 'secretaire'
    UNION ALL SELECT 'patients', 'view', 'agent_accueil'
    UNION ALL SELECT 'patients', 'view', 'caissier'
    UNION ALL SELECT 'patients', 'create', 'super_administrateur'
    UNION ALL SELECT 'patients', 'create', 'administrateur_etablissement'
    UNION ALL SELECT 'patients', 'create', 'medecin'
    UNION ALL SELECT 'patients', 'create', 'infirmier'
    UNION ALL SELECT 'patients', 'create', 'secretaire'
    UNION ALL SELECT 'patients', 'create', 'agent_accueil'
    UNION ALL SELECT 'patients', 'update', 'super_administrateur'
    UNION ALL SELECT 'patients', 'update', 'administrateur_etablissement'
    UNION ALL SELECT 'patients', 'update', 'medecin'
    UNION ALL SELECT 'patients', 'update', 'infirmier'
    UNION ALL SELECT 'patients', 'update', 'secretaire'
    UNION ALL SELECT 'patients', 'desactiver', 'super_administrateur'
    UNION ALL SELECT 'patients', 'desactiver', 'administrateur_etablissement'
    UNION ALL SELECT 'patients', 'desactiver', 'medecin'
) m
WHERE r.nom = m.role_nom;
