-- Observation medicale sur un soin (15/07/2026) : le medecin peut ajouter une observation
-- sur un acte du traitement, tracee dans le journal des administrations (statut dedie),
-- et l'infirmier referent est notifie. On etend l'enum de statut sans toucher aux valeurs
-- existantes ('administre' compte seul dans l'avancement, 'observation' n'y compte pas).
ALTER TABLE administrations_traitement
    MODIFY statut ENUM('administre', 'probleme', 'observation') NOT NULL DEFAULT 'administre';
