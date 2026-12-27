# Documentation historique du workspace SGES

Ce fichier conserve les informations de l'ancien README racine. Il ne definit plus la
structure actuelle ni les instructions de deploiement; consulter `README.md` et `docs/`.

Le code applicatif est organise en deux dossiers:

- `frontend/`: interface web, ressources publiques et prototypes HTML;
- `backend/`: API REST et application MVC historique (`backend/legacy/`).

La racine du workspace ne contient que `backend/` et `frontend/`. Les chemins historiques ci-dessous ont ete conserves a titre de reference.

## Architecture PostgreSQL / API

La migration est repartie entre:

- `frontend/`: applications statiques HTML/CSS/JavaScript vanilla;
- `backend/`: API PHP REST avec PostgreSQL;
- `database/postgresql/`: conversion du dump, import et verification;
- `database/postgresql/sges_postgresql.sql`: SQL PostgreSQL genere depuis `database/legacy/sges.sql`.

La base MySQL `sges.sql` reste intacte jusqu'a validation complete de la migration.

Systeme de Gestion des Etablissements de Sante du Senegal.

Plateforme web professionnelle destinee aux etablissements de sante (hopitaux, cliniques, centres de sante, cabinets medicaux). Le back-office gere les patients, dossiers medicaux, rendez-vous, consultations, hospitalisations, urgences, traitements et facturation. Le portail patient public est en cours de migration vers le frontend statique.



- Stack historique : PHP 8.3 / MySQL (architecture MVC), CSS personnalise selon le Design System SGES (`docs/DESIGN_CHARTER.md`), Bootstrap 5 en usage restreint (modales, toasts, alertes, grille).
- Regles du projet : `CLAUDE.md`. Specifications, schema, API, securite et etat d'avancement : dossier `docs/` (`docs/STATUS.md` pour l'avancement).

## Demarrage local

1. Demarrer Apache et PostgreSQL selon la configuration locale.
2. Servir `frontend/public/` comme document root du MVC historique.

   > Les anciennes regles Apache du workspace sont conservees dans
   > `config/apache-root.htaccess`; elles ne sont pas actives a la racine.

## Comptes de demonstration

### Demo CHU Novacare - Hopital multi-services

Les comptes ci-dessous sont des donnees de demonstration locales. Aucun mot de passe de demonstration n'est publie dans ce depot.

Le CHU Novacare (etablissement id 5) est organise en services realistes (refonte du 17/07/2026, seed
`database/seeds/seed_fann_complet.php`). **Chaque compte est un MODELE de son service** : tout autre
compte du meme role dans le meme service aura la meme interface. Le service Gynecologie-Obstetrique a
ete retire au profit des services ci-dessous.

#### Comptes recommandes pour une demo rapide

| Fonction | Email |
| --- | --- |
| Chirurgien / Chef de service (ORL) | `cheikh.diop@fann.sn` |
| Medecin generaliste | `amadou.diallo@fann.sn` |
| Infirmiere de salle (hospitalisation / soins intensifs) | `coumba.gaye@fann.sn` |

#### Tous les comptes de Fann, par service

| Service | Fonction | Email | Nom |
| --- | --- | --- | --- |
| Medecine generale | Medecin generaliste | `amadou.diallo@fann.sn` | Dr Amadou Diallo |
| Medecine generale | Interne | `malick.ndiaye@fann.sn` | Dr Malick Ndiaye |
| ORL | Chirurgien / Chef de service | `cheikh.diop@fann.sn` | Pr Cheikh Tidiane Diop |
| ORL | Infirmier Major de Bloc | `moussa.diagne@fann.sn` | Moussa Diagne |
| ORL | Infirmiere de Bloc | `fatou.cisse@fann.sn` | Fatou Cisse |
| Ophtalmologie | Medecin specialiste (ophtalmologue) | `khady.sy@fann.sn` | Dr Khady Sy |
| Maternite | Sage-femme (accouchements) | `khady.ndiaye@fann.sn` | Khady Ndiaye |
| Hospitalisation / Soins intensifs | Infirmier en chef | `babacar.ndiaye@fann.sn` | Babacar Ndiaye |
| Hospitalisation / Soins intensifs | Infirmiere de salle | `coumba.gaye@fann.sn` | Coumba Gaye |
| Urgences | Medecin urgentiste | `ousmane.sene@fann.sn` | Dr Ousmane Sene |
| Urgences | Infirmier urgentiste | `aida.ba@fann.sn` | Aida Ba |
| Transverse | Secretaire medicale (accueil, RDV, agenda) | `astou.diop@fann.sn` | Astou Diop |
| Transverse | Caissier / Guichetier (tickets) | `ibrahima.sow@fann.sn` | Ibrahima Sow |

