-- =====================================================================================
-- Portail patient - Phase 2 (18/07/2026) : ouverture de la prise de rendez-vous EN LIGNE pour les
-- praticiens du CHU Novacare (etab 5). On active `reservable_en_ligne` et on ajoute un tarif de consultation
-- indicatif par praticien (colonne `tarif_consultation`). L'urgentiste est exclu : les urgences ne se
-- prennent pas en ligne. Les creneaux libres restent calcules a partir des disponibilites existantes.
-- =====================================================================================

ALTER TABLE ressources_planifiables
    ADD COLUMN tarif_consultation DECIMAL(10,2) NULL AFTER reservable_en_ligne;

UPDATE ressources_planifiables r
JOIN utilisateurs u ON u.id = r.reference_id
JOIN roles ro ON ro.id = u.role_id
SET r.reservable_en_ligne = 1,
    r.tarif_consultation = CASE ro.nom
        WHEN 'chirurgien' THEN 8000
        WHEN 'medecin_specialiste' THEN 6000
        WHEN 'sage_femme' THEN 4000
        ELSE 5000
    END,
    r.updated_at = NOW()
WHERE r.etablissement_id = 5
  AND r.type = 'professionnel'
  AND r.deleted_at IS NULL
  AND ro.nom <> 'urgentiste';
