-- Action d'affectation des soins : reservee a l'infirmier chef et a l'administration.
-- Un infirmier simple ne voit que les soins affectes a lui (par le chef ou le prescripteur).
INSERT INTO matrice_rbac (role_id, module, action, autorise) VALUES
    (1, 'traitements', 'affecter', 1),
    (2, 'traitements', 'affecter', 1),
    ((SELECT id FROM roles WHERE nom = 'infirmier_chef'), 'traitements', 'affecter', 1);
