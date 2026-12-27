-- =====================================================================================
-- Portail patient - Phase 4 (18/07/2026) : acces SAMU. Le personnel du SAMU se connecte au systeme
-- pour consulter EN TEMPS REEL la situation des urgences (lits d'urgence disponibles, saturation) afin
-- d'orienter les patients vers un etablissement en capacite d'accueil. Nouveau role `samu` avec une
-- unique permission `samu.view` (aucun acces medical ni aux dossiers) ; egalement accordee aux
-- administrateurs pour la supervision.
-- =====================================================================================

INSERT INTO roles (nom, description)
SELECT 'samu', 'Personnel SAMU (vue temps reel de la situation des urgences)'
WHERE NOT EXISTS (SELECT 1 FROM roles WHERE nom = 'samu');

INSERT INTO matrice_rbac (role_id, module, action, autorise, created_at, updated_at)
SELECT r.id, 'samu', 'view', 1, NOW(), NOW()
FROM roles r
WHERE r.nom IN ('samu', 'super_administrateur', 'administrateur_etablissement')
  AND NOT EXISTS (
      SELECT 1 FROM matrice_rbac m
      WHERE m.role_id = r.id AND m.module = 'samu' AND m.action = 'view'
  );
