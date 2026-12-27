-- RBAC Services + Hospitalisations (13/07/2026).
-- services : administration d'etablissement uniquement (1 super admin, 2 admin etab).
-- hospitalisations.view : roles cliniques et de coordination (3 directeur, 4 medecin,
-- 5 chirurgien, 6 infirmier, 7 secretaire, 11 sage-femme).
-- admettre/sortir/transferer : medecin, chirurgien, secretaire, administrateurs.
-- lit_statut (liberer apres nettoyage, reserver, hors service) : infirmier, administrateurs.
INSERT INTO matrice_rbac (role_id, module, action, autorise) VALUES
    (1, 'services', 'view', 1), (1, 'services', 'create', 1), (1, 'services', 'update', 1), (1, 'services', 'desactiver', 1),
    (2, 'services', 'view', 1), (2, 'services', 'create', 1), (2, 'services', 'update', 1), (2, 'services', 'desactiver', 1),
    (1, 'hospitalisations', 'view', 1), (2, 'hospitalisations', 'view', 1), (3, 'hospitalisations', 'view', 1),
    (4, 'hospitalisations', 'view', 1), (5, 'hospitalisations', 'view', 1), (6, 'hospitalisations', 'view', 1),
    (7, 'hospitalisations', 'view', 1), (11, 'hospitalisations', 'view', 1),
    (1, 'hospitalisations', 'admettre', 1), (2, 'hospitalisations', 'admettre', 1),
    (4, 'hospitalisations', 'admettre', 1), (5, 'hospitalisations', 'admettre', 1), (7, 'hospitalisations', 'admettre', 1),
    (1, 'hospitalisations', 'sortir', 1), (2, 'hospitalisations', 'sortir', 1),
    (4, 'hospitalisations', 'sortir', 1), (5, 'hospitalisations', 'sortir', 1),
    (1, 'hospitalisations', 'transferer', 1), (2, 'hospitalisations', 'transferer', 1),
    (4, 'hospitalisations', 'transferer', 1), (5, 'hospitalisations', 'transferer', 1), (7, 'hospitalisations', 'transferer', 1),
    (1, 'hospitalisations', 'lit_statut', 1), (2, 'hospitalisations', 'lit_statut', 1), (6, 'hospitalisations', 'lit_statut', 1);
