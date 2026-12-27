INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'patients' AS module, 'restaurer' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'patients', 'restaurer', 'administrateur_etablissement'
    UNION ALL SELECT 'patients', 'anonymiser', 'super_administrateur'
    UNION ALL SELECT 'patients', 'anonymiser', 'administrateur_etablissement'
    UNION ALL SELECT 'patients', 'declarer_deces', 'super_administrateur'
    UNION ALL SELECT 'patients', 'declarer_deces', 'administrateur_etablissement'
    UNION ALL SELECT 'patients', 'declarer_deces', 'medecin'
    UNION ALL SELECT 'fusions', 'view', 'super_administrateur'
    UNION ALL SELECT 'fusions', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'fusions', 'creer', 'super_administrateur'
    UNION ALL SELECT 'fusions', 'creer', 'administrateur_etablissement'
    UNION ALL SELECT 'transferts', 'view', 'super_administrateur'
    UNION ALL SELECT 'transferts', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'transferts', 'view', 'directeur'
    UNION ALL SELECT 'transferts', 'view', 'medecin'
    UNION ALL SELECT 'transferts', 'view', 'chirurgien'
    UNION ALL SELECT 'transferts', 'view', 'infirmier'
    UNION ALL SELECT 'transferts', 'view', 'secretaire'
    UNION ALL SELECT 'transferts', 'view', 'agent_accueil'
    UNION ALL SELECT 'transferts', 'creer', 'super_administrateur'
    UNION ALL SELECT 'transferts', 'creer', 'administrateur_etablissement'
    UNION ALL SELECT 'transferts', 'creer', 'medecin'
    UNION ALL SELECT 'transferts', 'repondre', 'super_administrateur'
    UNION ALL SELECT 'transferts', 'repondre', 'administrateur_etablissement'
    UNION ALL SELECT 'transferts', 'repondre', 'medecin'
) m
WHERE r.nom = m.role_nom;
