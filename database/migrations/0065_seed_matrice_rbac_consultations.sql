INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'consultations' AS module, 'view' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'consultations', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'consultations', 'view', 'directeur'
    UNION ALL SELECT 'consultations', 'view', 'medecin'
    UNION ALL SELECT 'consultations', 'view', 'chirurgien'
    UNION ALL SELECT 'consultations', 'view', 'infirmier'
    UNION ALL SELECT 'consultations', 'view', 'sage_femme'
    UNION ALL SELECT 'consultations', 'create', 'medecin'
    UNION ALL SELECT 'consultations', 'create', 'chirurgien'
    UNION ALL SELECT 'consultations', 'create', 'sage_femme'
    UNION ALL SELECT 'consultations', 'update', 'medecin'
    UNION ALL SELECT 'consultations', 'update', 'chirurgien'
    UNION ALL SELECT 'consultations', 'update', 'sage_femme'
    UNION ALL SELECT 'consultations', 'constantes', 'infirmier'
    UNION ALL SELECT 'consultations', 'constantes', 'medecin'
    UNION ALL SELECT 'consultations', 'constantes', 'chirurgien'
    UNION ALL SELECT 'consultations', 'constantes', 'sage_femme'
    UNION ALL SELECT 'consultations', 'cloturer', 'medecin'
    UNION ALL SELECT 'consultations', 'cloturer', 'chirurgien'
    UNION ALL SELECT 'consultations', 'cloturer', 'sage_femme'
    UNION ALL SELECT 'consultations', 'corriger', 'medecin'
    UNION ALL SELECT 'consultations', 'corriger', 'chirurgien'
    UNION ALL SELECT 'consultations', 'corriger', 'sage_femme'
) m
WHERE r.nom = m.role_nom;
