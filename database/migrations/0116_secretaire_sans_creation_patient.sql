-- =====================================================================================
-- Le secretaire medical ne cree PAS de dossier medical patient (17/07/2026). On revoque
-- `patients.create` pour le role `secretaire`. Quand un patient se presente sans dossier, la
-- creation du dossier revient au medecin (signale a la consultation). L'agent d'accueil et les
-- medecins conservent la creation. Soft delete (autorise = 0) pour rester reversible.
-- =====================================================================================

UPDATE matrice_rbac m
JOIN roles r ON r.id = m.role_id
SET m.autorise = 0, m.deleted_at = NOW(), m.updated_at = NOW()
WHERE m.module = 'patients' AND m.action = 'create'
  AND r.nom = 'secretaire' AND m.deleted_at IS NULL;
