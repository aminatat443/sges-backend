-- L'infirmier consulte tout le dossier patient mais ne le modifie pas (15/07/2026) :
-- retrait Soft Delete des permissions d'ecriture sur le patient et ses sous-modules.
-- La vue (view) est conservee partout, ainsi que l'administration des soins (traitements)
-- et l'organisation des transferts (organises, jamais signes electroniquement par l'infirmier).
UPDATE matrice_rbac SET deleted_at = NOW()
WHERE role_id = 6
  AND deleted_at IS NULL
  AND (
    (module = 'patients' AND action IN ('create', 'update'))
    OR (module IN ('allergies', 'antecedents', 'contacts_urgence', 'vaccinations') AND action = 'create')
    OR (module = 'documents' AND action IN ('create', 'update'))
  );
