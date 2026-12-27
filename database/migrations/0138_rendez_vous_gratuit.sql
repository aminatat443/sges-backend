-- Rendez-vous de suivi gratuit (22/07/2026) : un medecin peut programmer, en fin de consultation, un
-- rendez-vous de controle (ex. dans 7 jours). Ce RDV etant la suite d'une consultation deja payee, il
-- n'est PAS payant : le flag `gratuit` empeche l'affichage du paiement dans l'espace patient.
ALTER TABLE rendez_vous
    ADD COLUMN gratuit TINYINT(1) NOT NULL DEFAULT 0 AFTER statut;
