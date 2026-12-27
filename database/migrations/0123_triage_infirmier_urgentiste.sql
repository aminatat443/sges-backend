-- =====================================================================================
-- Le triage des patients aux urgences est realise par l'infirmier(e) urgentiste, pas par le medecin
-- urgentiste (17/07/2026). On revoque `urgences.trier` pour le role `urgentiste` (medecin). Le
-- medecin conserve la prise en charge (`prendre_en_charge`) ; l'infirmier urgentiste (et l'infirmier
-- chef) conservent le triage. Soft delete (autorise = 0) pour rester reversible.
-- =====================================================================================

UPDATE matrice_rbac m
JOIN roles r ON r.id = m.role_id
SET m.autorise = 0, m.deleted_at = NOW(), m.updated_at = NOW()
WHERE r.nom = 'urgentiste' AND m.module = 'urgences' AND m.action = 'trier' AND m.deleted_at IS NULL;
