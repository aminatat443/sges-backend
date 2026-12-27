INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'rendez_vous' AS module, 'view' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'rendez_vous', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'view', 'directeur'
    UNION ALL SELECT 'rendez_vous', 'view', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'view', 'chirurgien'
    UNION ALL SELECT 'rendez_vous', 'view', 'infirmier'
    UNION ALL SELECT 'rendez_vous', 'view', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'view', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'view', 'sage_femme'
    UNION ALL SELECT 'rendez_vous', 'view', 'agent_vaccinateur'
    UNION ALL SELECT 'rendez_vous', 'view', 'laborantin'
    UNION ALL SELECT 'rendez_vous', 'view', 'pharmacien'
    UNION ALL SELECT 'rendez_vous', 'create', 'super_administrateur'
    UNION ALL SELECT 'rendez_vous', 'create', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'create', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'create', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'create', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'create', 'infirmier'
    UNION ALL SELECT 'rendez_vous', 'update', 'super_administrateur'
    UNION ALL SELECT 'rendez_vous', 'update', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'update', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'update', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'update', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'update', 'infirmier'
) m
WHERE r.nom = m.role_nom;
