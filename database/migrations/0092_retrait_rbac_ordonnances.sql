-- Suppression totale du module Prescriptions (14/07/2026, decision utilisateur, 3.9-D) :
-- retrait Soft Delete de toutes les permissions du module. Les tables ordonnances /
-- medicaments_ordonnance restent en base (aucune suppression physique de donnees).
UPDATE matrice_rbac SET deleted_at = NOW()
WHERE module = 'ordonnances' AND deleted_at IS NULL;
