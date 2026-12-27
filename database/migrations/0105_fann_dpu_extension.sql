-- =====================================================================================
-- Module demo CHU Novacare - Gynecologie-Obstetrique (16/07/2026)
-- Extension ADDITIVE du SIH existant : aucune suppression physique (CLAUDE.md §12).
-- Le "repartir sur une base propre" pour la demo se fait par ARCHIVAGE reversible
-- (deleted_at) dans le seed dedie, jamais par TRUNCATE/DROP des donnees existantes.
-- =====================================================================================

-- 1) Colonnes de l'Etat (DPU national / SENUM SA) sur les patients.
--    id_national_sante : identifiant national de sante (unique, nullable tant que non attribue).
--    dpu_status        : etat de synchronisation du Dossier Patient Unique national.
ALTER TABLE patients
    ADD COLUMN id_national_sante VARCHAR(32) NULL DEFAULT NULL AFTER numero_patient,
    ADD COLUMN dpu_status ENUM('synchronized', 'pending', 'error') NOT NULL DEFAULT 'pending' AFTER id_national_sante,
    ADD UNIQUE KEY uq_patients_id_national (id_national_sante);

-- 2) Statut de validation (chaine de commandement) sur les consultations.
--    brouillon_interne     : saisie interne/sage-femme, non visee.
--    soins_executes        : soins affectes/executes cote infirmier, en attente de visa.
--    valide_par_specialiste: vise par le Medecin du Service / Specialiste (declenche DPU).
--    valide_par_chirurgien : vise par le Chirurgien / Chef de Service (voie chirurgicale).
ALTER TABLE consultations
    ADD COLUMN statut_validation ENUM('brouillon_interne', 'soins_executes', 'valide_par_specialiste', 'valide_par_chirurgien')
        NOT NULL DEFAULT 'brouillon_interne' AFTER statut;

-- 3) Planning operatoire (table ABSENTE du schema existant : creee ici en version minimale
--    pour porter la validation chirurgien de la demo ; a enrichir par le vrai module Bloc).
CREATE TABLE planning_operatoire (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    etablissement_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NULL DEFAULT NULL,
    patient_id INT UNSIGNED NOT NULL,
    chirurgien_id INT UNSIGNED NULL DEFAULT NULL,
    organisateur_id INT UNSIGNED NULL DEFAULT NULL,
    intervention VARCHAR(255) NOT NULL,
    salle VARCHAR(64) NULL DEFAULT NULL,
    date_prevue DATETIME NOT NULL,
    duree_minutes SMALLINT UNSIGNED NULL DEFAULT NULL,
    statut ENUM('planifie', 'confirme', 'en_cours', 'termine', 'annule') NOT NULL DEFAULT 'planifie',
    statut_validation ENUM('brouillon_interne', 'soins_executes', 'valide_par_specialiste', 'valide_par_chirurgien')
        NOT NULL DEFAULT 'brouillon_interne',
    compte_rendu TEXT NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_po_etablissement (etablissement_id),
    KEY idx_po_service (service_id),
    KEY idx_po_patient (patient_id),
    KEY idx_po_chirurgien (chirurgien_id),
    KEY idx_po_date (date_prevue),
    CONSTRAINT fk_po_etablissement FOREIGN KEY (etablissement_id) REFERENCES etablissements (id),
    CONSTRAINT fk_po_service FOREIGN KEY (service_id) REFERENCES services (id),
    CONSTRAINT fk_po_patient FOREIGN KEY (patient_id) REFERENCES patients (id),
    CONSTRAINT fk_po_chirurgien FOREIGN KEY (chirurgien_id) REFERENCES utilisateurs (id),
    CONSTRAINT fk_po_organisateur FOREIGN KEY (organisateur_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Tickets d'admission + moyens de paiement locaux (Espece, Wave, Orange Money).
--    Le ticket doit etre paye avant de liberer la patiente dans la liste d'attente.
CREATE TABLE tickets_admission (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    etablissement_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NOT NULL,
    rendez_vous_id INT UNSIGNED NULL DEFAULT NULL,
    numero_ticket VARCHAR(32) NOT NULL,
    montant DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    mode_paiement ENUM('espece', 'wave', 'orange_money') NOT NULL,
    numero_transaction VARCHAR(64) NULL DEFAULT NULL,
    statut ENUM('paye', 'annule', 'rembourse') NOT NULL DEFAULT 'paye',
    encaisse_par INT UNSIGNED NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tickets_numero (numero_ticket),
    KEY idx_tickets_patient (patient_id),
    KEY idx_tickets_rdv (rendez_vous_id),
    KEY idx_tickets_etablissement (etablissement_id),
    CONSTRAINT fk_tickets_etablissement FOREIGN KEY (etablissement_id) REFERENCES etablissements (id),
    CONSTRAINT fk_tickets_patient FOREIGN KEY (patient_id) REFERENCES patients (id),
    CONSTRAINT fk_tickets_rdv FOREIGN KEY (rendez_vous_id) REFERENCES rendez_vous (id),
    CONSTRAINT fk_tickets_encaisse_par FOREIGN KEY (encaisse_par) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Journal d'envoi vers le DPU national (trace des Encounters transmis / erreurs), utile
--    au debug de la synchro et a l'affichage de l'etat (synchronized/pending/error).
CREATE TABLE dpu_journal_envois (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type_ressource ENUM('consultation', 'planning_operatoire') NOT NULL,
    ressource_id INT UNSIGNED NOT NULL,
    patient_id INT UNSIGNED NOT NULL,
    envoye_par INT UNSIGNED NULL DEFAULT NULL,
    nonce VARCHAR(64) NOT NULL,
    code_http SMALLINT UNSIGNED NULL DEFAULT NULL,
    reference_dpu VARCHAR(64) NULL DEFAULT NULL,
    message TEXT NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_dpu_ressource (type_ressource, ressource_id),
    KEY idx_dpu_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
