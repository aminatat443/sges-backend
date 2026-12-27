<?php

declare(strict_types=1);

/**
 * Seed de demonstration (23/07/2026) : consultations DU JOUR au CHU Novacare.
 * Mix realiste de consultations en cours et cloturees, sur plusieurs praticiens (medecine generale,
 * ophtalmologie, maternite/CPN, ORL pre-operatoire) et plusieurs patients.
 *
 * Execution : php database/seeds/demo_consultations_jour.php
 * Idempotent : chaque consultation est dedupliquee par (patient, praticien, date du jour, motif).
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;

$pdo = Database::getConnection();
$aujourdhui = date('Y-m-d');

// [patient, praticien, interne, type, statut, debut, fin, motif, diagnostic, traitement, TA, FC, temp]
$consultations = [
    [45, 106, null, 'pre_operatoire', 'cloturee', '08:00', '08:20', 'Bilan pre-operatoire amygdalectomie', 'Amygdales cryptiques, patiente apte', 'Consignes de jeune pre-operatoire', '118/76', 78, 36.8],
    [46, 96, 97, 'generale', 'cloturee', '08:30', '08:55', 'Fievre et cephalees depuis 3 jours', 'Paludisme simple (TDR positif)', 'Artemether-lumefantrine, paracetamol', '120/80', 92, 38.6],
    [58, 100, null, 'suivi', 'cloturee', '09:00', '09:25', 'Consultation prenatale (CPN) - 3e trimestre', 'Grossesse evolutive normale (32 SA)', 'Fer + acide folique, prochain rendez-vous dans 3 semaines', '110/70', 84, 36.9],
    [48, 96, null, 'generale', 'cloturee', '09:30', '09:50', 'Toux persistante', 'Bronchite aigue', 'Antitussif, hydratation, repos', '124/82', 88, 37.4],
    [54, 103, null, 'specialisee', 'cloturee', '10:00', '10:25', 'Baisse progressive de l\'acuite visuelle', 'Cataracte debutante oeil droit', 'Surveillance, correction optique', '128/84', 76, 36.7],
    [50, 96, null, 'suivi', 'en_cours', '11:00', null, 'Suivi hypertension arterielle', null, null, '145/92', 90, 36.8],
    [52, 96, 97, 'generale', 'en_cours', '11:30', null, 'Douleurs abdominales', null, null, '122/78', 86, 37.1],
    [56, 103, null, 'specialisee', 'en_cours', '12:00', null, 'Controle glaucome chronique', null, null, null, null, null],
    [60, 100, null, 'suivi', 'en_cours', '12:30', null, 'Consultation prenatale (CPN) - 2e trimestre', null, null, '112/72', 82, 36.9],
    [47, 106, null, 'pre_operatoire', 'en_cours', '13:00', null, 'Bilan pre-operatoire septoplastie', null, null, '120/80', 74, 36.6],
];

$existe = $pdo->prepare(
    'SELECT COUNT(*) FROM consultations
     WHERE patient_id = :patient_id AND professionnel_id = :professionnel_id
       AND date_consultation = :date AND motif = :motif AND deleted_at IS NULL'
);

$insert = $pdo->prepare(
    'INSERT INTO consultations
        (patient_id, professionnel_id, interne_id, etablissement_id, type_consultation, date_consultation,
         heure_debut, heure_fin, statut, motif, diagnostic_principal, traitement,
         tension_arterielle, frequence_cardiaque, temperature)
     VALUES
        (:patient_id, :professionnel_id, :interne_id, 5, :type, :date,
         :heure_debut, :heure_fin, :statut, :motif, :diagnostic, :traitement,
         :ta, :fc, :temp)'
);

$nb = 0;
foreach ($consultations as $c) {
    [$patient, $prof, $interne, $type, $statut, $debut, $fin, $motif, $diag, $trait, $ta, $fc, $temp] = $c;

    $existe->execute([
        'patient_id' => $patient,
        'professionnel_id' => $prof,
        'date' => $aujourdhui,
        'motif' => $motif,
    ]);
    if ((int) $existe->fetchColumn() > 0) {
        continue; // deja seede aujourd'hui
    }

    $insert->execute([
        'patient_id' => $patient,
        'professionnel_id' => $prof,
        'interne_id' => $interne,
        'type' => $type,
        'date' => $aujourdhui,
        'heure_debut' => $aujourdhui . ' ' . $debut . ':00',
        'heure_fin' => $fin !== null ? $aujourdhui . ' ' . $fin . ':00' : null,
        'statut' => $statut,
        'motif' => $motif,
        'diagnostic' => $diag,
        'traitement' => $trait,
        'ta' => $ta,
        'fc' => $fc,
        'temp' => $temp,
    ]);
    $nb++;
}

echo "Consultations du jour ajoutees : {$nb}" . PHP_EOL;
echo 'Termine.' . PHP_EOL;
