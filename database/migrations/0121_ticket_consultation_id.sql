-- =====================================================================================
-- Encaissement pilote par la consultation (17/07/2026) : quand le secretariat cree une consultation,
-- le caissier (guichetier comptable) recoit un resume et doit encaisser le ticket correspondant. On
-- relie donc le ticket a la consultation via `consultation_id`, ce qui permet de lister les
-- consultations "a encaisser" (sans ticket paye) et d'eviter les doubles encaissements.
-- =====================================================================================

ALTER TABLE tickets_admission
    ADD COLUMN consultation_id INT UNSIGNED NULL AFTER rendez_vous_id,
    ADD INDEX idx_tickets_consultation (consultation_id);
