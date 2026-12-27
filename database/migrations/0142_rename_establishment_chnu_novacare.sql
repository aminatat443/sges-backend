-- Rename the demo establishment without changing its code, services, or contact details.
UPDATE etablissements
SET nom = 'CHU Novacare'
WHERE id = 5
  AND code_etablissement = 'CHNU-F'
  AND nom <> 'CHU Novacare';
