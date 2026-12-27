-- RBAC du module `traitements` (3.9-D).
-- view : roles cliniques, coordination et pharmacien (1,2,3,4,5,6,7,11,14 + urgentistes).
-- create/update/statut (prescrire, suspendre, terminer, arreter, renouveler) :
--   medecins, chirurgiens, sage-femme, urgentiste, administrateurs.
-- administrer : infirmiers, sage-femme, medecins, chirurgiens, urgentistes, administrateurs.
INSERT INTO matrice_rbac (role_id, module, action, autorise) VALUES
    (1, 'traitements', 'view', 1), (2, 'traitements', 'view', 1), (3, 'traitements', 'view', 1),
    (4, 'traitements', 'view', 1), (5, 'traitements', 'view', 1), (6, 'traitements', 'view', 1),
    (7, 'traitements', 'view', 1), (11, 'traitements', 'view', 1), (14, 'traitements', 'view', 1),
    ((SELECT id FROM roles WHERE nom = 'urgentiste'), 'traitements', 'view', 1),
    ((SELECT id FROM roles WHERE nom = 'infirmier_urgentiste'), 'traitements', 'view', 1),
    (1, 'traitements', 'create', 1), (2, 'traitements', 'create', 1), (4, 'traitements', 'create', 1),
    (5, 'traitements', 'create', 1), (11, 'traitements', 'create', 1),
    ((SELECT id FROM roles WHERE nom = 'urgentiste'), 'traitements', 'create', 1),
    (1, 'traitements', 'update', 1), (2, 'traitements', 'update', 1), (4, 'traitements', 'update', 1),
    (5, 'traitements', 'update', 1), (11, 'traitements', 'update', 1),
    ((SELECT id FROM roles WHERE nom = 'urgentiste'), 'traitements', 'update', 1),
    (1, 'traitements', 'statut', 1), (2, 'traitements', 'statut', 1), (4, 'traitements', 'statut', 1),
    (5, 'traitements', 'statut', 1), (11, 'traitements', 'statut', 1),
    ((SELECT id FROM roles WHERE nom = 'urgentiste'), 'traitements', 'statut', 1),
    (1, 'traitements', 'administrer', 1), (2, 'traitements', 'administrer', 1),
    (4, 'traitements', 'administrer', 1), (5, 'traitements', 'administrer', 1),
    (6, 'traitements', 'administrer', 1), (11, 'traitements', 'administrer', 1),
    ((SELECT id FROM roles WHERE nom = 'urgentiste'), 'traitements', 'administrer', 1),
    ((SELECT id FROM roles WHERE nom = 'infirmier_urgentiste'), 'traitements', 'administrer', 1);
