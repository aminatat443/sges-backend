-- =====================================================================================
-- "Dossier medical a creer" (17/07/2026) : le secretaire ne cree pas de dossier medical. Quand
-- il ouvre une consultation ou un RDV pour un patient dont le dossier medical n'est pas encore
-- etabli, le medecin doit en etre informe pour le creer/completer. On ajoute un indicateur
-- persistant `dossier_medical_complet` (0 = a creer, 1 = etabli). Il passe a 1 des qu'un medecin
-- cloture une consultation du patient (le dossier est alors documente).
-- =====================================================================================

ALTER TABLE patients
    ADD COLUMN dossier_medical_complet TINYINT(1) NOT NULL DEFAULT 0 AFTER statut;

-- Backfill : tout patient ayant deja au moins une consultation cloturee est considere comme
-- disposant d'un dossier medical etabli.
UPDATE patients p
SET p.dossier_medical_complet = 1
WHERE EXISTS (
    SELECT 1 FROM consultations c
    WHERE c.patient_id = p.id AND c.statut = 'cloturee' AND c.deleted_at IS NULL
);
