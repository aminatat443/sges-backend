-- L'infirmier (chef inclus) ne cree pas de dossier medical (16/07/2026) : seul le medecin /
-- secretaire / administration cree un patient. On retire la permission patients.create a
-- l'infirmier chef (l'infirmier simple ne l'avait deja pas). Soft delete RBAC, reversible.
UPDATE matrice_rbac SET deleted_at = NOW()
WHERE role_id = (SELECT id FROM roles WHERE nom = 'infirmier_chef')
  AND module = 'patients' AND action = 'create' AND deleted_at IS NULL;
