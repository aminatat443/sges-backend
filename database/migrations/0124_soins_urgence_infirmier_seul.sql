-- =====================================================================================
-- Les soins realises pendant le passage aux urgences sont saisis par l'INFIRMIER urgentiste, pas
-- par le medecin (17/07/2026). On revoque donc `urgences.soigner` pour le role `urgentiste` (medecin)
-- - la section "Soins et actes realises" ne s'affiche plus sur son interface. Le medecin, lui, une
-- fois la patiente hospitalisee, prescrit des traitements (module Traitements). Le role
-- `infirmier_urgentiste` conserve `urgences.soigner`. Soft delete (reversible).
-- =====================================================================================

UPDATE matrice_rbac m
JOIN roles r ON r.id = m.role_id
SET m.autorise = 0, m.deleted_at = NOW(), m.updated_at = NOW()
WHERE r.nom = 'urgentiste' AND m.module = 'urgences' AND m.action = 'soigner' AND m.deleted_at IS NULL;
