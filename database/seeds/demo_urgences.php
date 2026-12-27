<?php

declare(strict_types=1);

/**
 * Seed de demonstration URGENCES (etablissement 1, service Urgences).
 *
 * Cree au besoin des salles d'urgence + lits (box), puis des passages aux urgences aux niveaux de
 * triage varies (reanimation -> non urgent) et statuts varies (a trier, en attente, en cours). Les
 * passages "en cours" sont places dans un box (salle) et pris en charge par le medecin urgentiste.
 * Rend demonstratif le dashboard urgentiste (file par priorite + salle) et infirmier urgentiste.
 *
 * Idempotent : ne fait rien si l'etablissement a deja >= 4 passages actifs. Lancer :
 *   php database/seeds/demo_urgences.php
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;

$pdo = Database::getConnection();
$etab = 1;

$actifs = (int) $pdo->query(
    "SELECT COUNT(*) FROM passages_urgences WHERE etablissement_id={$etab}
     AND statut IN ('en_attente_triage','en_attente','en_cours') AND deleted_at IS NULL"
)->fetchColumn();
if ($actifs >= 4) {
    echo "Urgences deja peuplees ({$actifs} passages actifs) - rien a faire.\n";
    exit(0);
}

// Service Urgences de l'etablissement.
$serviceUrg = (int) $pdo->query("SELECT id FROM services WHERE etablissement_id={$etab} AND nom LIKE '%rgence%' AND deleted_at IS NULL LIMIT 1")->fetchColumn();

// Box (lits) du service urgences : reutilises s'ils existent, sinon crees.
$litIds = [];
if ($serviceUrg > 0) {
    $stmt = $pdo->query("SELECT l.id FROM lits l INNER JOIN chambres c ON c.id=l.chambre_id WHERE c.service_id={$serviceUrg} AND l.deleted_at IS NULL");
    $litIds = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));

    if ($litIds === []) {
        $insC = $pdo->prepare("INSERT INTO chambres (etablissement_id, service_id, nom, type_chambre, etage, created_at, updated_at) VALUES ({$etab}, {$serviceUrg}, :nom, 'salle_urgence', 'RDC', NOW(), NOW())");
        $insL = $pdo->prepare("INSERT INTO lits (chambre_id, numero, statut, created_at, updated_at) VALUES (:c, :num, 'disponible', NOW(), NOW())");
        foreach (['Salle d urgence A' => ['Box A1', 'Box A2', 'Box A3'], 'Salle d urgence B' => ['Box B1', 'Box B2', 'Box B3']] as $nomChambre => $boxes) {
            $insC->execute(['nom' => $nomChambre]);
            $chambreId = (int) $pdo->lastInsertId();
            foreach ($boxes as $box) {
                $insL->execute(['c' => $chambreId, 'num' => $box]);
                $litIds[] = (int) $pdo->lastInsertId();
            }
        }
        echo 'Salles/box d urgence crees : ' . count($litIds) . " lits.\n";
    }
}

$medecinUrg = (int) $pdo->query("SELECT u.id FROM utilisateurs u JOIN roles r ON r.id=u.role_id WHERE r.nom='urgentiste' AND u.etablissement_id={$etab} AND u.deleted_at IS NULL LIMIT 1")->fetchColumn();

// Patients de l'etablissement sans passage actif.
$patients = array_map('intval', $pdo->query(
    "SELECT p.id FROM patients p WHERE p.etablissement_id={$etab} AND p.statut='actif' AND p.deleted_at IS NULL
     AND NOT EXISTS (SELECT 1 FROM passages_urgences pu WHERE pu.patient_id=p.id AND pu.statut IN ('en_attente_triage','en_attente','en_cours') AND pu.deleted_at IS NULL)
     ORDER BY p.id LIMIT 12"
)->fetchAll(\PDO::FETCH_COLUMN));

// [motif, niveau_triage|null, statut, minutes_depuis_arrivee, en_box?]
$passages = [
    ['Douleur thoracique aigue, suspicion d infarctus', 'reanimation',  'en_cours',          15, true],
    ['Traumatisme cranien grave apres accident',        'tres_urgent',  'en_cours',          40, true],
    ['Crise d asthme severe',                           'tres_urgent',  'en_attente',        25, false],
    ['Fracture ouverte de la jambe',                    'urgent',       'en_cours',          55, true],
    ['Fievre elevee et vomissements repetes',           'urgent',       'en_attente',        30, false],
    ['Plaie profonde a suturer',                        'moins_urgent', 'en_attente',        50, false],
    ['Douleurs abdominales a evaluer',                  null,           'en_attente_triage', 10, false],
    ['Malaise sans perte de connaissance',              null,           'en_attente_triage', 5,  false],
];

$ins = $pdo->prepare(
    "INSERT INTO passages_urgences
        (patient_id, etablissement_id, motif, niveau_triage, statut, medecin_id, lit_id, heure_arrivee, heure_triage, heure_prise_en_charge, created_at, updated_at)
     VALUES
        (:p, {$etab}, :motif, :niveau, :statut, :medecin, :lit, :arrivee, :triage, :pec, NOW(), NOW())"
);
$occuperLit = $pdo->prepare("UPDATE lits SET statut='occupe', updated_at=NOW() WHERE id=:id");

$idxLit = 0;
$nb = 0;
foreach ($passages as $i => [$motif, $niveau, $statut, $minutes, $enBox]) {
    if (!isset($patients[$i])) {
        break;
    }
    $arrivee = date('Y-m-d H:i:s', time() - $minutes * 60);
    $triage = $niveau !== null ? date('Y-m-d H:i:s', time() - ($minutes - 3) * 60) : null;
    $pec = $statut === 'en_cours' ? date('Y-m-d H:i:s', time() - ($minutes - 6) * 60) : null;

    $litId = null;
    if ($enBox && isset($litIds[$idxLit])) {
        $litId = $litIds[$idxLit];
        $idxLit++;
        $occuperLit->execute(['id' => $litId]);
    }

    $ins->execute([
        'p' => $patients[$i],
        'motif' => $motif,
        'niveau' => $niveau,
        'statut' => $statut,
        'medecin' => $statut === 'en_cours' ? ($medecinUrg ?: null) : null,
        'lit' => $litId,
        'arrivee' => $arrivee,
        'triage' => $triage,
        'pec' => $pec,
    ]);
    $nb++;
}

echo "Seed urgences OK : {$nb} passages (dont " . $idxLit . " en box).\n";
