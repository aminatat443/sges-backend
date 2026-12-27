-- =====================================================================================
-- Soins d'urgence (17/07/2026) : comme c'est une urgence, l'infirmier urgentiste note tout ce que
-- le medecin a prescrit comme soin pendant le passage (dossier de soins de l'urgence). On ajoute la
-- colonne `soins_urgence` et une action RBAC `urgences.soigner` accordee a l'infirmier urgentiste et
-- au medecin urgentiste.
-- =====================================================================================

ALTER TABLE passages_urgences
    ADD COLUMN soins_urgence TEXT NULL AFTER observations_triage;

INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'urgences', 'soigner', 1, NOW(), NOW()
FROM roles r
WHERE r.nom IN ('infirmier_urgentiste', 'urgentiste')
  AND NOT EXISTS (
      SELECT 1 FROM matrice_rbac m
      WHERE m.role_id = r.id AND m.module = 'urgences' AND m.action = 'soigner'
  );
