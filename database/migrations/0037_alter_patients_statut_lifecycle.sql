ALTER TABLE patients MODIFY statut ENUM('actif', 'archive', 'decede', 'anonymise') NOT NULL DEFAULT 'actif';
