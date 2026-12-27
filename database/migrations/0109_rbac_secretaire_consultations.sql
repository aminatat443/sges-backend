-- Le secretaire medical organise les consultations des medecins (16/07/2026) : il peut les
-- consulter et en creer (le medecin complete le dossier a la consultation). Aucun acte medical.
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'consultations', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'view' AS action UNION ALL SELECT 'create') a
WHERE r.nom IN ('secretaire', 'agent_accueil')
  AND NOT EXISTS (
      SELECT 1 FROM matrice_rbac m
      WHERE m.role_id = r.id AND m.module = 'consultations' AND m.action = a.action
  );
