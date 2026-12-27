-- Antecedents automatiques (13/07/2026) : nouvelle categorie 'diagnostic' pour les
-- antecedents crees automatiquement a la cloture d'une consultation avec diagnostic.
ALTER TABLE antecedents
    MODIFY COLUMN categorie ENUM('maladie_chronique','chirurgie','antecedent_familial','psychiatrique','obstetrical','diagnostic') NOT NULL;
