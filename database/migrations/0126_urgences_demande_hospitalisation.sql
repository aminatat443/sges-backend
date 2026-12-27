-- =====================================================================================
-- Orientation depuis les urgences (18/07/2026) : le medecin urgentiste ne transfere plus lui-meme le
-- patient. Il DEMANDE le transfert en hospitalisation (nouvelle action `urgences.demander_hospitalisation`)
-- ce qui notifie l'infirmier(e) urgentiste en chef, seul habilite a realiser le transfert
-- (`urgences.hospitaliser`, migration 0125) en choisissant le lit disponible. On trace l'horodatage de
-- la demande pour l'afficher a l'infirmier.
-- =====================================================================================

ALTER TABLE passages_urgences
    ADD COLUMN hospitalisation_demandee_at DATETIME NULL AFTER hospitalisation_id;

INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'urgences', 'demander_hospitalisation', 1, NOW(), NOW()
FROM roles r
WHERE r.nom = 'urgentiste'
  AND NOT EXISTS (
      SELECT 1 FROM matrice_rbac m
      WHERE m.role_id = r.id AND m.module = 'urgences' AND m.action = 'demander_hospitalisation'
  );
