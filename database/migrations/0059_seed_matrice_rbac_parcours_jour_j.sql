INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, m.module, m.action, 1
FROM roles r
CROSS JOIN (
    SELECT 'rendez_vous' AS module, 'checkin' AS action, 'super_administrateur' AS role_nom
    UNION ALL SELECT 'rendez_vous', 'checkin', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'checkin', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'checkin', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'checkin', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'checkin', 'infirmier'
    UNION ALL SELECT 'rendez_vous', 'reorganiser', 'super_administrateur'
    UNION ALL SELECT 'rendez_vous', 'reorganiser', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'reorganiser', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'reorganiser', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'reorganiser', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'reorganiser', 'infirmier'
    UNION ALL SELECT 'rendez_vous', 'appeler', 'super_administrateur'
    UNION ALL SELECT 'rendez_vous', 'appeler', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'appeler', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'appeler', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'appeler', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'appeler', 'infirmier'
    UNION ALL SELECT 'rendez_vous', 'checkout', 'super_administrateur'
    UNION ALL SELECT 'rendez_vous', 'checkout', 'administrateur_etablissement'
    UNION ALL SELECT 'rendez_vous', 'checkout', 'agent_accueil'
    UNION ALL SELECT 'rendez_vous', 'checkout', 'secretaire'
    UNION ALL SELECT 'rendez_vous', 'checkout', 'medecin'
    UNION ALL SELECT 'rendez_vous', 'checkout', 'infirmier'
) m
WHERE r.nom = m.role_nom;
