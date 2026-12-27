-- =====================================================================================
-- Le secretaire medical ne voit QUE les informations administratives du patient + sa carte
-- (demande utilisateur du 17/07/2026). On revoque donc l'acces en lecture aux details
-- purement medicaux : traitements, allergies, antecedents, vaccinations. Le controleur
-- PatientController::consulter et la fiche patient sont deja pilotes par ces permissions :
-- les bannieres (allergies critiques, antecedents marquants) et les tuiles correspondantes
-- disparaissent automatiquement, ne laissant que l'administratif (documents, contacts,
-- assurances, carte). Soft delete (autorise = 0) pour rester reversible (CLAUDE.md §12).
-- =====================================================================================

UPDATE matrice_rbac m
JOIN roles r ON r.id = m.role_id
SET m.autorise = 0, m.deleted_at = NOW(), m.updated_at = NOW()
WHERE r.nom = 'secretaire'
  AND m.module IN ('traitements', 'allergies', 'antecedents', 'vaccinations')
  AND m.action = 'view'
  AND m.deleted_at IS NULL;
