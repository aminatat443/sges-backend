<?php

declare(strict_types=1);

/**
 * Seed de demonstration (23/07/2026) : un patient en URGENCE VITALE en cours au CHU Novacare,
 * trie au niveau 1 (reanimation), en attente de prise en charge. Provoque une ALERTE chez le
 * medecin urgentiste (notification + signal sonore) et un patient critique sur le dashboard des urgences.
 *
 * Execution : php database/seeds/demo_urgence_alerte.php
 * Idempotent : garde sur l'existence du passage (meme patient + meme motif, non clos).
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Models\Notification;
use App\Models\Utilisateur;
use App\Services\Database;

const ETAB_FANN = 5;
const PATIENT = 64;              // Oumou Fall
const TRIAGE_PAR = 99;           // Aida Ba (infirmier urgentiste)
const MEDECIN = 98;              // Ousmane Sene (urgentiste) : patient AFFECTE => alerte sur son dashboard
$motif = 'Douleur thoracique constrictive avec sueurs profuses - suspicion de syndrome coronarien aigu (SCA)';

$pdo = Database::getConnection();

$existe = $pdo->prepare(
    "SELECT COUNT(*) FROM passages_urgences
     WHERE patient_id = :patient AND motif = :motif AND statut <> 'sorti' AND deleted_at IS NULL"
);
$existe->execute(['patient' => PATIENT, 'motif' => $motif]);
if ((int) $existe->fetchColumn() > 0) {
    echo 'Urgence de demonstration deja presente. Rien a faire.' . PHP_EOL;
    exit(0);
}

$arrivee = date('Y-m-d H:i:s', strtotime('-9 minutes'));
$triage = date('Y-m-d H:i:s', strtotime('-4 minutes'));

$pdo->prepare(
    'INSERT INTO passages_urgences
        (patient_id, etablissement_id, motif, niveau_triage, observations_triage, triage_par, medecin_id,
         statut, heure_arrivee, heure_triage)
     VALUES
        (:patient, :etab, :motif, :niveau, :obs, :triage_par, :medecin, :statut, :arrivee, :triage)'
)->execute([
    'patient' => PATIENT,
    'etab' => ETAB_FANN,
    'motif' => $motif,
    'niveau' => 'reanimation',
    'obs' => 'Patiente algique, sueurs profuses, TA 90/60, FC 122, SpO2 94%. ECG et troponine a realiser en urgence.',
    'triage_par' => TRIAGE_PAR,
    'medecin' => MEDECIN,
    'statut' => 'en_attente',
    'arrivee' => $arrivee,
    'triage' => $triage,
]);
$passageId = (int) $pdo->lastInsertId();

// Alerte : notifier le personnel des urgences de Fann (dont le medecin urgentiste Ousmane Sene).
$nb = 0;
foreach (Utilisateur::listerParEtablissementEtRoles(ETAB_FANN, ['urgentiste', 'infirmier_urgentiste']) as $u) {
    Notification::creer(
        (int) $u['id'],
        'URGENCE VITALE - prise en charge immediate',
        'Patient trie Niveau 1 (reanimation) aux urgences : ' . $motif . '. Merci de le prendre en charge sans delai.',
        'urgence',
        '/SGESS/public/urgences'
    );
    $nb++;
}

echo "Passage d'urgence cree : #{$passageId} (reanimation, en attente)." . PHP_EOL;
echo "Alertes envoyees au personnel des urgences : {$nb}" . PHP_EOL;
echo 'Termine.' . PHP_EOL;
