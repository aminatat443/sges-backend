-- =====================================================================================
-- Urgences (#A9) - 16/07/2026 : l'enregistrement d'une nouvelle arrivee aux urgences releve
-- de l'infirmier urgentiste (chef), pas du medecin. Le medecin urgentiste CONSULTE la file
-- (dashboard) et PREND EN CHARGE (traite) les patients, mais n'enregistre plus les arrivees.
-- On revoque donc `urgences.enregistrer` pour les roles medecins (soft delete = autorise 0).
-- L'infirmier urgentiste, l'accueil et l'administration conservent l'enregistrement.
-- =====================================================================================

UPDATE matrice_rbac m
JOIN roles r ON r.id = m.role_id
SET m.autorise = 0, m.deleted_at = NOW(), m.updated_at = NOW()
WHERE m.module = 'urgences' AND m.action = 'enregistrer'
  AND r.nom IN ('urgentiste', 'medecin', 'medecin_specialiste', 'chirurgien', 'interne')
  AND m.deleted_at IS NULL;

-- Garantit que l'infirmier urgentiste dispose bien de l'enregistrement (idempotent).
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'urgences', 'enregistrer', 1, NOW(), NOW()
FROM roles r
WHERE r.nom = 'infirmier_urgentiste'
  AND NOT EXISTS (
      SELECT 1 FROM matrice_rbac m2
      WHERE m2.role_id = r.id AND m2.module = 'urgences' AND m2.action = 'enregistrer' AND m2.deleted_at IS NULL
  );
