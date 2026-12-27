-- Complete la matrice RBAC du role `comptable` (2.5) : le module `assurances` a ete seede
-- (0033) mais `patients.view` a ete omis, alors que c'est un prealable verifie par tous les
-- controleurs de sous-ressources patient (`Controller::trouverPatientAutorise()`), au meme
-- titre que le role `caissier` deja autorise pour la meme raison (2.1).
INSERT INTO matrice_rbac (role_id, module, action, autorise)
SELECT r.id, 'patients', 'view', 1
FROM roles r
WHERE r.nom = 'comptable';
