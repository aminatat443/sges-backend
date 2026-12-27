-- Permissions du module Tickets d'admission (16/07/2026) : encaissement reserve au guichet
-- (caissier / comptable) et a l'administration. Aucun acces medical implique (CLAUDE.md §11).
INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'tickets', a.action, 1, NOW(), NOW()
FROM roles r
CROSS JOIN (SELECT 'view' AS action UNION ALL SELECT 'create') a
WHERE r.nom IN ('caissier', 'comptable', 'administrateur_etablissement', 'super_administrateur');
