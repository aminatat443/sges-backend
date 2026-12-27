-- Retrait des modules Rendez-vous, Salle d'attente (via rendez_vous), Liste d'attente et
-- Consultations de l'interface de l'infirmier (role 6), demande utilisateur du 14/07/2026.
-- Soft delete des permissions (aucune suppression physique) : l'infirmier se concentre sur
-- les soins (Traitements) et les patients hospitalises.
UPDATE matrice_rbac SET deleted_at = NOW()
WHERE role_id = 6
  AND module IN ('rendez_vous', 'liste_attente', 'consultations')
  AND deleted_at IS NULL;
