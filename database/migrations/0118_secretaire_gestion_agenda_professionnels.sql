-- =====================================================================================
-- Le secretaire medical (et l'agent d'accueil) gerent l'AGENDA DES PROFESSIONNELS (demande
-- utilisateur du 17/07/2026) : creer une ressource "professionnel", gerer ses disponibilites et
-- indisponibilites. Le controleur RessourcePlanifiableController cantonne deja ces roles au type
-- "professionnel" (aucun acces aux salles/equipements). On ne fait qu'ajouter les permissions
-- d'ecriture manquantes (la lecture existe deja). Idempotent via NOT EXISTS.
-- =====================================================================================

-- Ressources planifiables : creation, modification, archivage, export ICS.
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'ressources_planifiables', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (
    SELECT 'create' AS action
    UNION ALL SELECT 'update'
    UNION ALL SELECT 'desactiver'
    UNION ALL SELECT 'exporter_ics'
) a
WHERE r.nom IN ('secretaire', 'agent_accueil')
  AND NOT EXISTS (
      SELECT 1 FROM matrice_rbac m
      WHERE m.role_id = r.id AND m.module = 'ressources_planifiables' AND m.action = a.action
  );

-- Disponibilites : ajout et suppression des fenetres de disponibilite.
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'disponibilites', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'create' AS action UNION ALL SELECT 'desactiver') a
WHERE r.nom IN ('secretaire', 'agent_accueil')
  AND NOT EXISTS (
      SELECT 1 FROM matrice_rbac m
      WHERE m.role_id = r.id AND m.module = 'disponibilites' AND m.action = a.action
  );

-- Indisponibilites : pose et levee des indisponibilites.
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'indisponibilites', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'create' AS action UNION ALL SELECT 'desactiver') a
WHERE r.nom IN ('secretaire', 'agent_accueil')
  AND NOT EXISTS (
      SELECT 1 FROM matrice_rbac m
      WHERE m.role_id = r.id AND m.module = 'indisponibilites' AND m.action = a.action
  );
