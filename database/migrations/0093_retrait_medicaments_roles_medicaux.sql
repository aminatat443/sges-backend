-- Retrait du referentiel Medicaments de l'interface des medecins, chirurgiens et
-- urgentistes (14/07/2026, demande utilisateur) : la prescription passe par les
-- Traitements. Le referentiel reste accessible au pharmacien et a l'administration.
UPDATE matrice_rbac SET deleted_at = NOW()
WHERE module = 'referentiel_medicaments'
  AND role_id IN (4, 5, (SELECT id FROM roles WHERE nom = 'urgentiste'))
  AND deleted_at IS NULL;
