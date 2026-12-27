-- Lien optionnel sur les notifications du personnel : permet de cliquer une notification pour aller
-- vers la page de detail concernee (ex. un paiement -> la gestion financiere). 22/07/2026.
ALTER TABLE notifications
    ADD COLUMN lien VARCHAR(255) NULL AFTER type;
