-- Examens auto-routes (22/07/2026) : a la prescription, l'examen est directement route vers son service
-- (Radiologie / IRM / Laboratoire) avec un creneau libre attribue automatiquement. Le secretariat ne
-- planifie plus les examens : on retire la permission `examens.planifier` au secretaire et a l'agent
-- d'accueil (les administrateurs la conservent pour d'eventuels ajustements).
UPDATE matrice_rbac m
JOIN roles r ON r.id = m.role_id
SET m.autorise = 0
WHERE m.module = 'examens' AND m.action = 'planifier'
  AND r.nom IN ('secretaire', 'agent_accueil');
