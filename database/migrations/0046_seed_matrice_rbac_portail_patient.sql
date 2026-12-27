INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'portail_patient' AS module, 'view' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'portail_patient', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'portail_patient', 'view', 'directeur'
    UNION ALL SELECT 'portail_patient', 'view', 'medecin'
    UNION ALL SELECT 'portail_patient', 'view', 'secretaire'
    UNION ALL SELECT 'portail_patient', 'view', 'agent_accueil'
    UNION ALL SELECT 'portail_patient', 'create', 'super_administrateur'
    UNION ALL SELECT 'portail_patient', 'create', 'administrateur_etablissement'
    UNION ALL SELECT 'portail_patient', 'create', 'secretaire'
    UNION ALL SELECT 'portail_patient', 'create', 'agent_accueil'
    UNION ALL SELECT 'portail_patient', 'reinitialiser_mot_de_passe', 'super_administrateur'
    UNION ALL SELECT 'portail_patient', 'reinitialiser_mot_de_passe', 'administrateur_etablissement'
    UNION ALL SELECT 'portail_patient', 'reinitialiser_mot_de_passe', 'secretaire'
    UNION ALL SELECT 'portail_patient', 'reinitialiser_mot_de_passe', 'agent_accueil'
    UNION ALL SELECT 'portail_patient', 'desactiver', 'super_administrateur'
    UNION ALL SELECT 'portail_patient', 'desactiver', 'administrateur_etablissement'
) m
WHERE r.nom = m.role_nom;
