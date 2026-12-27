-- =====================================================================================
-- Le secretaire medical peut consulter les documents du patient mais ne peut PAS modifier le
-- dossier patient (17/07/2026). On revoque `patients.update` pour le role `secretaire`. La lecture
-- (`patients.view`) et l'acces aux documents (`documents.view`) restent inchanges. Le bouton
-- "Modifier" de la fiche patient (pilote par `patients.update`) disparait automatiquement.
-- Soft delete (autorise = 0) pour rester reversible (CLAUDE.md §12).
-- =====================================================================================

UPDATE matrice_rbac m
JOIN roles r ON r.id = m.role_id
SET m.autorise = 0, m.deleted_at = NOW(), m.updated_at = NOW()
WHERE r.nom = 'secretaire' AND m.module = 'patients' AND m.action = 'update' AND m.deleted_at IS NULL;
