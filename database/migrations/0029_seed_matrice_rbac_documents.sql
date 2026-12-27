INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'documents' AS module, 'view' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'documents', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'documents', 'view', 'directeur'
    UNION ALL SELECT 'documents', 'view', 'medecin'
    UNION ALL SELECT 'documents', 'view', 'chirurgien'
    UNION ALL SELECT 'documents', 'view', 'infirmier'
    UNION ALL SELECT 'documents', 'view', 'secretaire'
    UNION ALL SELECT 'documents', 'view', 'agent_accueil'
    UNION ALL SELECT 'documents', 'view', 'sage_femme'
    UNION ALL SELECT 'documents', 'view', 'agent_vaccinateur'
    UNION ALL SELECT 'documents', 'view', 'laborantin'
    UNION ALL SELECT 'documents', 'view', 'pharmacien'
    UNION ALL SELECT 'documents', 'create', 'super_administrateur'
    UNION ALL SELECT 'documents', 'create', 'administrateur_etablissement'
    UNION ALL SELECT 'documents', 'create', 'medecin'
    UNION ALL SELECT 'documents', 'create', 'infirmier'
    UNION ALL SELECT 'documents', 'create', 'secretaire'
    UNION ALL SELECT 'documents', 'create', 'laborantin'
    UNION ALL SELECT 'documents', 'create', 'pharmacien'
    UNION ALL SELECT 'documents', 'update', 'super_administrateur'
    UNION ALL SELECT 'documents', 'update', 'administrateur_etablissement'
    UNION ALL SELECT 'documents', 'update', 'medecin'
    UNION ALL SELECT 'documents', 'update', 'infirmier'
    UNION ALL SELECT 'documents', 'update', 'secretaire'
    UNION ALL SELECT 'documents', 'update', 'laborantin'
    UNION ALL SELECT 'documents', 'update', 'pharmacien'
    UNION ALL SELECT 'documents', 'desactiver', 'super_administrateur'
    UNION ALL SELECT 'documents', 'desactiver', 'administrateur_etablissement'
    UNION ALL SELECT 'documents', 'desactiver', 'medecin'
) m
WHERE r.nom = m.role_nom;
