-- Planification des soins (14/07/2026) : heure de debut prevue (delai de commencement) et
-- temps d'administration (fenetre/intervalle en minutes). L'etat "en retard" est calcule
-- automatiquement quand une dose n'a pas ete administree dans sa fenetre.
ALTER TABLE actes_traitement
    ADD COLUMN heure_debut TIME NULL DEFAULT NULL AFTER frequence_par_jour,
    ADD COLUMN duree_minutes SMALLINT UNSIGNED NULL DEFAULT NULL AFTER heure_debut;
