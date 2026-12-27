-- Corrige une incoherence introduite en migration 0039 : l'action 'creer' (francais) a ete
-- utilisee pour les modules 'fusions' et 'transferts', alors que tous les autres modules du
-- SGES utilisent 'create' (anglais, voir 'patients'/'allergies'/'antecedents'/etc.).
UPDATE matrice_rbac SET action = 'create' WHERE action = 'creer' AND module IN ('fusions', 'transferts');
