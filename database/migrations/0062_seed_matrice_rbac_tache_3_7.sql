INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'indisponibilites' AS module, 'view' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'indisponibilites', 'view', 'administrateur_etablissement'
    UNION ALL SELECT 'indisponibilites', 'view', 'directeur'
    UNION ALL SELECT 'indisponibilites', 'view', 'medecin'
    UNION ALL SELECT 'indisponibilites', 'view', 'chirurgien'
    UNION ALL SELECT 'indisponibilites', 'view', 'infirmier'
    UNION ALL SELECT 'indisponibilites', 'view', 'secretaire'
    UNION ALL SELECT 'indisponibilites', 'view', 'agent_accueil'
    UNION ALL SELECT 'indisponibilites', 'view', 'sage_femme'
    UNION ALL SELECT 'indisponibilites', 'view', 'agent_vaccinateur'
    UNION ALL SELECT 'indisponibilites', 'view', 'laborantin'
    UNION ALL SELECT 'indisponibilites', 'view', 'pharmacien'
    UNION ALL SELECT 'indisponibilites', 'create', 'super_administrateur'
    UNION ALL SELECT 'indisponibilites', 'create', 'administrateur_etablissement'
    UNION ALL SELECT 'indisponibilites', 'create', 'medecin'
    UNION ALL SELECT 'indisponibilites', 'desactiver', 'super_administrateur'
    UNION ALL SELECT 'indisponibilites', 'desactiver', 'administrateur_etablissement'
    UNION ALL SELECT 'indisponibilites', 'desactiver', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'serie', 'super_administrateur'
    UNION ALL SELECT 'rendez_vous', 'serie', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'serie', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'serie', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'serie', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'serie', 'infirmier'
    UNION ALL SELECT 'rendez_vous', 'urgence', 'super_administrateur'
    UNION ALL SELECT 'rendez_vous', 'urgence', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'urgence', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'urgence', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'urgence', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'urgence', 'infirmier'
    UNION ALL SELECT 'ressources_planifiables', 'exporter_ics', 'super_administrateur'
    UNION ALL SELECT 'ressources_planifiables', 'exporter_ics', 'administrateur_etablissement'
    UNION ALL SELECT 'ressources_planifiables', 'exporter_ics', 'medecin'
) m
WHERE r.nom = m.role_nom;
