<?php

declare(strict_types=1);

/**
 * Enrichissement de demonstration des dossiers patients (18/07/2026) : pour une selection de patients,
 * garantit un groupe sanguin, un contact d'urgence, des allergies et une assurance ACTIVE afin que la
 * fiche patient montre concretement ces informations (badge "Assure", carte patient, contacts, etc.).
 *
 * ADDITIF et IDEMPOTENT (CLAUDE.md §12) : chaque insertion est conditionnee a l'absence de la donnee ;
 * relançable sans creer de doublon. Execution : php database/seeds/demo_dossier_patient.php
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;
use App\Services\EncryptionService;

$pdo = Database::getConnection();

// Patients cibles (existants en base) : Hopital Idrissa Pouye (etab 1) + CHU Novacare (etab 5).
$ciblesGroupe = [
    28 => 'A+', 30 => 'O+', 36 => 'A-',
    45 => 'O+', 46 => 'B+', 47 => 'AB+',
];

// Assure la presence des patients (ignore ceux absents/supprimes).
$existe = static function (int $id) use ($pdo): bool {
    $stmt = $pdo->prepare('SELECT 1 FROM patients WHERE id = :id AND deleted_at IS NULL LIMIT 1');
    $stmt->execute(['id' => $id]);
    return $stmt->fetchColumn() !== false;
};

$cibles = array_values(array_filter(array_keys($ciblesGroupe), $existe));
if ($cibles === []) {
    echo "Aucun patient cible present. Rien a faire." . PHP_EOL;
    exit(0);
}

// ---------- Groupe sanguin + resume allergies sur la fiche ----------
$resumeAllergies = [
    28 => 'Penicilline, arachide', 30 => 'Aucune connue', 36 => 'Iode (produits de contraste)',
    45 => 'Aucune connue', 46 => 'Aspirine', 47 => 'Latex',
];
foreach ($cibles as $id) {
    $pdo->prepare("UPDATE patients SET groupe_sanguin = :g WHERE id = :id AND groupe_sanguin = 'inconnu'")
        ->execute(['g' => $ciblesGroupe[$id], 'id' => $id]);
    if (!empty($resumeAllergies[$id])) {
        $pdo->prepare('UPDATE patients SET allergies = :a WHERE id = :id AND (allergies IS NULL OR allergies = \'\')')
            ->execute(['a' => $resumeAllergies[$id], 'id' => $id]);
    }
}

// ---------- Contacts d'urgence ----------
$contacts = [
    28 => ['Traore', 'Ousmane', 'epoux', '+221771230028'],
    30 => ['Ndoye', 'Fatou', 'soeur', '+221771230030'],
    36 => ['Samb', 'Modou', 'fils', '+221771230036'],
    45 => ['Fall', 'Cheikh', 'epoux', '+221771230045'],
    46 => ['Sarr', 'Awa', 'mere', '+221771230046'],
    47 => ['Gaye', 'Ibrahima', 'frere', '+221771230047'],
];
$nbContacts = 0;
foreach ($cibles as $id) {
    if (!isset($contacts[$id])) {
        continue;
    }
    $dejaContact = $pdo->prepare('SELECT 1 FROM contacts_urgence WHERE patient_id = :id AND deleted_at IS NULL LIMIT 1');
    $dejaContact->execute(['id' => $id]);
    if ($dejaContact->fetchColumn() !== false) {
        continue;
    }
    [$nom, $prenom, $lien, $tel] = $contacts[$id];
    $pdo->prepare(
        'INSERT INTO contacts_urgence (patient_id, nom, prenom, lien_parente, telephone_principal, priorite, statut)
         VALUES (:p, :n, :pr, :l, :t, 1, \'actif\')'
    )->execute(['p' => $id, 'n' => $nom, 'pr' => $prenom, 'l' => $lien, 't' => $tel]);
    $nbContacts++;
}

// ---------- Allergies (table dediee) ----------
$allergies = [
    28 => [['Penicilline', 'medicamenteuse', 'critique', 'Choc anaphylactique en 2019'], ['Arachide', 'alimentaire', 'elevee', 'Oedeme de Quincke']],
    36 => [['Produits de contraste iodes', 'medicamenteuse', 'elevee', 'Urticaire generalisee']],
    46 => [['Aspirine', 'medicamenteuse', 'moderee', 'Eruption cutanee']],
    47 => [['Latex', 'chimique', 'moderee', 'Dermite de contact']],
];
$nbAllergies = 0;
foreach ($cibles as $id) {
    if (!isset($allergies[$id])) {
        continue;
    }
    $dejaAllergie = $pdo->prepare('SELECT 1 FROM allergies WHERE patient_id = :id AND deleted_at IS NULL LIMIT 1');
    $dejaAllergie->execute(['id' => $id]);
    if ($dejaAllergie->fetchColumn() !== false) {
        continue;
    }
    foreach ($allergies[$id] as [$allergene, $categorie, $gravite, $reaction]) {
        // nom_allergene et reaction_observee sont chiffres au repos (comme AllergieService).
        $pdo->prepare(
            'INSERT INTO allergies (patient_id, nom_allergene, categorie, niveau_gravite, reaction_observee, date_decouverte, origine_information, statut)
             VALUES (:p, :a, :c, :g, :r, :d, :o, \'actif\')'
        )->execute([
            'p' => $id, 'a' => EncryptionService::encrypt($allergene), 'c' => $categorie, 'g' => $gravite,
            'r' => EncryptionService::encrypt($reaction),
            'd' => date('Y-m-d', strtotime('-2 years')), 'o' => 'Declaration du patient',
        ]);
        $nbAllergies++;
    }
}

// ---------- Assurances actives ----------
$assurances = [
    28 => ['ipm', 'IPM SONATEL', 80],
    30 => ['mutuelle', 'Mutuelle de Sante Communautaire', 70],
    36 => ['assurance_privee', 'ASKIA Assurance', 90],
    45 => ['cmu', 'Couverture Maladie Universelle', 50],
    47 => ['convention_entreprise', 'Convention SENELEC', 100],
];
$nbAssurances = 0;
foreach ($cibles as $id) {
    if (!isset($assurances[$id])) {
        continue;
    }
    $dejaAssure = $pdo->prepare("SELECT 1 FROM assurances_patient WHERE patient_id = :id AND statut = 'active' AND deleted_at IS NULL LIMIT 1");
    $dejaAssure->execute(['id' => $id]);
    if ($dejaAssure->fetchColumn() !== false) {
        continue;
    }
    [$type, $compagnie, $pourcentage] = $assurances[$id];
    $pdo->prepare(
        'INSERT INTO assurances_patient (patient_id, type_couverture, compagnie, numero_assure, statut, pourcentage_couverture, date_debut, date_fin, principale)
         VALUES (:p, :t, :c, :n, \'active\', :pc, :dd, :df, 1)'
    )->execute([
        'p' => $id, 't' => $type, 'c' => $compagnie,
        'n' => 'ASS-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
        'pc' => $pourcentage, 'dd' => date('Y-m-d', strtotime('-1 year')), 'df' => date('Y-m-d', strtotime('+1 year')),
    ]);
    $nbAssurances++;
}

echo "Enrichissement termine sur " . count($cibles) . " patient(s) : "
    . "{$nbContacts} contact(s), {$nbAllergies} allergie(s), {$nbAssurances} assurance(s) active(s) ajoutes." . PHP_EOL;
