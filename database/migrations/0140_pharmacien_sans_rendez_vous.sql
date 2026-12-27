-- Le pharmacien ne gere pas les rendez-vous ni la salle d'attente (CLAUDE.md §11 : ordonnances
-- uniquement). On retire sa permission `rendez_vous`, ce qui masque les menus « Rendez-vous » et
-- « Salle d'attente » (tous deux conditionnes par cette permission) et bloque l'acces direct aux routes.
UPDATE matrice_rbac m
    JOIN roles r ON r.id = m.role_id
    SET m.autorise = 0
    WHERE r.nom = 'pharmacien' AND m.module = 'rendez_vous';
