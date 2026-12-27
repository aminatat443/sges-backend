-- Action RBAC pour activer/desactiver la confidentialite d'un dossier patient :
-- medecin (4) et chirurgien (5) peuvent verrouiller (ils deviennent referents),
-- super administrateur (1) et administrateur d'etablissement (2) peuvent aussi deverrouiller.
INSERT INTO matrice_rbac (role_id, module, action, autorise) VALUES
    (1, 'patients', 'confidentialite', 1),
    (2, 'patients', 'confidentialite', 1),
    (4, 'patients', 'confidentialite', 1),
    (5, 'patients', 'confidentialite', 1);
