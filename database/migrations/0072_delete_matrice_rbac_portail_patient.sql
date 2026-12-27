-- Suppression du Portail Patient (10/07/2026) : retrait du module de la matrice RBAC
-- (module de gestion des comptes portail par le personnel, cree par la migration 0046).
DELETE FROM matrice_rbac WHERE module = 'portail_patient';
