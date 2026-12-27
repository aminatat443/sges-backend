<?php

declare(strict_types=1);

/**
 * Seed de demonstration "donnees Senegal" (13/07/2026, demande utilisateur) :
 * - desactive les anciens comptes de test t.*@test.sn (Soft Delete, jamais de suppression physique) ;
 * - cree un personnel realiste (Dr Diop, Dr Ndiaye...) avec emails @sges.sn, mot de passe commun Sges@2026! ;
 * - renomme les etablissements en structures sanitaires senegalaises reelles et en ajoute deux ;
 * - peuple chaque module visible : patients (statuts varies), ressources et disponibilites,
 *   rendez-vous passes/du jour/futurs (salle d'attente comprise), consultations, ordonnances
 *   (brouillon/signees/annulee), allergies et antecedents (chiffres), vaccinations, contacts
 *   d'urgence, assurances, liste d'attente, notifications, transfert entrant.
 *
 * Execution : php database/seeds/seed_donnees_senegal.php
 * Idempotent : refuse de tourner deux fois (garde sur medecindiop@sges.sn).
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Models\Consultation;
use App\Models\Patient;
use App\Models\RendezVous;
use App\Models\Utilisateur;
use App\Services\CardService;
use App\Services\Database;
use App\Services\EncryptionService;

$pdo = Database::getConnection();

// ---------- Garde d'idempotence ----------
$stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :email');
$stmt->execute(['email' => 'medecindiop@sges.sn']);
if ($stmt->fetch() !== false) {
    echo "Seed deja applique (medecindiop@sges.sn existe). Rien a faire." . PHP_EOL;
    exit(0);
}

$motDePasse = password_hash('Sges@2026!', PASSWORD_ARGON2ID);
$roles = [];
foreach ($pdo->query('SELECT id, nom FROM roles') as $ligne) {
    $roles[$ligne['nom']] = (int) $ligne['id'];
}

// Session CLI minimale : certains services journalisent l'acteur courant.
$_SESSION = $_SESSION ?? [];

$pdo->beginTransaction();

try {
    // ---------- 1. Retrait des comptes de test ----------
    $pdo->exec(
        "UPDATE utilisateurs
         SET statut = 'desactive',
             motif_statut = 'Compte de test retire lors du passage aux donnees de demonstration (13/07/2026)',
             deleted_at = NOW()
         WHERE email LIKE 't.%@test.sn' AND deleted_at IS NULL"
    );

    // ---------- 2. Etablissements senegalais ----------
    $majEtab = $pdo->prepare(
        'UPDATE etablissements SET nom = :nom, type_etablissement_id = :type_id, region = :region,
                departement = :departement, commune = :commune, adresse = :adresse,
                telephone = :telephone, email = :email, responsable = :responsable
         WHERE id = :id'
    );
    $majEtab->execute([
        'id' => 1, 'nom' => 'Hopital General Idrissa Pouye', 'type_id' => 1,
        'region' => 'Dakar', 'departement' => 'Dakar', 'commune' => 'Grand Yoff',
        'adresse' => 'Route de l\'aeroport, Grand Yoff', 'telephone' => '+221 33 869 40 40',
        'email' => 'contact@hgip.sn', 'responsable' => 'Pr Alioune Badara Ndiaye',
    ]);
    $majEtab->execute([
        'id' => 2, 'nom' => 'Hopital Regional Ahmadou Sakhir Ndieguene', 'type_id' => 1,
        'region' => 'Thies', 'departement' => 'Thies', 'commune' => 'Thies Nord',
        'adresse' => 'Avenue Leopold Sedar Senghor, Thies', 'telephone' => '+221 33 951 11 34',
        'email' => 'contact@hopital-thies.sn', 'responsable' => 'Dr Seynabou Mbengue',
    ]);

    $insEtab = $pdo->prepare(
        'INSERT INTO etablissements (code_etablissement, nom, type_etablissement_id, region, departement,
                commune, adresse, telephone, email, responsable, statut)
         VALUES (:code, :nom, :type_id, :region, :departement, :commune, :adresse, :telephone, :email, :responsable, :statut)'
    );
    $insEtab->execute([
        'code' => 'CS-DKR-02', 'nom' => 'Centre de Sante Philippe Maguilen Senghor', 'type_id' => 4,
        'region' => 'Dakar', 'departement' => 'Dakar', 'commune' => 'Yoff',
        'adresse' => 'Route de l\'aeroport, Yoff', 'telephone' => '+221 33 820 55 26',
        'email' => 'accueil@cspms.sn', 'responsable' => 'Dr Ndeye Coumba Faye', 'statut' => 'actif',
    ]);
    $insEtab->execute([
        'code' => 'CLIN-DKR-03', 'nom' => 'Clinique de la Madeleine', 'type_id' => 3,
        'region' => 'Dakar', 'departement' => 'Dakar', 'commune' => 'Plateau',
        'adresse' => '18 Avenue des Jambar, Dakar Plateau', 'telephone' => '+221 33 889 94 70',
        'email' => 'info@clinique-madeleine.sn', 'responsable' => 'Dr Jean-Marc Sagna', 'statut' => 'actif',
    ]);

    // ---------- 3. Personnel @sges.sn ----------
    $creerUtilisateur = static function (array $donnees) use ($motDePasse): int {
        return Utilisateur::create($donnees + ['mot_de_passe' => $motDePasse, 'statut' => 'actif']);
    };

    $drDiop = $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['medecin'], 'nom' => 'Diop', 'prenom' => 'Mamadou', 'email' => 'medecindiop@sges.sn', 'telephone' => '+221 77 645 12 30']);
    $drNdiaye = $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['medecin'], 'nom' => 'Ndiaye', 'prenom' => 'Awa', 'email' => 'medecinndiaye@sges.sn', 'telephone' => '+221 78 512 90 41']);
    $drFall = $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['chirurgien'], 'nom' => 'Fall', 'prenom' => 'Cheikh', 'email' => 'chirurgienfall@sges.sn', 'telephone' => '+221 76 344 78 12']);
    $infSarr = $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['infirmier'], 'nom' => 'Sarr', 'prenom' => 'Fatou', 'email' => 'infirmieresarr@sges.sn', 'telephone' => '+221 70 221 45 87']);
    $secBa = $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['secretaire'], 'nom' => 'Ba', 'prenom' => 'Aissatou', 'email' => 'secretaireba@sges.sn', 'telephone' => '+221 77 108 33 59']);
    $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['caissier'], 'nom' => 'Sy', 'prenom' => 'Ousmane', 'email' => 'caissiersy@sges.sn', 'telephone' => '+221 78 903 21 76']);
    $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['pharmacien'], 'nom' => 'Diallo', 'prenom' => 'Adama', 'email' => 'pharmaciendiallo@sges.sn', 'telephone' => '+221 76 587 44 02']);
    $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['laborantin'], 'nom' => 'Gueye', 'prenom' => 'Mariama', 'email' => 'laborantinegueye@sges.sn', 'telephone' => '+221 70 456 90 13']);
    $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['sage_femme'], 'nom' => 'Toure', 'prenom' => 'Khady', 'email' => 'sagefemmetoure@sges.sn', 'telephone' => '+221 77 812 60 34']);
    $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['administrateur_etablissement'], 'nom' => 'Kane', 'prenom' => 'Moussa', 'email' => 'adminkane@sges.sn', 'telephone' => '+221 78 640 17 25']);
    $creerUtilisateur(['etablissement_id' => 1, 'role_id' => $roles['super_administrateur'], 'nom' => 'Mbaye', 'prenom' => 'Abdoulaye', 'email' => 'superadmin@sges.sn', 'telephone' => '+221 77 300 88 41']);
    $drNiang = $creerUtilisateur(['etablissement_id' => 2, 'role_id' => $roles['medecin'], 'nom' => 'Niang', 'prenom' => 'Ibrahima', 'email' => 'medecinniang@sges.sn', 'telephone' => '+221 76 719 25 48']);

    $_SESSION['utilisateur_id'] = $drDiop;
    $_SESSION['etablissement_id'] = 1;

    // ---------- 4. Ressources planifiables + disponibilites ----------
    $insRessource = $pdo->prepare(
        "INSERT INTO ressources_planifiables (etablissement_id, type, reference_id, nom, duree_creneau_minutes, reservable_en_ligne, statut)
         VALUES (:etablissement_id, :type, :reference_id, :nom, :duree, :en_ligne, 'actif')"
    );
    $creerRessource = static function (array $donnees) use ($insRessource, $pdo): int {
        $insRessource->execute($donnees);
        return (int) $pdo->lastInsertId();
    };

    $resDiop = $creerRessource(['etablissement_id' => 1, 'type' => 'professionnel', 'reference_id' => $drDiop, 'nom' => 'Dr Mamadou Diop - Medecine generale', 'duree' => 30, 'en_ligne' => 1]);
    $resNdiaye = $creerRessource(['etablissement_id' => 1, 'type' => 'professionnel', 'reference_id' => $drNdiaye, 'nom' => 'Dr Awa Ndiaye - Diabetologie', 'duree' => 30, 'en_ligne' => 1]);
    $resFall = $creerRessource(['etablissement_id' => 1, 'type' => 'professionnel', 'reference_id' => $drFall, 'nom' => 'Dr Cheikh Fall - Chirurgie', 'duree' => 45, 'en_ligne' => 0]);
    $salle1 = $creerRessource(['etablissement_id' => 1, 'type' => 'salle', 'reference_id' => null, 'nom' => 'Salle de consultation 1', 'duree' => null, 'en_ligne' => 0]);
    $salle2 = $creerRessource(['etablissement_id' => 1, 'type' => 'salle', 'reference_id' => null, 'nom' => 'Salle de consultation 2', 'duree' => null, 'en_ligne' => 0]);

    $insDispo = $pdo->prepare(
        "INSERT INTO disponibilites_ressources (ressource_id, type, jour_semaine, heure_debut, heure_fin)
         VALUES (:ressource_id, 'recurrente', :jour, :debut, :fin)"
    );
    foreach ([$resDiop, $resNdiaye, $resFall, $salle1, $salle2] as $ressourceId) {
        foreach (range(1, 6) as $jour) { // lundi -> samedi
            $insDispo->execute(['ressource_id' => $ressourceId, 'jour' => $jour, 'debut' => '08:00:00', 'fin' => '13:30:00']);
            if ($jour <= 5) {
                $insDispo->execute(['ressource_id' => $ressourceId, 'jour' => $jour, 'debut' => '15:00:00', 'fin' => '18:00:00']);
            }
        }
    }

    // ---------- 5. Patients ----------
    $patientsSeed = [
        // [prenom, nom, naissance, sexe, adresse, tel, email, groupe]
        ['Astou', 'Ndoye', '1988-03-14', 'F', 'Cite Keur Gorgui, Dakar', '+221 77 234 56 81', 'astou.ndoye@gmail.com', 'O+'],
        ['Ibrahima', 'Sow', '1954-11-02', 'M', 'Medina rue 25x14, Dakar', '+221 76 118 42 07', null, 'A+'],
        ['Mame Diarra', 'Faye', '1995-07-23', 'F', 'Parcelles Assainies U26, Dakar', '+221 78 665 09 34', 'mdiarra.faye@yahoo.fr', 'B+'],
        ['Serigne', 'Mbacke', '2019-01-30', 'M', 'Guediawaye, Golf Sud', '+221 70 907 12 55', null, 'inconnu'],
        ['Rokhaya', 'Cisse', '1979-05-17', 'F', 'Ouakam, Cite Avion', '+221 77 480 23 96', 'rokhaya.cisse@orange.sn', 'AB+'],
        ['Moustapha', 'Gning', '1990-12-08', 'M', 'Pikine Icotaf, Dakar', '+221 76 332 87 41', null, 'O-'],
        ['Adja Bineta', 'Samb', '2001-09-19', 'F', 'Rufisque Nord, Cite Filao', '+221 78 254 60 12', 'bineta.samb@gmail.com', 'A-'],
        ['El Hadji', 'Kebe', '1947-04-05', 'M', 'Yoff Layene, Dakar', '+221 77 761 38 29', null, 'B-'],
        ['Ndeye Fatou', 'Diagne', '1985-08-27', 'F', 'Sicap Liberte 6, Dakar', '+221 70 145 77 90', 'nf.diagne@hotmail.com', 'O+'],
        ['Pape Alioune', 'Thiam', '1972-02-11', 'M', 'HLM Grand Yoff, Dakar', '+221 76 908 54 23', null, 'A+'],
        ['Sokhna', 'Beye', '2010-06-03', 'F', 'Keur Massar, Unite 15', '+221 78 431 26 78', null, 'inconnu'],
        ['Cheikh Tidiane', 'Ndao', '1963-10-21', 'M', 'Thiaroye Gare, Pikine', '+221 77 526 91 44', null, 'O+'],
        ['Yacine', 'Mbodj', '1998-01-15', 'F', 'Almadies, Ngor', '+221 76 683 40 57', 'yacine.mbodj@gmail.com', 'AB-'],
        ['Ousseynou', 'Camara', '1980-09-09', 'M', 'Colobane, Dakar', '+221 70 812 63 05', null, 'B+'],
    ];

    $patients = [];
    foreach ($patientsSeed as [$prenom, $nom, $naissance, $sexe, $adresse, $tel, $email, $groupe]) {
        $id = Patient::create([
            'etablissement_id' => 1, 'nom' => $nom, 'prenom' => $prenom,
            'date_naissance' => $naissance, 'sexe' => $sexe, 'adresse' => $adresse,
            'telephone' => $tel, 'email' => $email, 'groupe_sanguin' => $groupe, 'statut' => 'actif',
        ]);
        CardService::creerPourPatient($id);
        $patients[] = $id;
    }

    // Statuts varies : un dossier archive, un deces declare.
    $pdo->exec("UPDATE patients SET statut = 'archive' WHERE id = {$patients[13]}");
    $pdo->exec("UPDATE patients SET statut = 'decede', date_deces = '2026-06-28' WHERE id = {$patients[11]}");

    // Patient de l'hopital de Thies (transfert entrant vers HGIP).
    $patientThies = Patient::create([
        'etablissement_id' => 2, 'nom' => 'Dieng', 'prenom' => 'Coumba',
        'date_naissance' => '1992-04-26', 'sexe' => 'F', 'adresse' => 'Quartier 10eme, Thies',
        'telephone' => '+221 77 350 18 62', 'email' => null, 'groupe_sanguin' => 'O+', 'statut' => 'actif',
    ]);
    CardService::creerPourPatient($patientThies);

    // ---------- 6. Allergies et antecedents (champs sensibles chiffres, SECURITY.md 6.2) ----------
    $insAllergie = $pdo->prepare(
        "INSERT INTO allergies (patient_id, nom_allergene, categorie, niveau_gravite, reaction_observee,
                date_decouverte, origine_information, medecin_declarant_id, statut)
         VALUES (:patient_id, :allergene, :categorie, :gravite, :reaction, :decouverte, :origine, :medecin, 'actif')"
    );
    $allergiesSeed = [
        [$patients[0], 'Penicilline', 'medicamenteuse', 'critique', 'Oedeme de Quincke lors d\'une injection en 2021', '2021-08-12'],
        [$patients[0], 'Arachide', 'alimentaire', 'elevee', 'Urticaire generalisee et gene respiratoire', '2015-03-02'],
        [$patients[2], 'Poussiere de mil', 'environnementale', 'moderee', 'Rhinite et crises d\'eternuements', '2023-11-19'],
        [$patients[5], 'Sulfamides', 'medicamenteuse', 'elevee', 'Eruption cutanee etendue', '2019-06-07'],
    ];
    foreach ($allergiesSeed as [$patientId, $allergene, $categorie, $gravite, $reaction, $decouverte]) {
        $insAllergie->execute([
            'patient_id' => $patientId,
            'allergene' => EncryptionService::encrypt($allergene),
            'categorie' => $categorie, 'gravite' => $gravite,
            'reaction' => EncryptionService::encrypt($reaction),
            'decouverte' => $decouverte, 'origine' => 'Declare par le patient', 'medecin' => $drDiop,
        ]);
    }

    $insAntecedent = $pdo->prepare(
        "INSERT INTO antecedents (patient_id, categorie, libelle, gravite, statut, date_debut)
         VALUES (:patient_id, :categorie, :libelle, :gravite, :statut, :date_debut)"
    );
    $antecedentsSeed = [
        [$patients[1], 'maladie_chronique', 'Diabete de type 2 sous metformine', 'importante', 'sous_surveillance', '2015-02-10'],
        [$patients[1], 'maladie_chronique', 'Hypertension arterielle', 'importante', 'actif', '2012-09-01'],
        [$patients[6], 'maladie_chronique', 'Drepanocytose SS suivie depuis l\'enfance', 'critique', 'sous_surveillance', '2005-05-20'],
        [$patients[4], 'chirurgie', 'Appendicectomie a la Clinique de la Madeleine', 'faible', 'resolu', '2018-07-14'],
        [$patients[9], 'maladie_chronique', 'Asthme persistant modere', 'moderee', 'actif', '2010-01-05'],
        [$patients[8], 'obstetrical', 'Cesarienne en 2020 (G2P2)', 'moderee', 'resolu', '2020-10-03'],
    ];
    foreach ($antecedentsSeed as [$patientId, $categorie, $libelle, $gravite, $statut, $debut]) {
        $insAntecedent->execute([
            'patient_id' => $patientId, 'categorie' => $categorie,
            'libelle' => EncryptionService::encrypt($libelle),
            'gravite' => $gravite, 'statut' => $statut, 'date_debut' => $debut,
        ]);
    }

    // ---------- 7. Vaccinations ----------
    $insVaccin = $pdo->prepare(
        "INSERT INTO vaccinations (patient_id, type_vaccination, vaccin, dose, numero_dose, date_administration,
                professionnel_id, etablissement_id, numero_lot, fabricant, voie_administration, statut)
         VALUES (:patient_id, :type, :vaccin, :dose, :numero_dose, :date_administration,
                :professionnel_id, 1, :lot, :fabricant, :voie, :statut)"
    );
    $vaccinationsSeed = [
        [$patients[3], 'pev', 'BCG', '0,05 ml', 1, '2019-02-06', 'SN-BCG-1187', 'Institut Pasteur de Dakar', 'intradermique', 'administree'],
        [$patients[3], 'pev', 'Penta (DTC-HepB-Hib)', '0,5 ml', 3, '2019-05-30', 'SN-PENTA-2204', 'Serum Institute of India', 'intramusculaire', 'administree'],
        [$patients[10], 'pev', 'Rougeole-Rubeole', '0,5 ml', 2, '2024-06-11', 'SN-RR-0931', 'Serum Institute of India', 'sous_cutanee', 'administree'],
        [$patients[0], 'voyage', 'Fievre jaune', '0,5 ml', 1, '2023-01-18', 'SN-FJ-4470', 'Institut Pasteur de Dakar', 'sous_cutanee', 'administree'],
        [$patients[2], 'personnalisee', 'Hepatite B (rappel)', '1 ml', 3, date('Y-m-d', strtotime('+9 days')), 'SN-HB-5512', 'GSK', 'intramusculaire', 'planifiee'],
    ];
    foreach ($vaccinationsSeed as [$patientId, $type, $vaccin, $dose, $numeroDose, $dateAdm, $lot, $fabricant, $voie, $statut]) {
        $insVaccin->execute([
            'patient_id' => $patientId, 'type' => $type, 'vaccin' => $vaccin, 'dose' => $dose,
            'numero_dose' => $numeroDose, 'date_administration' => $dateAdm,
            'professionnel_id' => $infSarr, 'lot' => $lot, 'fabricant' => $fabricant,
            'voie' => $voie, 'statut' => $statut,
        ]);
    }

    // ---------- 8. Contacts d'urgence ----------
    $insContact = $pdo->prepare(
        "INSERT INTO contacts_urgence (patient_id, nom, prenom, lien_parente, telephone_principal, whatsapp,
                adresse, profession, langue_parlee, priorite, statut)
         VALUES (:patient_id, :nom, :prenom, :lien, :telephone, :whatsapp, :adresse, :profession, :langue, :priorite, 'actif')"
    );
    $contactsSeed = [
        [$patients[0], 'Ndoye', 'Alioune', 'epoux', '+221 77 555 20 14', '+221 77 555 20 14', 'Cite Keur Gorgui, Dakar', 'Enseignant', 'Wolof, Francais', 1],
        [$patients[1], 'Sow', 'Bintou', 'fille', '+221 78 220 63 47', null, 'Medina, Dakar', 'Commercante', 'Wolof', 1],
        [$patients[3], 'Mbacke', 'Sokhna', 'mere', '+221 70 118 92 30', '+221 70 118 92 30', 'Guediawaye, Golf Sud', 'Couturiere', 'Wolof', 1],
        [$patients[6], 'Samb', 'Ismaila', 'pere', '+221 77 640 25 89', null, 'Rufisque Nord', 'Chauffeur de taxi', 'Wolof, Francais', 1],
        [$patients[8], 'Diagne', 'Mamadou', 'frere', '+221 76 470 51 23', '+221 76 470 51 23', 'Sicap Liberte 5, Dakar', 'Comptable', 'Francais', 1],
    ];
    foreach ($contactsSeed as [$patientId, $nom, $prenom, $lien, $tel, $whatsapp, $adresse, $profession, $langue, $priorite]) {
        $insContact->execute([
            'patient_id' => $patientId, 'nom' => $nom, 'prenom' => $prenom, 'lien' => $lien,
            'telephone' => $tel, 'whatsapp' => $whatsapp, 'adresse' => $adresse,
            'profession' => $profession, 'langue' => $langue, 'priorite' => $priorite,
        ]);
    }

    // ---------- 9. Assurances ----------
    $insAssurance = $pdo->prepare(
        "INSERT INTO assurances_patient (patient_id, type_couverture, compagnie, numero_assure, titulaire,
                date_debut, date_fin, statut, pourcentage_couverture, principale, nom_organisme, telephone_organisme)
         VALUES (:patient_id, :type, :compagnie, :numero, :titulaire, :debut, :fin, :statut, :pourcentage, :principale, :organisme, :tel_organisme)"
    );
    $assurancesSeed = [
        [$patients[0], 'ipm', 'IPM Senelec', 'IPM-2024-08841', 'Alioune Ndoye', '2024-01-01', '2026-12-31', 'active', 80, 1, 'IPM Senelec', '+221 33 839 30 30'],
        [$patients[1], 'cmu', 'Agence de la CMU', 'CMU-DK-193302', 'Ibrahima Sow', '2025-03-01', '2026-02-28', 'expiree', 50, 0, 'Agence nationale de la CMU', '+221 33 869 12 12'],
        [$patients[2], 'assurance_privee', 'AXA Assurances Senegal', 'AXA-SN-77219', 'Mame Diarra Faye', '2026-01-01', '2026-12-31', 'active', 70, 1, 'AXA Assurances Senegal', '+221 33 889 08 08'],
        [$patients[8], 'mutuelle', 'Mutuelle de sante des enseignants', 'MSE-45120', 'Ndeye Fatou Diagne', '2026-05-01', '2027-04-30', 'en_attente_activation', 60, 0, 'MSE Senegal', '+221 33 824 66 41'],
    ];
    foreach ($assurancesSeed as [$patientId, $type, $compagnie, $numero, $titulaire, $debut, $fin, $statut, $pourcentage, $principale, $organisme, $telOrganisme]) {
        $insAssurance->execute([
            'patient_id' => $patientId, 'type' => $type, 'compagnie' => $compagnie, 'numero' => $numero,
            'titulaire' => $titulaire, 'debut' => $debut, 'fin' => $fin, 'statut' => $statut,
            'pourcentage' => $pourcentage, 'principale' => $principale,
            'organisme' => $organisme, 'tel_organisme' => $telOrganisme,
        ]);
    }

    // ---------- 10. Rendez-vous (passes, du jour avec salle d'attente, futurs) ----------
    $creerRdv = static function (int $patientId, int $ressourceId, ?int $salleId, string $type, string $date, string $heure, int $duree, string $motif, string $statut) use ($pdo): int {
        $id = RendezVous::create([
            'patient_id' => $patientId, 'professionnel_ressource_id' => $ressourceId, 'salle_ressource_id' => $salleId,
            'etablissement_id' => 1, 'type_rendez_vous' => $type, 'date_rdv' => $date, 'heure_rdv' => $heure,
            'duree_minutes' => $duree, 'motif' => $motif, 'observations' => null, 'statut' => 'en_attente',
        ]);
        if ($statut !== 'en_attente') {
            $pdo->prepare('UPDATE rendez_vous SET statut = :statut WHERE id = :id')->execute(['statut' => $statut, 'id' => $id]);
        }
        return $id;
    };

    $aujourdHui = date('Y-m-d');
    $jour = static fn (int $decalage): string => date('Y-m-d', strtotime(($decalage >= 0 ? '+' : '') . $decalage . ' days'));

    // Passes (alimentent la courbe des 7 derniers jours)
    $rdvPalu = $creerRdv($patients[2], $resDiop, $salle1, 'consultation_generale', $jour(-2), '09:00:00', 30, 'Fievre, cephalees et courbatures depuis 3 jours', 'termine');
    $rdvDiabete = $creerRdv($patients[1], $resNdiaye, $salle2, 'consultation_specialisee', $jour(-3), '10:30:00', 30, 'Suivi trimestriel du diabete de type 2', 'termine');
    $rdvIra = $creerRdv($patients[10], $resDiop, $salle1, 'consultation_generale', $jour(-1), '11:00:00', 30, 'Toux productive et fievre chez une enfant de 15 ans', 'termine');
    $creerRdv($patients[4], $resFall, $salle2, 'controle', $jour(-4), '09:45:00', 45, 'Controle post-operatoire (appendicectomie)', 'termine');
    $creerRdv($patients[9], $resDiop, null, 'consultation_generale', $jour(-5), '08:30:00', 30, 'Crise d\'asthme nocturne, renouvellement de traitement', 'termine');
    $creerRdv($patients[7], $resNdiaye, null, 'consultation_generale', $jour(-6), '12:00:00', 30, 'Bilan gerontologique annuel', 'termine');
    $creerRdv($patients[12], $resDiop, null, 'consultation_generale', $jour(-2), '15:30:00', 30, 'Cephalees persistantes', 'annule');

    // Aujourd'hui : flux complet (en attente -> confirme -> arrive -> en consultation)
    $creerRdv($patients[6], $resDiop, $salle1, 'consultation_generale', $aujourdHui, '09:00:00', 30, 'Crise drepanocytaire douloureuse (membres)', 'termine');
    $rdvEnConsult = $creerRdv($patients[0], $resDiop, $salle1, 'consultation_generale', $aujourdHui, '10:00:00', 30, 'Douleurs abdominales et nausees', 'en_consultation');
    $rdvArrive1 = $creerRdv($patients[8], $resDiop, $salle1, 'consultation_generale', $aujourdHui, '10:30:00', 30, 'Suivi tension arterielle', 'arrive');
    $rdvArrive2 = $creerRdv($patients[5], $resNdiaye, $salle2, 'urgence', $aujourdHui, '11:00:00', 30, 'Plaie profonde a la main (accident d\'atelier)', 'arrive');
    $creerRdv($patients[3], $resDiop, null, 'vaccination', $aujourdHui, '16:00:00', 15, 'Rappel Penta - calendrier PEV', 'confirme');
    $creerRdv($patients[13] ?? $patients[4], $resNdiaye, null, 'consultation_specialisee', $aujourdHui, '17:00:00', 30, 'Premiere consultation diabetologie', 'en_attente');

    // Futurs
    $creerRdv($patients[4], $resFall, $salle2, 'controle', $jour(2), '09:00:00', 45, 'Controle cicatrisation', 'confirme');
    $creerRdv($patients[2], $resDiop, null, 'controle', $jour(3), '10:00:00', 30, 'Controle post-paludisme (J+5)', 'en_attente');
    $creerRdv($patients[0], $resNdiaye, null, 'consultation_specialisee', $jour(5), '11:30:00', 30, 'Bilan allergologique', 'en_attente');
    $creerRdv($patients[12], $resDiop, null, 'visite_domicile', $jour(4), '15:00:00', 60, 'Visite a domicile - mobilite reduite', 'confirme');

    // Horodatages du flux du jour (salle d'attente et consultation en cours)
    $pdo->exec("UPDATE rendez_vous SET heure_arrivee = DATE_SUB(NOW(), INTERVAL 50 MINUTE), heure_appel = DATE_SUB(NOW(), INTERVAL 20 MINUTE), priorite_salle_attente = 'normale' WHERE id = {$rdvEnConsult}");
    $pdo->exec("UPDATE rendez_vous SET heure_arrivee = DATE_SUB(NOW(), INTERVAL 35 MINUTE), priorite_salle_attente = 'normale' WHERE id = {$rdvArrive1}");
    $pdo->exec("UPDATE rendez_vous SET heure_arrivee = DATE_SUB(NOW(), INTERVAL 15 MINUTE), priorite_salle_attente = 'tres_urgente' WHERE id = {$rdvArrive2}");

    // ---------- 11. Consultations ----------
    $constantesParDefaut = [
        'histoire_maladie' => null, 'symptomes' => null, 'examen_clinique' => null, 'observations' => null,
        'tension_arterielle' => null, 'frequence_cardiaque' => null, 'temperature' => null,
        'frequence_respiratoire' => null, 'saturation_oxygene' => null, 'poids' => null, 'taille' => null,
        'imc' => null, 'glycemie' => null, 'perimetre_cranien' => null, 'diagnostic_principal' => null,
        'diagnostics_secondaires' => null, 'certitude_diagnostic' => null, 'traitement' => null,
    ];

    $consultPalu = Consultation::create([
        'patient_id' => $patients[2], 'professionnel_id' => $drDiop, 'rendez_vous_id' => $rdvPalu,
        'etablissement_id' => 1, 'type_consultation' => 'generale', 'date_consultation' => $jour(-2),
        'heure_debut' => $jour(-2) . ' 09:05:00', 'statut' => 'en_cours', 'motif' => 'Fievre, cephalees et courbatures depuis 3 jours',
    ] + $constantesParDefaut + [
        'histoire_maladie' => 'Fievre vesperale depuis 3 jours, frissons, pas de voyage recent hors de Dakar.',
        'symptomes' => 'Fievre 39,2 C, cephalees, myalgies, nausees.',
        'examen_clinique' => 'Conjonctives normocolores, abdomen souple, pas de raideur meningee.',
        'tension_arterielle' => '11/7', 'frequence_cardiaque' => 96, 'temperature' => 39.2,
        'saturation_oxygene' => 98, 'poids' => 62.5, 'taille' => 168.0, 'imc' => 22.1,
        'diagnostic_principal' => 'Paludisme simple a Plasmodium falciparum (TDR positif)',
        'certitude_diagnostic' => 'confirme',
        'traitement' => 'Arthemeter-Lumefantrine 3 jours, paracetamol, controle a J+5.',
    ]);
    $pdo->exec("UPDATE consultations SET statut = 'cloturee', heure_fin = '{$jour(-2)} 09:35:00' WHERE id = {$consultPalu}");

    $consultDiabete = Consultation::create([
        'patient_id' => $patients[1], 'professionnel_id' => $drNdiaye, 'rendez_vous_id' => $rdvDiabete,
        'etablissement_id' => 1, 'type_consultation' => 'suivi', 'date_consultation' => $jour(-3),
        'heure_debut' => $jour(-3) . ' 10:35:00', 'statut' => 'en_cours', 'motif' => 'Suivi trimestriel du diabete de type 2',
    ] + $constantesParDefaut + [
        'histoire_maladie' => 'Diabete de type 2 depuis 2015, bonne observance rapportee.',
        'examen_clinique' => 'Pieds sans lesion, pouls peripheriques percus.',
        'tension_arterielle' => '14/9', 'frequence_cardiaque' => 78, 'temperature' => 36.8,
        'poids' => 84.0, 'taille' => 172.0, 'imc' => 28.4, 'glycemie' => 1.42,
        'diagnostic_principal' => 'Diabete de type 2 insuffisamment equilibre',
        'diagnostics_secondaires' => 'Hypertension arterielle grade 1',
        'certitude_diagnostic' => 'confirme',
        'traitement' => 'Majoration metformine 1g x2/j, regles hygieno-dietetiques, HbA1c a 3 mois.',
    ]);
    $pdo->exec("UPDATE consultations SET statut = 'cloturee', heure_fin = '{$jour(-3)} 11:10:00' WHERE id = {$consultDiabete}");

    $consultIra = Consultation::create([
        'patient_id' => $patients[10], 'professionnel_id' => $drDiop, 'rendez_vous_id' => $rdvIra,
        'etablissement_id' => 1, 'type_consultation' => 'generale', 'date_consultation' => $jour(-1),
        'heure_debut' => $jour(-1) . ' 11:05:00', 'statut' => 'en_cours', 'motif' => 'Toux productive et fievre',
    ] + $constantesParDefaut + [
        'symptomes' => 'Toux grasse, fievre moderee, rhinorrhee.',
        'examen_clinique' => 'Rales bronchiques diffus, pas de signe de lutte.',
        'temperature' => 38.1, 'frequence_cardiaque' => 102, 'saturation_oxygene' => 97,
        'poids' => 42.0, 'taille' => 155.0, 'imc' => 17.5,
        'diagnostic_principal' => 'Infection respiratoire aigue basse non compliquee',
        'certitude_diagnostic' => 'suspecte',
        'traitement' => 'Amoxicilline 7 jours, antipyretiques, reconsulter si aggravation.',
    ]);
    $pdo->exec("UPDATE consultations SET statut = 'cloturee', heure_fin = '{$jour(-1)} 11:30:00' WHERE id = {$consultIra}");

    // Consultation en cours (rattachee au rendez-vous "en consultation" du jour)
    Consultation::create([
        'patient_id' => $patients[0], 'professionnel_id' => $drDiop, 'rendez_vous_id' => $rdvEnConsult,
        'etablissement_id' => 1, 'type_consultation' => 'generale', 'date_consultation' => $aujourdHui,
        'heure_debut' => date('Y-m-d H:i:s', strtotime('-20 minutes')), 'statut' => 'en_cours',
        'motif' => 'Douleurs abdominales et nausees',
    ] + $constantesParDefaut + [
        'tension_arterielle' => '12/8', 'frequence_cardiaque' => 88, 'temperature' => 37.4,
    ]);

    // ---------- 12. (retire le 14/07/2026) ----------
    // La section de creation des prescriptions signees a ete retiree avec la
    // suppression totale du module Prescriptions (decision utilisateur, chapitre 3.9-D).
    // Les tables ordonnances/medicaments_ordonnance restent en base (aucune suppression
    // physique de donnees) mais ne sont plus alimentees.

    // ---------- 13. Liste d'attente ----------
    $insAttente = $pdo->prepare(
        "INSERT INTO liste_attente (patient_id, etablissement_id, professionnel_ressource_id, specialite, priorite, date_inscription, statut)
         VALUES (:patient_id, 1, :ressource_id, :specialite, :priorite, :inscription, :statut)"
    );
    $insAttente->execute(['patient_id' => $patients[7], 'ressource_id' => $resNdiaye, 'specialite' => 'Diabetologie', 'priorite' => 'normale', 'inscription' => $jour(-8), 'statut' => 'en_attente']);
    $insAttente->execute(['patient_id' => $patients[6], 'ressource_id' => $resFall, 'specialite' => 'Chirurgie', 'priorite' => 'urgente', 'inscription' => $jour(-2), 'statut' => 'propose']);
    $insAttente->execute(['patient_id' => $patients[9], 'ressource_id' => null, 'specialite' => 'Pneumologie', 'priorite' => 'normale', 'inscription' => $jour(-15), 'statut' => 'en_attente']);

    // ---------- 14. Notifications (pour Dr Diop et la secretaire) ----------
    $insNotif = $pdo->prepare(
        "INSERT INTO notifications (utilisateur_id, titre, message, type, statut)
         VALUES (:utilisateur_id, :titre, :message, :type, :statut)"
    );
    $insNotif->execute(['utilisateur_id' => $drDiop, 'titre' => 'Demande de transfert entrante', 'message' => 'L\'Hopital Regional de Thies demande le transfert du dossier de Coumba Dieng vers votre etablissement.', 'type' => 'transfert', 'statut' => 'non_lu']);
    $insNotif->execute(['utilisateur_id' => $drDiop, 'titre' => 'Patient en salle d\'attente', 'message' => 'Ndeye Fatou Diagne est arrivee pour son rendez-vous de 10h30 (suivi tensionnel).', 'type' => 'rendez_vous', 'statut' => 'non_lu']);
    $insNotif->execute(['utilisateur_id' => $drDiop, 'titre' => 'Resultat de laboratoire disponible', 'message' => 'La glycemie a jeun d\'Ibrahima Sow a ete saisie par le laboratoire.', 'type' => 'laboratoire', 'statut' => 'lu']);
    $insNotif->execute(['utilisateur_id' => $secBa, 'titre' => 'Liste d\'attente : creneau libere', 'message' => 'Un creneau du Dr Fall s\'est libere jeudi : proposer le rendez-vous a El Hadji Kebe ?', 'type' => 'liste_attente', 'statut' => 'non_lu']);

    // ---------- 15. Transfert entrant (Thies -> HGIP, en attente de reponse) ----------
    $pdo->prepare(
        "INSERT INTO transferts_dossiers (patient_id, etablissement_source_id, etablissement_destinataire_id,
                demande_par, motif, priorite, observations, consentement_donne, consentement_date, statut, date_demande)
         VALUES (:patient_id, 2, 1, :demande_par, :motif, 'rapide', :observations, 1, :consentement_date, 'en_attente', :date_demande)"
    )->execute([
        'patient_id' => $patientThies, 'demande_par' => $drNiang,
        'motif' => 'Rapprochement familial : la patiente s\'installe a Dakar (Grand Yoff).',
        'observations' => 'Grossesse en cours (T2), suivi prenatal a poursuivre sans interruption.',
        'consentement_date' => $jour(-1), 'date_demande' => $jour(-1),
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'ECHEC DU SEED : ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString() . PHP_EOL);
    exit(1);
}

echo "Seed applique avec succes." . PHP_EOL;
echo "Comptes de demonstration (mot de passe commun : Sges@2026!) :" . PHP_EOL;
foreach ([
    'medecindiop@sges.sn (Dr Mamadou Diop, medecin)',
    'medecinndiaye@sges.sn (Dr Awa Ndiaye, medecin)',
    'chirurgienfall@sges.sn (Dr Cheikh Fall, chirurgien)',
    'infirmieresarr@sges.sn (Fatou Sarr, infirmiere)',
    'secretaireba@sges.sn (Aissatou Ba, secretaire)',
    'caissiersy@sges.sn (Ousmane Sy, caissier)',
    'pharmaciendiallo@sges.sn (Adama Diallo, pharmacien)',
    'laborantinegueye@sges.sn (Mariama Gueye, laborantine)',
    'sagefemmetoure@sges.sn (Khady Toure, sage-femme)',
    'adminkane@sges.sn (Moussa Kane, administrateur etablissement - 2FA obligatoire)',
    'superadmin@sges.sn (Abdoulaye Mbaye, super administrateur - 2FA obligatoire)',
    'medecinniang@sges.sn (Dr Ibrahima Niang, medecin - Hopital de Thies)',
] as $compte) {
    echo '  - ' . $compte . PHP_EOL;
}
