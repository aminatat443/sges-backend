-- Visite guidee du portail patient : indicateur « premiere connexion » (21/07/2026).
-- Passe a 1 une fois la visite guidee vue ou ignoree, pour ne plus l'afficher ensuite.
ALTER TABLE patients
    ADD COLUMN onboarding_vu TINYINT(1) NOT NULL DEFAULT 0 AFTER compte_actif;
