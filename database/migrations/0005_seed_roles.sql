INSERT INTO roles (nom, description) VALUES
    ('super_administrateur', 'Acces total a la plateforme, tous les etablissements'),
    ('administrateur_etablissement', 'Acces total, limite a son etablissement'),
    ('directeur', 'Acces en lecture selon permissions, son etablissement'),
    ('medecin', 'Acces a ses patients et consultations'),
    ('chirurgien', 'Acces aux operations qui lui sont affectees'),
    ('infirmier', 'Lecture des dossiers autorises, ajout d''observations'),
    ('secretaire', 'Gestion des patients et des rendez-vous'),
    ('caissier', 'Paiements, factures, tickets de caisse'),
    ('patient', 'Acces uniquement a son dossier');
