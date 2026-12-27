<?php

declare(strict_types=1);

/**
 * Seed de demonstration "du jour" (etablissement 1 - Hopital General Idrissa Pouye).
 *
 * Rend les interfaces demonstratives pour TOUS les roles : rendez-vous du jour aux statuts varies
 * (salle d'attente = "arrive", en consultation, a venir "confirme"/"en_attente", termines),
 * consultations du jour (en cours + cloturees), repartis sur les 3 praticiens de reference
 * (Dr Diop res.16, Dr Ndiaye res.17, Dr Fall res.18). Les creneaux occupes disparaissent
 * naturellement des creneaux libres du planning.
 *
 * Anchré sur CURDATE() : idempotent le meme jour (garde sur le nombre de RV "arrive"), et
 * re-jouable un autre jour pour rafraichir la demo. Lancer :  php database/seeds/demo_jour.php
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;

$pdo = Database::getConnection();
$etab = 1;

$deja = (int) $pdo->query(
    "SELECT COUNT(*) FROM rendez_vous WHERE etablissement_id={$etab} AND date_rdv=CURDATE() AND statut='arrive' AND deleted_at IS NULL"
)->fetchColumn();
if ($deja >= 4) {
    echo "Demo du jour deja presente ({$deja} en salle d'attente) - rien a faire.\n";
    exit(0);
}

// [ressource_pro, heure, patient, type_rdv, statut, motif, priorite_salle]
$rvs = [
    [16, '09:00', 30, 'consultation_generale',    'arrive',          'Suivi de tension arterielle',  'normale'],
    [16, '09:30', 31, 'consultation_specialisee', 'arrive',          'Douleurs abdominales',         'urgente'],
    [17, '09:00', 32, 'consultation_generale',    'arrive',          'Controle de la glycemie',      'normale'],
    [18, '10:00', 33, 'consultation_specialisee', 'arrive',          'Consultation pre-operatoire',  'tres_urgente'],
    [16, '08:30', 34, 'consultation_generale',    'en_consultation', 'Fievre persistante',           null],
    [17, '08:30', 35, 'consultation_specialisee', 'en_consultation', 'Bilan diabetique',             null],
    [16, '10:00', 36, 'consultation_generale',    'confirme',        'Renouvellement d ordonnance',  null],
    [16, '10:30', 37, 'controle',                 'en_attente',      'Controle post-traitement',     null],
    [17, '15:00', 38, 'consultation_specialisee', 'confirme',        'Suivi du diabete',             null],
    [17, '15:30', 39, 'vaccination',              'en_attente',      'Vaccination',                  null],
    [18, '15:00', 40, 'consultation_specialisee', 'confirme',        'Consultation chirurgicale',    null],
    [18, '16:00', 42, 'consultation_generale',    'en_attente',      'Avis chirurgical',             null],
    [16, '08:00', 44, 'consultation_generale',    'termine',         'Consultation terminee',        null],
    [17, '08:00', 66, 'consultation_generale',    'termine',         'Consultation terminee',        null],
];

$stmt = $pdo->prepare(
    "INSERT INTO rendez_vous
        (patient_id, professionnel_ressource_id, etablissement_id, type_rendez_vous, date_rdv, heure_rdv,
         duree_minutes, motif, statut, priorite_salle_attente, heure_arrivee, created_at, updated_at)
     VALUES
        (:p, :pr, {$etab}, :type, CURDATE(), :h, 30, :motif, :statut, :prio, :arrivee, NOW(), NOW())"
);

$nbRv = 0;
foreach ($rvs as [$pr, $h, $p, $type, $statut, $motif, $prio]) {
    $stmt->execute([
        'p' => $p, 'pr' => $pr, 'type' => $type, 'h' => $h, 'motif' => $motif, 'statut' => $statut,
        'prio' => $statut === 'arrive' ? $prio : null,
        'arrivee' => $statut === 'arrive' ? date('Y-m-d H:i:s') : null,
    ]);
    $nbRv++;
}

// [pro_user, patient, type, statut, motif, diagnostic|null, heure_debut, heure_fin|null]
$consuls = [
    [80, 67, 'generale',    'cloturee', 'Consultation Medecine generale', 'Syndrome grippal',       '08:15:00', '08:45:00'],
    [81, 68, 'suivi',       'en_cours', 'Consultation Diabetologie',      null,                     '09:00:00', null],
    [80, 28, 'generale',    'cloturee', 'Consultation Medecine generale', 'Hypertension controlee', '10:00:00', '10:30:00'],
    [82, 36, 'specialisee', 'en_cours', 'Consultation Chirurgie',         null,                     '11:00:00', null],
];

$stmtC = $pdo->prepare(
    "INSERT INTO consultations
        (patient_id, professionnel_id, etablissement_id, type_consultation, date_consultation, heure_debut,
         heure_fin, statut, motif, diagnostic_principal, created_at, updated_at)
     VALUES
        (:p, :pr, {$etab}, :type, CURDATE(), CONCAT(CURDATE(),' ',:debut), :fin, :statut, :motif, :diag, NOW(), NOW())"
);
$majDossier = $pdo->prepare("UPDATE patients SET dossier_medical_complet=1 WHERE id=:id");

$nbC = 0;
foreach ($consuls as [$pr, $p, $type, $statut, $motif, $diag, $debut, $fin]) {
    $stmtC->execute([
        'p' => $p, 'pr' => $pr, 'type' => $type, 'debut' => $debut,
        'fin' => $fin !== null ? date('Y-m-d') . ' ' . $fin : null,
        'statut' => $statut, 'motif' => $motif, 'diag' => $diag,
    ]);
    if ($statut === 'cloturee') {
        $majDossier->execute(['id' => $p]);
    }
    $nbC++;
}

echo "Seed OK : {$nbRv} rendez-vous du jour + {$nbC} consultations du jour (etablissement {$etab}).\n";
