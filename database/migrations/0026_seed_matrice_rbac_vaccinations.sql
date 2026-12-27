INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'vaccinations' AS module, 'view' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'vaccinations', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'vaccinations', 'view', 'directeur'
    UNION ALL SELECT 'vaccinations', 'view', 'medecin'
    UNION ALL SELECT 'vaccinations', 'view', 'chirurgien'
    UNION ALL SELECT 'vaccinations', 'view', 'infirmier'
    UNION ALL SELECT 'vaccinations', 'view', 'secretaire'
    UNION ALL SELECT 'vaccinations', 'view', 'agent_accueil'
    UNION ALL SELECT 'vaccinations', 'view', 'sage_femme'
    UNION ALL SELECT 'vaccinations', 'view', 'agent_vaccinateur'
    UNION ALL SELECT 'vaccinations', 'create', 'super_administrateur'
    UNION ALL SELECT 'vaccinations', 'create', 'administrateur_etablissement'
    UNION ALL SELECT 'vaccinations', 'create', 'medecin'
    UNION ALL SELECT 'vaccinations', 'create', 'infirmier'
    UNION ALL SELECT 'vaccinations', 'create', 'sage_femme'
    UNION ALL SELECT 'vaccinations', 'create', 'agent_vaccinateur'
    UNION ALL SELECT 'vaccinations', 'update', 'super_administrateur'
    UNION ALL SELECT 'vaccinations', 'update', 'administrateur_etablissement'
    UNION ALL SELECT 'vaccinations', 'update', 'medecin'
    UNION ALL SELECT 'vaccinations', 'desactiver', 'super_administrateur'
    UNION ALL SELECT 'vaccinations', 'desactiver', 'administrateur_etablissement'
) m
WHERE r.nom = m.role_nom;
