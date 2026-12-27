-- =====================================================================================
-- Transfert d'un patient des urgences vers une hospitalisation (18/07/2026) : c'est l'infirmier(e)
-- urgentiste qui prononce l'admission, pas le medecin urgentiste. On separe donc l'hospitalisation
-- (nouvelle action `urgences.hospitaliser`, accordee a l'infirmier urgentiste) de la sortie a
-- domicile (`urgences.cloturer`, conservee au medecin urgentiste). Le medecin ne voit plus le
-- formulaire de transfert vers l'hospitalisation.
-- =====================================================================================

INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'urgences', 'hospitaliser', 1, NOW(), NOW()
FROM roles r
WHERE r.nom = 'infirmier_urgentiste'
  AND NOT EXISTS (
      SELECT 1 FROM matrice_rbac m
      WHERE m.role_id = r.id AND m.module = 'urgences' AND m.action = 'hospitaliser'
  );