Chaque service dispose de donnees de demo : consultations, rendez-vous et salle d'attente, examens,
bloc operatoire (ORL), hospitalisations, soins intensifs (post-op), maternite, urgences (triage +
salle), tickets de caisse. Ecran **Validation DPU** (`/fann/validation`) : le specialiste/chirurgien
clot, signe et transmet au DPU national (JWT RS256 + signature + anti-rejeu vers `backend/public/mock_dpu_api.php`).

#### Comptes des autres roles (administration, pharmacie, laboratoire, imagerie, stock, SAMU)

Ces comptes completent les roles non representes a Fann. Sauf le SAMU (rattache a Fann), ils
appartiennent a l'etablissement de demo **Hopital General Idrissa Pouye**. Les mots de passe ne sont pas documentes dans ce depot.

| Role | Email | Nom | 2FA requise |
| --- | --- | --- | --- |
| Super administrateur (acces total) | `superadmin@sges.sn` | Abdoulaye Mbaye | Oui (TOTP) |
| Administrateur d'etablissement | `adminkane@sges.sn` | Moussa Kane | Oui (TOTP) |
| Caissier / Guichetier (tickets, factures) | `caissiersy@sges.sn` | Ousmane Sy | Non |
| Pharmacien (ordonnances) | `pharmaciendiallo@sges.sn` | Adama Diallo | Non |
| Laborantin (examens de laboratoire) | `laborantinegueye@sges.sn` | Mariama Gueye | Non |
| Gestionnaire de stock (pharmacie, consommables) | `gestionnaire@sges.sn` | Awa Ndour | Non |
| Radiologue (imagerie : radio, scanner, IRM) | `radiologue@sges.sn` | Seynabou Fall | Non |
| SAMU - acces urgences temps reel (rattache a Fann) | `samu@sges.sn` | Coordination SAMU | Non |

L'etablissement Idrissa Pouye dispose aussi de comptes cliniques equivalents (memes roles qu'a Fann) :
medecins `medecindiop@sges.sn`, `medecinndiaye@sges.sn`, `f.ndiaye@sges.sn` ; chirurgiens
`chirurgienfall@sges.sn`, `m.fall@sges.sn` ; infirmiers `i.sow@sges.sn`, `c.diallo@sges.sn`,
`infirmieresarr@sges.sn` ; infirmiere urgentiste `infirmiereurgencesndour@sges.sn` ; urgentiste
`urgentistesene@sges.sn` ; sage-femme `sagefemmetoure@sges.sn` ; secretaire `secretaireba@sges.sn` ;
2e administrateur d'etablissement `a.traore@sges.sn` (2FA) et 2e super administrateur `awa.diop@sges.sn`
(2FA). Un 3e etablissement de demo, **Hopital Regional Ahmadou Sakhir Ndieguene**, expose le medecin
`medecinniang@sges.sn` (Dr Ibrahima Niang).

#### Demo de transfert de patient (2e etablissement)

Un second etablissement, **Hopital Regional de Pikine**, recoit un transfert de dossier depuis Fann
(patient Nafissatou Diop, ORL, statut *en attente*). Comptes : `medecinpikine@sges.sn` et
`secretairepikine@sges.sn` (mots de passe non publies). Ecran **Transferts** cote source (Fann) et destinataire (Pikine).

### Remarques

- **Anti brute-force** : 5 tentatives echouees sur un meme email declenchent un verrouillage progressif (fenetre de 15 minutes). En cas de blocage pendant les tests, attendre ou purger la table `tentatives_connexion`.
- Les roles `super_administrateur`, `administrateur_etablissement` et `comptable` exigent la 2FA (TOTP) : aucun acces complet n'est possible tant qu'elle n'est pas configuree.
