-- Refonte lits/chambres (22/07/2026) : un LIT est desormais seulement `disponible` ou `occupe`.
-- Les etats « nettoyage » et « hors service » appartiennent a la CHAMBRE (une chambre en nettoyage /
-- hors service rend tous ses lits indisponibles). Le statut « reserve » du lit est supprime.

-- 1. Statut de la chambre.
ALTER TABLE chambres
    ADD COLUMN statut ENUM('active', 'nettoyage', 'hors_service') NOT NULL DEFAULT 'active' AFTER type_chambre;

-- 2. Migrer les etats de lit vers la chambre (hors service prioritaire sur nettoyage).
UPDATE chambres c
    JOIN lits l ON l.chambre_id = c.id AND l.deleted_at IS NULL AND l.statut = 'hors_service'
    SET c.statut = 'hors_service';
UPDATE chambres c
    JOIN lits l ON l.chambre_id = c.id AND l.deleted_at IS NULL AND l.statut = 'nettoyage'
    SET c.statut = 'nettoyage'
    WHERE c.statut = 'active';

-- 3. Remettre a `disponible` les lits qui n'etaient pas occupes (reserve / nettoyage / hors_service).
UPDATE lits SET statut = 'disponible'
    WHERE statut IN ('reserve', 'nettoyage', 'hors_service') AND deleted_at IS NULL;

-- 4. Reduire l'enum des lits.
ALTER TABLE lits
    MODIFY COLUMN statut ENUM('disponible', 'occupe') NOT NULL DEFAULT 'disponible';
