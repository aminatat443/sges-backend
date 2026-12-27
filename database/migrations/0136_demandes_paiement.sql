-- Encaissement present iel par QR (22/07/2026). Le caissier genere une demande de paiement mobile ;
-- le patient scanne le QR affiche a l'accueil, paie (Wave / Orange Money simule), et le ticket est cree
-- + le caissier notifie automatiquement, sans saisie de numero de transaction.
CREATE TABLE IF NOT EXISTS demandes_paiement (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(40) NOT NULL,
    etablissement_id INT UNSIGNED NOT NULL,
    consultation_id INT UNSIGNED NULL,
    patient_id INT UNSIGNED NOT NULL,
    caissier_id INT UNSIGNED NOT NULL,
    montant DECIMAL(10, 2) NOT NULL,
    mode_paiement ENUM('wave', 'orange_money') NOT NULL,
    statut ENUM('en_attente', 'paye', 'expire') NOT NULL DEFAULT 'en_attente',
    ticket_id INT UNSIGNED NULL,
    numero_transaction VARCHAR(50) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_demande_code (code),
    KEY idx_demande_caissier (caissier_id, statut)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
