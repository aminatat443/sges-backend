-- =====================================================================================
-- Portail patient (18/07/2026) : reintroduction d'un compte patient permettant au patient de se
-- connecter au site public CHU Novacare pour prendre RDV, acheter un ticket, consulter ses documents.
-- Le patient reste rattache a la table `patients` (aucun acces au back-office) ; on ajoute seulement
-- les colonnes d'authentification. Un patient dont `mot_de_passe` (ou `google_id`) est renseigne
-- possede un compte portail ; les autres restent de simples dossiers crees par le personnel.
-- =====================================================================================

ALTER TABLE patients
    ADD COLUMN mot_de_passe   VARCHAR(255) NULL     AFTER email,
    ADD COLUMN auth_provider  VARCHAR(20)  NULL     AFTER mot_de_passe,
    ADD COLUMN google_id      VARCHAR(100) NULL     AFTER auth_provider,
    ADD COLUMN compte_actif   TINYINT(1)   NOT NULL DEFAULT 1 AFTER google_id,
    ADD COLUMN derniere_connexion DATETIME NULL     AFTER compte_actif;

-- Recherche du compte a la connexion (email) et rattachement Google.
CREATE INDEX idx_patients_email_compte ON patients (email);
CREATE INDEX idx_patients_google_id ON patients (google_id);
