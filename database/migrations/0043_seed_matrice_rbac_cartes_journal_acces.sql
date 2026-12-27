INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'journal_acces_dossier' AS module, 'view' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'journal_acces_dossier', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'cartes_patients', 'view', 'super_administrateur'
    UNION ALL SELECT 'cartes_patients', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'cartes_patients', 'view', 'directeur'
    UNION ALL SELECT 'cartes_patients', 'view', 'medecin'
    UNION ALL SELECT 'cartes_patients', 'view', 'chirurgien'
    UNION ALL SELECT 'cartes_patients', 'view', 'infirmier'
    UNION ALL SELECT 'cartes_patients', 'view', 'secretaire'
    UNION ALL SELECT 'cartes_patients', 'view', 'agent_accueil'
    UNION ALL SELECT 'cartes_patients', 'view', 'sage_femme'
    UNION ALL SELECT 'cartes_patients', 'view', 'agent_vaccinateur'
    UNION ALL SELECT 'cartes_patients', 'view', 'laborantin'
    UNION ALL SELECT 'cartes_patients', 'view', 'pharmacien'
    UNION ALL SELECT 'cartes_patients', 'view', 'caissier'
    UNION ALL SELECT 'cartes_patients', 'create', 'super_administrateur'
    UNION ALL SELECT 'cartes_patients', 'create', 'administrateur_etablissement'
    UNION ALL SELECT 'cartes_patients', 'create', 'secretaire'
    UNION ALL SELECT 'cartes_patients', 'create', 'agent_accueil'
    UNION ALL SELECT 'cartes_patients', 'desactiver', 'super_administrateur'
    UNION ALL SELECT 'cartes_patients', 'desactiver', 'administrateur_etablissement'
) m
WHERE r.nom = m.role_nom;
