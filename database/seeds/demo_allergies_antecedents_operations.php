<?php

declare(strict_types=1);

/**
 * Seed de demonstration (23/07/2026) :
 *  1. Ajoute des interventions au PLANNING OPERATOIRE de l'ORL (chirurgien Pr Cheikh Tidiane Diop).
 *  2. Donne a CHAQUE patient au moins une ALLERGIE et un/des ANTECEDENTS medicaux realistes.
 *
 * Execution : php database/seeds/demo_allergies_antecedents_operations.php
 * Idempotent : les operations sont dedupliquees par (patient, intervention) ; les allergies /
 * antecedents ne sont ajoutes qu'aux patients qui n'en ont pas encore.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Models\PlanningOperatoire;
use App\Services\Database;
use App\Services\EncryptionService;

$pdo = Database::getConnection();

// ---------------------------------------------------------------------------
// 1. Operations au planning operatoire (ORL / Pr Cheikh Tidiane Diop, service 10, etablissement Fann)
// ---------------------------------------------------------------------------
const ETAB_FANN = 5;
const SERVICE_ORL = 10;
const CHIRURGIEN_ORL = 106; // Pr Cheikh Tidiane Diop
const ORGANISATEUR = 106;

$interventions = [
    [45, 'Amygdalectomie', 'Bloc ORL 1', 60, 'confirme'],
    [47, 'Septoplastie (deviation de la cloison nasale)', 'Bloc ORL 2', 75, 'confirme'],
    [49, 'Adenoidectomie', 'Bloc ORL 1', 45, 'confirme'],
    [51, 'Pose d\'aerateurs transtympaniques', 'Bloc ORL 2', 40, 'planifie'],
    [53, 'Chirurgie endoscopique des sinus (meatotomie)', 'Bloc ORL 1', 90, 'planifie'],
    [55, 'Exerese de kyste cervical', 'Bloc ORL 2', 80, 'planifie'],
    [57, 'Microchirurgie laryngee (nodules des cordes vocales)', 'Bloc ORL 1', 60, 'planifie'],
    [59, 'Thyroidectomie partielle', 'Bloc ORL 2', 120, 'planifie'],
];

// Genere autant de creneaux (jours ouvres, 3 par jour) que d'interventions, a partir de demain.
$creneaux = [];
$jour = new DateTimeImmutable('tomorrow');
$heures = ['08:00:00', '10:30:00', '14:00:00'];
while (count($creneaux) < count($interventions)) {
    if ((int) $jour->format('N') <= 5) { // 1=lundi ... 5=vendredi
        foreach ($heures as $h) {
            $creneaux[] = $jour->format('Y-m-d') . ' ' . $h;
            if (count($creneaux) >= count($interventions)) {
                break;
            }
        }
    }
    $jour = $jour->modify('+1 day');
}

$existeOperation = $pdo->prepare(
    'SELECT COUNT(*) FROM planning_operatoire
     WHERE patient_id = :patient_id AND intervention = :intervention AND deleted_at IS NULL'
);

$nbOperations = 0;
foreach ($interventions as $i => [$patientId, $intervention, $salle, $duree, $statut]) {
    $existeOperation->execute(['patient_id' => $patientId, 'intervention' => $intervention]);
    if ((int) $existeOperation->fetchColumn() > 0) {
        continue; // deja seede
    }

    PlanningOperatoire::create([
        'etablissement_id' => ETAB_FANN,
        'service_id' => SERVICE_ORL,
        'patient_id' => $patientId,
        'chirurgien_id' => CHIRURGIEN_ORL,
        'organisateur_id' => ORGANISATEUR,
        'intervention' => $intervention,
        'salle' => $salle,
        'date_prevue' => $creneaux[$i],
        'duree_minutes' => $duree,
        'statut' => $statut,
    ]);
    $nbOperations++;
}

echo "Operations ajoutees au planning ORL : {$nbOperations}" . PHP_EOL;

// ---------------------------------------------------------------------------
// 2. Allergies + antecedents pour TOUS les patients qui n'en ont pas encore
// ---------------------------------------------------------------------------
$allergiesPool = [
    ['Penicilline', 'medicamenteuse', 'elevee', 'Urticaire et oedeme du visage'],
    ['Aspirine', 'medicamenteuse', 'moderee', 'Eruption cutanee'],
    ['Sulfamides', 'medicamenteuse', 'elevee', 'Rash cutane generalise'],
    ['Produits de contraste iodes', 'medicamenteuse', 'elevee', 'Reaction anaphylactoide'],
    ['Arachide', 'alimentaire', 'critique', 'Oedeme de Quincke'],
    ['Fruits de mer', 'alimentaire', 'elevee', 'Urticaire et prurit'],
    ['Oeuf', 'alimentaire', 'moderee', 'Troubles digestifs'],
    ['Lactose', 'alimentaire', 'faible', 'Ballonnements, diarrhee'],
    ['Pollen', 'environnementale', 'faible', 'Rhinite allergique saisonniere'],
    ['Acariens (poussiere de maison)', 'environnementale', 'moderee', 'Eternuements, asthme leger'],
    ['Latex', 'chimique', 'moderee', 'Dermatite de contact'],
];

$chroniquesPool = [
    ['maladie_chronique', 'Hypertension arterielle', 'moderee'],
    ['maladie_chronique', 'Diabete de type 2', 'importante'],
    ['maladie_chronique', 'Asthme', 'moderee'],
    ['maladie_chronique', 'Drepanocytose', 'importante'],
    ['maladie_chronique', 'Ulcere gastro-duodenal', 'faible'],
    ['maladie_chronique', 'Acces palustres a repetition', 'moderee'],
];
$autresPool = [
    ['chirurgie', 'Appendicectomie', 'faible'],
    ['chirurgie', 'Amygdalectomie dans l\'enfance', 'faible'],
    ['antecedent_familial', 'Antecedents familiaux d\'hypertension', 'faible'],
    ['antecedent_familial', 'Antecedents familiaux de diabete', 'faible'],
];
$obstetricauxPool = [
    ['obstetrical', '2 accouchements par voie basse, sans complication', 'faible'],
    ['obstetrical', 'Cesarienne anterieure', 'moderee'],
];

$insAllergie = $pdo->prepare(
    'INSERT INTO allergies (patient_id, nom_allergene, categorie, niveau_gravite, reaction_observee,
        date_decouverte, origine_information, statut)
     VALUES (:patient_id, :nom_allergene, :categorie, :niveau_gravite, :reaction_observee,
        :date_decouverte, :origine_information, :statut)'
);
$insAntecedent = $pdo->prepare(
    'INSERT INTO antecedents (patient_id, categorie, libelle, gravite, statut, date_debut, commentaires)
     VALUES (:patient_id, :categorie, :libelle, :gravite, :statut, :date_debut, :commentaires)'
);
$insContact = $pdo->prepare(
    'INSERT INTO contacts_urgence (patient_id, nom, prenom, lien_parente, telephone_principal, priorite, statut)
     VALUES (:patient_id, :nom, :prenom, :lien_parente, :telephone_principal, 1, \'actif\')'
);

// Contacts d'urgence (noms senegalais realistes, liens non genres pour eviter toute incoherence).
$contactsPool = [
    ['Ndiaye', 'Ousmane', 'conjoint'],
    ['Sow', 'Mariama', 'mere'],
    ['Fall', 'Ibrahima', 'frere'],
    ['Diop', 'Awa', 'soeur'],
    ['Ba', 'Cheikh', 'pere'],
    ['Sy', 'Fatou', 'tante'],
    ['Gueye', 'Modou', 'ami'],
    ['Kane', 'Adama', 'fils'],
];

$patients = $pdo->query(
    'SELECT p.id, p.sexe,
        (SELECT COUNT(*) FROM allergies a WHERE a.patient_id = p.id AND a.deleted_at IS NULL) AS nb_allergies,
        (SELECT COUNT(*) FROM antecedents t WHERE t.patient_id = p.id AND t.deleted_at IS NULL) AS nb_antecedents,
        (SELECT COUNT(*) FROM contacts_urgence c WHERE c.patient_id = p.id AND c.deleted_at IS NULL) AS nb_contacts
     FROM patients p
     WHERE p.deleted_at IS NULL
     ORDER BY p.id'
)->fetchAll();

$nbAllergies = 0;
$nbAntecedents = 0;
$nbContacts = 0;
foreach ($patients as $p) {
    $id = (int) $p['id'];
    $dateAncienne = date('Y-m-d', strtotime('-' . (2 + $id % 12) . ' years'));

    // --- Allergies (si aucune) ---
    if ((int) $p['nb_allergies'] === 0) {
        $choisies = [$allergiesPool[$id % count($allergiesPool)]];
        if ($id % 3 === 0) { // certains patients polyallergiques
            $seconde = $allergiesPool[($id * 3 + 1) % count($allergiesPool)];
            if ($seconde[0] !== $choisies[0][0]) {
                $choisies[] = $seconde;
            }
        }
        foreach ($choisies as $a) {
            $insAllergie->execute([
                'patient_id' => $id,
                // Champs sensibles chiffres (comme le fait AllergieService).
                'nom_allergene' => EncryptionService::encrypt($a[0]),
                'categorie' => $a[1],
                'niveau_gravite' => $a[2],
                'reaction_observee' => EncryptionService::encrypt($a[3]),
                'date_decouverte' => $dateAncienne,
                'origine_information' => $id % 2 === 0 ? 'Anamnese (declaration du patient)' : 'Dossier medical anterieur',
                'statut' => 'actif',
            ]);
            $nbAllergies++;
        }
    }

    // --- Antecedents (si aucun) ---
    if ((int) $p['nb_antecedents'] === 0) {
        $liste = [$chroniquesPool[$id % count($chroniquesPool)]];
        if ($id % 2 === 0) {
            $liste[] = $autresPool[$id % count($autresPool)];
        }
        if ($p['sexe'] === 'F' && $id % 4 === 0) {
            $liste[] = $obstetricauxPool[$id % count($obstetricauxPool)];
        }
        foreach ($liste as $t) {
            $insAntecedent->execute([
                'patient_id' => $id,
                'categorie' => $t[0],
                // Champ sensible chiffre (comme le fait AntecedentService).
                'libelle' => EncryptionService::encrypt($t[1]),
                'gravite' => $t[2],
                'statut' => $t[2] === 'importante' ? 'sous_surveillance' : 'actif',
                'date_debut' => $dateAncienne,
                'commentaires' => null,
            ]);
            $nbAntecedents++;
        }
    }

    // --- Contact d'urgence (si aucun) ---
    if ((int) $p['nb_contacts'] === 0) {
        $ct = $contactsPool[$id % count($contactsPool)];
        $tel = sprintf('+221 77 %03d %02d %02d', 100 + $id % 900, $id % 100, ($id * 7) % 100);
        $insContact->execute([
            'patient_id' => $id,
            'nom' => $ct[0],
            'prenom' => $ct[1],
            'lien_parente' => $ct[2],
            'telephone_principal' => $tel,
        ]);
        $nbContacts++;
    }
}

echo "Allergies ajoutees : {$nbAllergies}" . PHP_EOL;
echo "Antecedents ajoutes : {$nbAntecedents}" . PHP_EOL;
echo "Contacts d'urgence ajoutes : {$nbContacts}" . PHP_EOL;
echo 'Termine.' . PHP_EOL;
