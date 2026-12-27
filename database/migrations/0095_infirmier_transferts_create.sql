-- L'infirmier (role 6) peut organiser un transfert de patient / de dossier medical
-- (14/07/2026). La fiche de transfert doit ensuite etre imprimee et signee manuellement
-- sur papier par le medecin responsable (aucune signature electronique cote infirmier).
INSERT INTO matrice_rbac (role_id, module, action, autorise) VALUES
    (6, 'transferts', 'create', 1);
