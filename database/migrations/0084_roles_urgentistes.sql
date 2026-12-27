-- Nouveaux roles du module Urgences (3.9-C) : medecin urgentiste et infirmier urgentiste.
INSERT INTO roles (nom, description) VALUES
    ('urgentiste', 'Medecin urgentiste : prise en charge des passages aux urgences'),
    ('infirmier_urgentiste', 'Infirmier urgentiste : triage et soins aux urgences');
