<?php

declare(strict_types=1);

/**
 * Donnees de demonstration - portail patient (Phase 3, 18/07/2026) : quelques examens AVEC resultats
 * disponibles pour le patient de demonstration (compte Google "Awa Ndiaye", CHU Novacare) afin d'illustrer
 * le telechargement du compte rendu depuis l'espace patient. Idempotent : ne fait rien si le patient
 * a deja des examens. Execution : php database/seeds/demo_examens_portail.php
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;

$pdo = Database::getConnection();

// Patient de demo : compte Google "Awa Ndiaye" (CHU Novacare). A defaut, on prend le 1er compte portail Fann.
$patientId = (int) ($pdo->query("SELECT id FROM patients WHERE google_id = 'google-demo-patient' AND deleted_at IS NULL LIMIT 1")->fetchColumn() ?: 0);
if ($patientId === 0) {
    $patientId = (int) ($pdo->query("SELECT id FROM patients WHERE etablissement_id = 5 AND mot_de_passe IS NOT NULL AND deleted_at IS NULL ORDER BY id LIMIT 1")->fetchColumn() ?: 0);
}
if ($patientId === 0) {
    echo "Aucun patient de demonstration du portail trouve. Rien a faire." . PHP_EOL;
    exit(0);
}

$dejaExamens = $pdo->prepare('SELECT 1 FROM examens WHERE patient_id = :p AND deleted_at IS NULL LIMIT 1');
$dejaExamens->execute(['p' => $patientId]);
if ($dejaExamens->fetchColumn() !== false) {
    echo "Le patient #{$patientId} a deja des examens. Rien a faire." . PHP_EOL;
    exit(0);
}

$prescripteur = (int) ($pdo->query("SELECT id FROM utilisateurs WHERE email = 'amadou.diallo@fann.sn' LIMIT 1")->fetchColumn() ?: 0);
$services = [];
foreach ($pdo->query("SELECT nom, id FROM services WHERE etablissement_id = 5 AND deleted_at IS NULL") as $s) {
    $services[$s['nom']] = (int) $s['id'];
}
$serviceParDefaut = $services['Medecine generale'] ?? (int) reset($services) ?: null;

$examens = [
    [
        'type' => 'radiographie', 'service' => $serviceParDefaut, 'jours' => 12,
        'indication' => 'Toux persistante depuis 3 semaines',
        'conclusion' => 'Radiographie thoracique sans anomalie parenchymateuse ni epanchement. Silhouette cardiaque normale.',
        'detail' => "Champs pulmonaires clairs et symetriques. Absence de foyer de condensation. Culs-de-sac pleuraux libres. Pas de cardiomegalie. Structures osseuses visibles sans lesion.",
    ],
    [
        'type' => 'analyse_biologique', 'service' => $serviceParDefaut, 'jours' => 6,
        'indication' => 'Bilan de controle',
        'conclusion' => 'Numeration formule sanguine dans les limites de la normale. Glycemie a jeun normale.',
        'detail' => "Hemoglobine 13,2 g/dL. Leucocytes 6 800/mm3. Plaquettes 245 000/mm3. Glycemie a jeun 0,92 g/L. Creatininemie 8 mg/L.",
    ],
    [
        'type' => 'irm', 'service' => $services['Ophtalmologie'] ?? $serviceParDefaut, 'jours' => 3,
        'indication' => 'Cephalees recurrentes',
        'conclusion' => 'IRM cerebrale sans anomalie decelable. Pas de processus expansif.',
        'detail' => "Parenchyme cerebral d'aspect normal. Systeme ventriculaire de taille et de morphologie normales. Absence de prise de contraste anormale. Structures de la ligne mediane en place.",
    ],
];

$stmt = $pdo->prepare(
    "INSERT INTO examens
        (etablissement_id, patient_id, prescripteur_id, service_id, type_examen, indication, priorite, statut,
         date_prescription, date_planifiee, realise_par, resultat_conclusion, resultat_detail, date_resultat)
     VALUES
        (5, :p, :presc, :service, :type, :indication, 'normale', 'resultat_disponible',
         :date_presc, :date_plan, :realise, :conclusion, :detail, :date_res)"
);

$n = 0;
foreach ($examens as $ex) {
    $datePresc = date('Y-m-d H:i:s', strtotime('-' . $ex['jours'] . ' days'));
    $datePlan = date('Y-m-d H:i:s', strtotime('-' . ($ex['jours'] - 1) . ' days'));
    $dateRes = date('Y-m-d H:i:s', strtotime('-' . max(1, $ex['jours'] - 2) . ' days'));
    $stmt->execute([
        'p' => $patientId, 'presc' => $prescripteur ?: null, 'service' => $ex['service'],
        'type' => $ex['type'], 'indication' => $ex['indication'],
        'date_presc' => $datePresc, 'date_plan' => $datePlan, 'realise' => $prescripteur ?: null,
        'conclusion' => $ex['conclusion'], 'detail' => $ex['detail'], 'date_res' => $dateRes,
    ]);
    $n++;
}

echo "Portail demo : {$n} examen(s) avec resultat cree(s) pour le patient #{$patientId}." . PHP_EOL;
