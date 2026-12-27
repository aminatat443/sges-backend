-- =====================================================================================
-- Authenticite du recu (21/07/2026) : chaque ticket recoit un code de verification aleatoire. Le QR
-- imprime sur le recu encode une URL publique /ticket/verifier?t=<numero>&c=<code> permettant au vigile
-- de confirmer que le recu est authentique (numero + code doivent correspondre, ticket paye).
-- =====================================================================================

ALTER TABLE tickets_admission
    ADD COLUMN code_verification VARCHAR(32) NULL AFTER numero_transaction;
