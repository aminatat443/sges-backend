<?php

declare(strict_types=1);

/**
 * Seed de demonstration : examens prescrits par CHAQUE medecin, pour peupler l'ecran "Mes examens".
 * Pour chaque prescripteur (medecin, specialiste, chirurgien, urgentiste, sage-femme, interne) des
 * etablissements de demo (1 et 5), on cree quelques examens varies (type, priorite, statut) sur des
 * patients de son etablissement. Idempotent par medecin (n'ajoute rien si le medecin a deja >= 3 examens).
 *
 * Lancer : php database/seeds/demo_examens.php
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;

$pdo = Database::getConnection();

// Modeles d'examens [type_examen, indication, priorite, statut] varies (rotation par medecin).
$modeles = [
    ['analyse_biologique', 'Numeration formule sanguine (NFS)',        'normale', 'resultat_disponible'],
    ['radiographie',       'Radiographie thoracique de face',          'normale', 'planifie'],
    ['echographie',        'Echographie abdominale',                   'normale', 'prescrit'],
    ['scanner',            'Scanner cerebral sans injection',           'urgente', 'en_cours'],
    ['irm',                'IRM du genou droit',                        'normale', 'prescrit'],
    ['analyse_biologique', 'Bilan renal et ionogramme',                'urgente', 'planifie'],
    ['autre',             'Fond d\'oeil / examen ophtalmologique',      'normale', 'resultat_disponible'],
    ['radiographie',       'Radiographie du poignet (traumatisme)',     'urgente', 'prescrit'],
];

$prescripteurs = array_map('intval', $pdo->query(
    "SELECT u.id FROM utilisateurs u JOIN roles r ON r.id=u.role_id
     WHERE u.etablissement_id IN (1,5) AND u.deleted_at IS NULL
       AND r.nom IN ('medecin','medecin_specialiste','chirurgien','urgentiste','sage_femme','interne')"
)->fetchAll(\PDO::FETCH_COLUMN));

$ins = $pdo->prepare(
    "INSERT INTO examens
        (etablissement_id, patient_id, consultation_id, prescripteur_id, service_id, type_examen,
         indication, priorite, statut, date_prescription, resultat_conclusion, date_resultat, created_at, updated_at)
     VALUES
        (:e, :p, NULL, :pr, NULL, :type, :ind, :prio, :statut, DATE_SUB(CURDATE(), INTERVAL :j DAY),
         :concl, :dres, NOW(), NOW())"
);

$total = 0;
$ignores = 0;
foreach ($prescripteurs as $i => $pr) {
    // Idempotence par medecin.
    $deja = (int) $pdo->query("SELECT COUNT(*) FROM examens WHERE prescripteur_id={$pr} AND deleted_at IS NULL")->fetchColumn();
    if ($deja >= 3) {
        $ignores++;
        continue;
    }

    $etab = (int) $pdo->query("SELECT etablissement_id FROM utilisateurs WHERE id={$pr}")->fetchColumn();
    $patients = array_map('intval', $pdo->query(
        "SELECT id FROM patients WHERE etablissement_id={$etab} AND statut='actif' AND deleted_at IS NULL ORDER BY id LIMIT 30"
    )->fetchAll(\PDO::FETCH_COLUMN));
    if ($patients === []) {
        continue;
    }

    // 3 examens par medecin, modeles decales pour varier d'un medecin a l'autre.
    for ($k = 0; $k < 3; $k++) {
        [$type, $ind, $prio, $statut] = $modeles[($i + $k) % count($modeles)];
        $patient = $patients[($i + $k) % count($patients)];
        $concl = $statut === 'resultat_disponible' ? 'Resultat sans anomalie significative.' : null;
        $dres = $statut === 'resultat_disponible' ? date('Y-m-d') : null;
        $ins->bindValue('e', $etab, \PDO::PARAM_INT);
        $ins->bindValue('p', $patient, \PDO::PARAM_INT);
        $ins->bindValue('pr', $pr, \PDO::PARAM_INT);
        $ins->bindValue('type', $type);
        $ins->bindValue('ind', $ind);
        $ins->bindValue('prio', $prio);
        $ins->bindValue('statut', $statut);
        $ins->bindValue('j', $k, \PDO::PARAM_INT);
        $ins->bindValue('concl', $concl);
        $ins->bindValue('dres', $dres);
        $ins->execute();
        $total++;
    }
}

echo "Seed examens OK : {$total} examens crees pour " . (count($prescripteurs) - $ignores) . " medecin(s) ({$ignores} deja pourvus).\n";
