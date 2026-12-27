<?php

declare(strict_types=1);

/**
 * Seed de demonstration pour la patiente Mariama Fall (portail patient CHU Novacare).
 *
 * Peuple l'espace patient de aminatat1553@gmail.com (patient #29) afin que ses onglets
 * (consultations, examens & resultats, rendez-vous, profil) ne soient plus vides :
 *  - normalise l'identite (Mariama Fall, sexe F, statut actif) ;
 *  - 2 allergies + 1 contact d'urgence ;
 *  - 3 consultations cloturees (constantes + diagnostic) ;
 *  - 3 examens dont 2 avec resultat telechargeable + 1 en attente ;
 *  - 2 rendez-vous (1 a venir confirme, 1 passe termine).
 *
 * ADDITIF et NON DESTRUCTIF (CLAUDE.md §12). Idempotent : marqueur [DEMO-MARIAMA],
 * refuse de tourner deux fois.
 *
 * Execution : php database/seeds/demo_patient_mariama.php
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;

$pdo = Database::getConnection();
$MARQUEUR = '[DEMO-MARIAMA]';

// ---------- Cible : la patiente, reperee par e-mail (robuste si l'id change) ----------
$stmt = $pdo->prepare("SELECT * FROM patients WHERE email = :e AND deleted_at IS NULL ORDER BY id LIMIT 1");
$stmt->execute(['e' => 'aminatat1553@gmail.com']);
$patient = $stmt->fetch();
if ($patient === false) {
    echo "Patiente aminatat1553@gmail.com introuvable. Rien a faire." . PHP_EOL;
    exit(1);
}
$pid = (int) $patient['id'];
$etab = (int) $patient['etablissement_id'];

// ---------- Garde d'idempotence ----------
$g = $pdo->prepare("SELECT COUNT(*) FROM consultations WHERE patient_id = :p AND observations LIKE :m");
$g->execute(['p' => $pid, 'm' => '%' . $MARQUEUR . '%']);
if ((int) $g->fetchColumn() > 0) {
    echo "Demo deja seedee pour le patient #{$pid}. Rien a faire." . PHP_EOL;
    exit(0);
}

// ---------- References (praticiens, salles, services) de l'etablissement ----------
$pros = $pdo->prepare("SELECT id, reference_id, nom FROM ressources_planifiables WHERE etablissement_id = :e AND type = 'professionnel' AND deleted_at IS NULL ORDER BY id");
$pros->execute(['e' => $etab]);
$professionnels = $pros->fetchAll();
if (count($professionnels) < 1) {
    echo "Aucun praticien pour l'etablissement #{$etab}. Seed impossible." . PHP_EOL;
    exit(1);
}
$proA = $professionnels[0];                                   // ex. Dr Mamadou Diop - Medecine generale
$proB = $professionnels[1] ?? $professionnels[0];             // ex. Dr Awa Ndiaye - Diabetologie
$medA = (int) $proA['reference_id'];                          // utilisateur (professionnel_id / prescripteur_id)
$medB = (int) $proB['reference_id'];
$resA = (int) $proA['id'];                                    // ressource (professionnel_ressource_id)
$resB = (int) $proB['id'];

$salleStmt = $pdo->prepare("SELECT id FROM ressources_planifiables WHERE etablissement_id = :e AND type = 'salle' AND deleted_at IS NULL ORDER BY id LIMIT 1");
$salleStmt->execute(['e' => $etab]);
$salle = $salleStmt->fetchColumn();
$salle = $salle !== false ? (int) $salle : null;

$svc = static function (string $like) use ($pdo, $etab): ?int {
    $s = $pdo->prepare("SELECT id FROM services WHERE etablissement_id = :e AND nom LIKE :n AND deleted_at IS NULL ORDER BY id LIMIT 1");
    $s->execute(['e' => $etab, 'n' => $like]);
    $r = $s->fetchColumn();

    return $r !== false ? (int) $r : null;
};
$svcRadio = $svc('%adio%') ?? $svc('%magerie%');
$svcLabo = $svc('%abo%');
$svcIrm = $svc('%IRM%') ?? $svcRadio;

$pdo->beginTransaction();

try {
    // ---------- 0. Identite coherente ----------
    $pdo->prepare("UPDATE patients SET prenom = 'Mariama', nom = 'Fall', sexe = 'F', statut = 'actif',
                   groupe_sanguin = IF(groupe_sanguin = 'inconnu', 'A+', groupe_sanguin), updated_at = NOW()
                   WHERE id = :p")->execute(['p' => $pid]);

    // ---------- 1. Allergies ----------
    $insAllergie = $pdo->prepare(
        "INSERT INTO allergies (patient_id, nom_allergene, categorie, niveau_gravite, reaction_observee, date_decouverte, statut, commentaires, created_at, updated_at)
         VALUES (:p, :nom, :cat, :grav, :reac, :dd, 'actif', :com, NOW(), NOW())"
    );
    $insAllergie->execute(['p' => $pid, 'nom' => 'Penicilline', 'cat' => 'medicamenteuse', 'grav' => 'moderee', 'reac' => 'Eruption cutanee (urticaire)', 'dd' => '2024-11-03', 'com' => $MARQUEUR]);
    $insAllergie->execute(['p' => $pid, 'nom' => 'Arachide', 'cat' => 'alimentaire', 'grav' => 'elevee', 'reac' => 'Gonflement des levres, gene respiratoire', 'dd' => '2023-06-18', 'com' => $MARQUEUR]);

    // ---------- 2. Contact d'urgence ----------
    $pdo->prepare(
        "INSERT INTO contacts_urgence (patient_id, nom, prenom, lien_parente, telephone_principal, whatsapp, statut, commentaires, created_at, updated_at)
         VALUES (:p, 'Fall', 'Ousmane', 'pere', '+221 77 512 40 18', '+221 77 512 40 18', 'actif', :com, NOW(), NOW())"
    )->execute(['p' => $pid, 'com' => $MARQUEUR]);

    // ---------- 3. Consultations ----------
    $insConsult = $pdo->prepare(
        "INSERT INTO consultations
            (patient_id, professionnel_id, etablissement_id, type_consultation, date_consultation, heure_debut, heure_fin,
             statut, statut_validation, motif, symptomes, examen_clinique, observations,
             tension_arterielle, frequence_cardiaque, temperature, saturation_oxygene, poids, taille,
             diagnostic_principal, certitude_diagnostic, traitement, created_at, updated_at)
         VALUES
            (:p, :pro, :e, :type, :d, :hd, :hf,
             'cloturee', 'soins_executes', :motif, :symp, :clin, :obs,
             :ta, :fc, :temp, :spo2, :poids, :taille,
             :diag, :cert, :ttt, NOW(), NOW())"
    );
    $consults = [
        ['pro' => $medA, 'type' => 'generale', 'd' => '2026-05-12', 'hd' => '09:15:00', 'hf' => '09:45:00',
            'motif' => 'Cephalees et fatigue persistantes', 'symp' => 'Maux de tete, asthenie depuis une semaine',
            'clin' => 'Examen neurologique sans particularite. Bonne coloration.',
            'ta' => '12/8', 'fc' => 78, 'temp' => 37.1, 'spo2' => 99, 'poids' => 62.5, 'taille' => 168,
            'diag' => 'Cephalees de tension', 'cert' => 'confirme', 'ttt' => 'Paracetamol 1g si douleur, repos, hydratation.'],
        ['pro' => $medB, 'type' => 'specialisee', 'd' => '2026-06-30', 'hd' => '11:00:00', 'hf' => '11:35:00',
            'motif' => 'Bilan et suivi', 'symp' => 'Controle de routine',
            'clin' => 'Constantes stables. Poids stable.',
            'ta' => '11/7', 'fc' => 72, 'temp' => 36.8, 'spo2' => 100, 'poids' => 62.0, 'taille' => 168,
            'diag' => 'Etat general satisfaisant', 'cert' => 'confirme', 'ttt' => 'Poursuite de l hygiene de vie. Controle dans 3 mois.'],
        ['pro' => $medA, 'type' => 'suivi', 'd' => '2026-07-14', 'hd' => '08:40:00', 'hf' => '09:05:00',
            'motif' => 'Suivi apres examens', 'symp' => 'Amelioration des symptomes',
            'clin' => 'Bonne evolution clinique.',
            'ta' => '12/7', 'fc' => 70, 'temp' => 36.9, 'spo2' => 99, 'poids' => 61.8, 'taille' => 168,
            'diag' => 'Evolution favorable', 'cert' => 'confirme', 'ttt' => 'Arret du traitement antalgique. Poursuite du suivi.'],
    ];
    $consultIds = [];
    foreach ($consults as $c) {
        $insConsult->execute([
            'p' => $pid, 'pro' => $c['pro'], 'e' => $etab, 'type' => $c['type'], 'd' => $c['d'], 'hd' => $c['hd'], 'hf' => $c['hf'],
            'motif' => $c['motif'], 'symp' => $c['symp'], 'clin' => $c['clin'], 'obs' => 'Consultation de demonstration. ' . $MARQUEUR,
            'ta' => $c['ta'], 'fc' => $c['fc'], 'temp' => $c['temp'], 'spo2' => $c['spo2'], 'poids' => $c['poids'], 'taille' => $c['taille'],
            'diag' => $c['diag'], 'cert' => $c['cert'], 'ttt' => $c['ttt'],
        ]);
        $consultIds[] = (int) $pdo->lastInsertId();
    }

    // ---------- 4. Examens ----------
    $insExamen = $pdo->prepare(
        "INSERT INTO examens
            (etablissement_id, patient_id, consultation_id, prescripteur_id, service_id, type_examen,
             indication, precisions, priorite, statut, date_prescription, date_planifiee, realise_par,
             resultat_conclusion, resultat_detail, date_resultat, created_at, updated_at)
         VALUES
            (:e, :p, :cons, :presc, :svc, :type,
             :ind, :prec, :prio, :statut, :dp, :dpl, :realise,
             :rc, :rd, :dr, NOW(), NOW())"
    );
    // 4a. Radiographie avec resultat
    $insExamen->execute([
        'e' => $etab, 'p' => $pid, 'cons' => $consultIds[0] ?? null, 'presc' => $medA, 'svc' => $svcRadio, 'type' => 'radiographie',
        'ind' => 'Cephalees persistantes', 'prec' => 'Radiographie du crane (face + profil). ' . $MARQUEUR, 'prio' => 'normale',
        'statut' => 'resultat_disponible', 'dp' => '2026-05-12', 'dpl' => '2026-05-15', 'realise' => $medA,
        'rc' => 'Radiographie du crane sans anomalie decelable.',
        'rd' => "Structures osseuses d'aspect normal. Pas de fracture ni de lesion lytique. Sinus libres.",
        'dr' => '2026-05-15 14:20:00',
    ]);
    // 4b. Analyse biologique avec resultat
    $insExamen->execute([
        'e' => $etab, 'p' => $pid, 'cons' => $consultIds[1] ?? null, 'presc' => $medB, 'svc' => $svcLabo, 'type' => 'analyse_biologique',
        'ind' => 'Bilan sanguin de controle', 'prec' => 'NFS, glycemie a jeun, bilan lipidique. ' . $MARQUEUR, 'prio' => 'normale',
        'statut' => 'resultat_disponible', 'dp' => '2026-06-30', 'dpl' => '2026-07-01', 'realise' => $medB,
        'rc' => 'Bilan biologique dans les normes.',
        'rd' => "Hemoglobine 13,2 g/dL. Glycemie a jeun 0,92 g/L. Cholesterol total 1,78 g/L. Pas d'anomalie significative.",
        'dr' => '2026-07-02 10:05:00',
    ]);
    // 4c. IRM en attente (pas encore de resultat)
    $insExamen->execute([
        'e' => $etab, 'p' => $pid, 'cons' => $consultIds[2] ?? null, 'presc' => $medA, 'svc' => $svcIrm, 'type' => 'irm',
        'ind' => 'Complement d exploration', 'prec' => 'IRM cerebrale programmee. ' . $MARQUEUR, 'prio' => 'normale',
        'statut' => 'planifie', 'dp' => '2026-07-14', 'dpl' => '2026-07-28', 'realise' => null,
        'rc' => null, 'rd' => null, 'dr' => null,
    ]);

    // ---------- 5. Rendez-vous ----------
    $insRdv = $pdo->prepare(
        "INSERT INTO rendez_vous
            (patient_id, professionnel_ressource_id, salle_ressource_id, etablissement_id, type_rendez_vous,
             date_rdv, heure_rdv, duree_minutes, motif, observations, statut, created_at, updated_at)
         VALUES
            (:p, :res, :salle, :e, :type, :d, :h, :duree, :motif, :obs, :statut, NOW(), NOW())"
    );
    // 5a. A venir (confirme)
    $insRdv->execute([
        'p' => $pid, 'res' => $resB, 'salle' => $salle, 'e' => $etab, 'type' => 'consultation_specialisee',
        'd' => '2026-07-28', 'h' => '10:30:00', 'duree' => 30, 'motif' => 'Consultation de suivi et resultats IRM',
        'obs' => 'Rendez-vous de demonstration. ' . $MARQUEUR, 'statut' => 'confirme',
    ]);
    // 5b. Passe (termine)
    $insRdv->execute([
        'p' => $pid, 'res' => $resA, 'salle' => $salle, 'e' => $etab, 'type' => 'consultation_generale',
        'd' => '2026-06-30', 'h' => '11:00:00', 'duree' => 30, 'motif' => 'Consultation de controle',
        'obs' => 'Rendez-vous de demonstration. ' . $MARQUEUR, 'statut' => 'termine',
    ]);

    $pdo->commit();
    echo "Demo seedee pour Mariama Fall (patient #{$pid}, etab #{$etab}) :" . PHP_EOL;
    echo "  - 2 allergies, 1 contact d'urgence" . PHP_EOL;
    echo "  - " . count($consultIds) . " consultations" . PHP_EOL;
    echo "  - 3 examens (2 avec resultat, 1 planifie)" . PHP_EOL;
    echo "  - 2 rendez-vous (1 a venir, 1 passe)" . PHP_EOL;
} catch (\Throwable $e) {
    $pdo->rollBack();
    echo "Echec du seed : " . $e->getMessage() . PHP_EOL;
    exit(1);
}
