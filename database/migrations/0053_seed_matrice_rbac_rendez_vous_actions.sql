INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'rendez_vous' AS module, 'confirmer' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'rendez_vous', 'confirmer', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'confirmer', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'confirmer', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'confirmer', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'confirmer', 'infirmier'
    UNION ALL SELECT 'rendez_vous', 'annuler', 'super_administrateur'
    UNION ALL SELECT 'rendez_vous', 'annuler', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'annuler', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'annuler', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'annuler', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'annuler', 'infirmier'
    UNION ALL SELECT 'rendez_vous', 'reporter', 'super_administrateur'
    UNION ALL SELECT 'rendez_vous', 'reporter', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'reporter', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'reporter', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'reporter', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'reporter', 'infirmier'
) m
WHERE r.nom = m.role_nom;
