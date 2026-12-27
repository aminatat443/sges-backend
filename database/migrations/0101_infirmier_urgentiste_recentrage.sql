-- L'infirmier urgentiste est recentre sur les urgences (15/07/2026) : retrait Soft Delete
-- des modules consultations, rendez-vous et liste d'attente de son interface,
-- comme pour l'infirmier (migration 0094).
UPDATE matrice_rbac SET deleted_at = NOW()
WHERE role_id = (SELECT id FROM roles WHERE nom = 'infirmier_urgentiste')
  AND deleted_at IS NULL
  AND module IN ('consultations', 'rendez_vous', 'liste_attente');
