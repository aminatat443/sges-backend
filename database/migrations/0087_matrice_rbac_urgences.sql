-- RBAC du module `urgences` (3.9-C).
-- view : roles cliniques et de coordination (1,2,3,4,5,6,7,11) + urgentistes.
-- enregistrer (arrivee) : accueil/secretariat, infirmiers, medecins, urgentistes, administrateurs.
-- trier : infirmiers, medecins, urgentistes, administrateurs.
-- prendre_en_charge / cloturer : medecins, chirurgiens, urgentiste, administrateurs.
INSERT INTO matrice_rbac (role_id, module, action, autorise) VALUES
    (1, 'urgences', 'view', 1), (2, 'urgences', 'view', 1), (3, 'urgences', 'view', 1),
    (4, 'urgences', 'view', 1), (5, 'urgences', 'view', 1), (6, 'urgences', 'view', 1),
    (7, 'urgences', 'view', 1), (11, 'urgences', 'view', 1),
    ((SELECT id FROM roles WHERE nom = 'urgentiste'), 'urgences', 'view', 1),
    ((SELECT id FROM roles WHERE nom = 'infirmier_urgentiste'), 'urgences', 'view', 1),
    (1, 'urgences', 'enregistrer', 1), (2, 'urgences', 'enregistrer', 1), (4, 'urgences', 'enregistrer', 1),
    (5, 'urgences', 'enregistrer', 1), (6, 'urgences', 'enregistrer', 1), (7, 'urgences', 'enregistrer', 1),
    (10, 'urgences', 'enregistrer', 1),
    ((SELECT id FROM roles WHERE nom = 'urgentiste'), 'urgences', 'enregistrer', 1),
    ((SELECT id FROM roles WHERE nom = 'infirmier_urgentiste'), 'urgences', 'enregistrer', 1),
    (1, 'urgences', 'trier', 1), (2, 'urgences', 'trier', 1), (4, 'urgences', 'trier', 1), (6, 'urgences', 'trier', 1),
    ((SELECT id FROM roles WHERE nom = 'urgentiste'), 'urgences', 'trier', 1),
    ((SELECT id FROM roles WHERE nom = 'infirmier_urgentiste'), 'urgences', 'trier', 1),
    (1, 'urgences', 'prendre_en_charge', 1), (2, 'urgences', 'prendre_en_charge', 1),
    (4, 'urgences', 'prendre_en_charge', 1), (5, 'urgences', 'prendre_en_charge', 1),
    ((SELECT id FROM roles WHERE nom = 'urgentiste'), 'urgences', 'prendre_en_charge', 1),
    (1, 'urgences', 'cloturer', 1), (2, 'urgences', 'cloturer', 1),
    (4, 'urgences', 'cloturer', 1), (5, 'urgences', 'cloturer', 1),
    ((SELECT id FROM roles WHERE nom = 'urgentiste'), 'urgences', 'cloturer', 1);
