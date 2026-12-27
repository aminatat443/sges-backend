ALTER TABLE ressources_planifiables
    ADD COLUMN reservable_en_ligne TINYINT(1) NOT NULL DEFAULT 0 AFTER duree_creneau_minutes;
