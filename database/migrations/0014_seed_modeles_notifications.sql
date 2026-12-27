INSERT INTO modeles_notifications (type_evenement, canal, objet, contenu_modele, langue) VALUES
    ('compte_cree', 'in_app', NULL, 'Bienvenue {{prenom}} ! Votre compte SGES a ete cree.', 'fr'),
    ('compte_cree', 'email', 'Votre compte SGES a ete cree', 'Bonjour {{prenom}} {{nom}},\n\nVotre compte SGES a ete cree avec succes. Vous pouvez vous connecter avec votre adresse email professionnelle.\n\nCordialement,\nSGES', 'fr'),
    ('changement_statut_compte', 'in_app', NULL, 'Le statut de votre compte SGES est desormais : {{nouveau_statut}}.', 'fr'),
    ('changement_statut_compte', 'email', 'Changement du statut de votre compte SGES', 'Bonjour {{prenom}} {{nom}},\n\nLe statut de votre compte SGES a change : {{nouveau_statut}}.\n\nCordialement,\nSGES', 'fr');
