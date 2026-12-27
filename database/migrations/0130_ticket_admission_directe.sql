-- =====================================================================================
-- Portail patient - Ticket d'admission directe (20/07/2026) : pour la medecine generale et la
-- sage-femme, la consultation se fait SANS rendez-vous. Le patient prend un ticket d'admission pour
-- un JOUR donne (pas d'heure) et se presente aux horaires d'ouverture. On ajoute donc a
-- `tickets_admission` le jour d'admission et le libelle du service concerne (le ticket n'est alors
-- lie ni a un rendez-vous, ni a une consultation).
-- =====================================================================================

ALTER TABLE tickets_admission
    ADD COLUMN date_admission  DATE         NULL AFTER consultation_id,
    ADD COLUMN service_libelle VARCHAR(100) NULL AFTER date_admission;
