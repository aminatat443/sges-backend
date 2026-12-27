-- Suppression du Portail Patient (10/07/2026) : le role "patient" n'a plus de raison d'etre
-- (le patient n'est pas un utilisateur du systeme). Soft Delete (CLAUDE.md §12) : aucun
-- utilisateur ne porte ce role, aucune ligne matrice_rbac ne le reference.
UPDATE roles SET deleted_at = NOW() WHERE nom = 'patient' AND deleted_at IS NULL;
