<?php

declare(strict_types=1);

/**
 * Seed de demonstration (23/07/2026) : soins du jour pour Coumba Gaye (infirmiere de salle, id 102),
 * service Hospitalisation / Soins intensifs du CHU Novacare. Cree des traitements en cours dont elle
 * est l'infirmiere referente, pour des patients HOSPITALISES, avec des actes recurrents (le tableau
 * "Soins du jour" de son dashboard n'affiche que ses traitements sur patients hospitalises).
 *
 * Execution : php database/seeds/demo_soins_coumba.php
 * Idempotent : garde sur (patient, libelle du traitement, infirmiere referente).
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;

const ETAB_FANN = 5;
const MEDECIN = 96;        // Dr Amadou Diallo
const INFIRMIERE = 102;    // Coumba Gaye (infirmiere de salle)

$pdo = Database::getConnection();
$debut = date('Y-m-d', strtotime('-2 days'));
$fin = date('Y-m-d', strtotime('+5 days'));

// [patient_id, libelle traitement, observations, [ [type, libelle acte, freq/jour, heure, details], ... ] ]
$traitements = [
    [46, 'Antibiotherapie IV - paludisme grave', 'Surveillance rapprochee, hydratation.', [
        ['injection', 'Artesunate IV', 3, '08:00', '2,4 mg/kg a H0, H12, H24 puis /jour'],
        ['surveillance', 'Prise des constantes (TA, T°, FC, SpO2)', 4, '06:00', 'Consigner sur la feuille de surveillance'],
    ]],
    [48, 'Traitement respiratoire - bronchite', 'Kinesitherapie respiratoire associee.', [
        ['perfusion', 'Serum glucose 5% 500 ml', 2, '08:00', 'Debit 40 gouttes/min'],
        ['soin_infirmier', 'Aerosol bronchodilatateur', 3, '09:00', 'Salbutamol + serum physiologique'],
    ]],
    [49, 'Antalgie et soins post-operatoires', 'Refection du pansement quotidienne.', [
        ['medicament', 'Paracetamol 1 g IV', 3, '08:00', 'Ne pas depasser 4 g/24h'],
        ['soin_infirmier', 'Refection du pansement de la plaie', 1, '10:00', 'Asepsie stricte, noter l\'aspect'],
    ]],
    [60, 'Surveillance HTA gravidique (pre-eclampsie)', 'Grossesse - surveillance rapprochee.', [
        ['surveillance', 'Mesure de la tension arterielle', 3, '07:00', 'Alerter si TA > 140/90'],
        ['surveillance', 'Recherche de proteinurie et d\'oedemes', 2, '08:00', 'Bandelette urinaire + examen des membres'],
    ]],
    [57, 'Nursing et prevention', 'Patiente alitee, prevention des complications.', [
        ['soin_infirmier', 'Toilette et prevention d\'escarres', 2, '07:00', 'Changement de position toutes les 3h'],
        ['surveillance', 'Surveillance de la diurese', 3, '06:00', 'Noter les entrees/sorties'],
    ]],
];

$existe = $pdo->prepare(
    'SELECT id FROM traitements
     WHERE patient_id = :patient AND libelle = :libelle AND infirmier_referent_id = :inf AND deleted_at IS NULL'
);
$insTraitement = $pdo->prepare(
    'INSERT INTO traitements
        (patient_id, etablissement_id, medecin_id, infirmier_referent_id, libelle, observations,
         date_debut, date_fin_prevue, statut)
     VALUES (:patient, :etab, :medecin, :inf, :libelle, :obs, :debut, :fin, \'en_cours\')'
);
$insActe = $pdo->prepare(
    'INSERT INTO actes_traitement
        (traitement_id, type, libelle, details, frequence_par_jour, heure_debut, statut)
     VALUES (:traitement, :type, :libelle, :details, :freq, :heure, \'actif\')'
);

$nbTraitements = 0;
$nbActes = 0;
foreach ($traitements as [$patient, $libelle, $obs, $actes]) {
    $existe->execute(['patient' => $patient, 'libelle' => $libelle, 'inf' => INFIRMIERE]);
    if ($existe->fetch() !== false) {
        continue; // deja seede
    }

    $insTraitement->execute([
        'patient' => $patient,
        'etab' => ETAB_FANN,
        'medecin' => MEDECIN,
        'inf' => INFIRMIERE,
        'libelle' => $libelle,
        'obs' => $obs,
        'debut' => $debut,
        'fin' => $fin,
    ]);
    $traitementId = (int) $pdo->lastInsertId();
    $nbTraitements++;

    foreach ($actes as [$type, $acteLibelle, $freq, $heure, $details]) {
        $insActe->execute([
            'traitement' => $traitementId,
            'type' => $type,
            'libelle' => $acteLibelle,
            'details' => $details,
            'freq' => $freq,
            'heure' => $heure . ':00',
        ]);
        $nbActes++;
    }
}

echo "Traitements crees (referente Coumba Gaye) : {$nbTraitements}" . PHP_EOL;
echo "Actes de soins crees : {$nbActes}" . PHP_EOL;
echo 'Termine.' . PHP_EOL;
