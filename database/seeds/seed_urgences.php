<?php

declare(strict_types=1);

/**
 * Seed de demonstration du module Urgences (14/07/2026, chapitre 3.9-C) :
 * - deux comptes urgentistes @sges.sn (Dr Ousmane Sene, Ndeye Ndour) ;
 * - trois passages actifs (a trier / tres urgent avec lit / en cours) + un sorti.
 *
 * Execution : php database/seeds/seed_urgences.php (apres les deux autres seeds).
 * Idempotent : garde sur urgentistesene@sges.sn.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Models\Lit;
use App\Models\PassageUrgence;
use App\Models\Utilisateur;
use App\Services\Database;

$pdo = Database::getConnection();

$stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :email');
$stmt->execute(['email' => 'urgentistesene@sges.sn']);

if ($stmt->fetch() !== false) {
    echo 'Seed deja applique (urgentistesene@sges.sn existe). Rien a faire.' . PHP_EOL;
    exit(0);
}

$roles = [];
foreach ($pdo->query('SELECT id, nom FROM roles') as $ligne) {
    $roles[$ligne['nom']] = (int) $ligne['id'];
}

$idPatient = static function (string $nom) use ($pdo): int {
    $stmt = $pdo->prepare(
        "SELECT p.id FROM patients p
         WHERE p.nom = :nom AND p.etablissement_id = 1 AND p.statut = 'actif'
           AND NOT EXISTS (SELECT 1 FROM hospitalisations h WHERE h.patient_id = p.id AND h.statut = 'en_cours' AND h.deleted_at IS NULL)
         LIMIT 1"
    );
    $stmt->execute(['nom' => $nom]);
    $id = $stmt->fetchColumn();

    if ($id === false) {
        fwrite(STDERR, "Patient {$nom} indisponible : executer d'abord les seeds precedents." . PHP_EOL);
        exit(1);
    }

    return (int) $id;
};

$motDePasse = password_hash('Sges@2026!', PASSWORD_ARGON2ID);

$pdo->beginTransaction();

try {
    // ---------- Comptes urgentistes ----------
    $drSene = Utilisateur::create([
        'etablissement_id' => 1, 'role_id' => $roles['urgentiste'],
        'nom' => 'Sene', 'prenom' => 'Ousmane', 'email' => 'urgentistesene@sges.sn',
        'telephone' => '+221 77 902 45 18', 'mot_de_passe' => $motDePasse, 'statut' => 'actif',
    ]);
    Utilisateur::create([
        'etablissement_id' => 1, 'role_id' => $roles['infirmier_urgentiste'],
        'nom' => 'Ndour', 'prenom' => 'Ndeye', 'email' => 'infirmiereurgencesndour@sges.sn',
        'telephone' => '+221 76 481 33 07', 'mot_de_passe' => $motDePasse, 'statut' => 'actif',
    ]);

    $infirmiereTriage = $pdo->query("SELECT id FROM utilisateurs WHERE email = 'infirmiereurgencesndour@sges.sn'")->fetchColumn();

    // ---------- Passages ----------
    // 1. Arrive il y a 12 minutes, pas encore trie.
    $p1 = PassageUrgence::create([
        'patient_id' => $idPatient('Mbodj'), 'etablissement_id' => 1,
        'motif' => 'Chute de moto-taxi : plaie du cuir chevelu et douleur au poignet droit.',
    ]);
    $pdo->exec("UPDATE passages_urgences SET heure_arrivee = DATE_SUB(NOW(), INTERVAL 12 MINUTE) WHERE id = {$p1}");

    // 2. Trie tres urgent il y a 25 minutes, lit de salle d'urgence attribue, en attente medecin.
    $p2 = PassageUrgence::create([
        'patient_id' => $idPatient('Gning'), 'etablissement_id' => 1,
        'motif' => 'Douleur thoracique intense irradiant au bras gauche, sueurs.',
    ]);
    $pdo->exec("UPDATE passages_urgences SET heure_arrivee = DATE_SUB(NOW(), INTERVAL 40 MINUTE) WHERE id = {$p2}");
    PassageUrgence::trier($p2, 'tres_urgent', 'TA 15/9, FC 108, patient angoisse. ECG demande.', (int) $infirmiereTriage);
    $pdo->exec("UPDATE passages_urgences SET heure_triage = DATE_SUB(NOW(), INTERVAL 25 MINUTE) WHERE id = {$p2}");
    $litsUrgence = Lit::listerUrgencesDisponibles(1);
    if ($litsUrgence !== []) {
        Lit::updateStatut((int) $litsUrgence[0]['id'], 'occupe');
        PassageUrgence::attribuerLit($p2, (int) $litsUrgence[0]['id']);
    }

    // 3. Trie urgent puis pris en charge par le Dr Sene (en cours).
    $p3 = PassageUrgence::create([
        'patient_id' => $idPatient('Samb'), 'etablissement_id' => 1,
        'motif' => 'Crise d\'asthme ne cedant pas au traitement habituel.',
    ]);
    $pdo->exec("UPDATE passages_urgences SET heure_arrivee = DATE_SUB(NOW(), INTERVAL 65 MINUTE) WHERE id = {$p3}");
    PassageUrgence::trier($p3, 'urgent', 'Sibilants diffus, SpO2 93 %, dyspnee de repos.', (int) $infirmiereTriage);
    $pdo->exec("UPDATE passages_urgences SET heure_triage = DATE_SUB(NOW(), INTERVAL 55 MINUTE) WHERE id = {$p3}");
    PassageUrgence::prendreEnCharge($p3, $drSene);
    $pdo->exec("UPDATE passages_urgences SET heure_prise_en_charge = DATE_SUB(NOW(), INTERVAL 30 MINUTE) WHERE id = {$p3}");

    // 4. Passage clos du jour (sorti apres soins).
    $p4 = PassageUrgence::create([
        'patient_id' => $idPatient('Faye'), 'etablissement_id' => 1,
        'motif' => 'Entorse de cheville au football.',
    ]);
    $pdo->exec("UPDATE passages_urgences
        SET heure_arrivee = DATE_SUB(NOW(), INTERVAL 4 HOUR),
            niveau_triage = 'moins_urgent', heure_triage = DATE_SUB(NOW(), INTERVAL 225 MINUTE),
            triage_par = {$infirmiereTriage}, medecin_id = {$drSene},
            heure_prise_en_charge = DATE_SUB(NOW(), INTERVAL 3 HOUR),
            statut = 'sorti', heure_sortie = DATE_SUB(NOW(), INTERVAL 150 MINUTE)
        WHERE id = {$p4}");

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'ECHEC DU SEED : ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo 'Seed urgences applique :' . PHP_EOL;
echo '  - urgentistesene@sges.sn (Dr Ousmane Sene, urgentiste)' . PHP_EOL;
echo '  - infirmiereurgencesndour@sges.sn (Ndeye Ndour, infirmiere urgentiste)' . PHP_EOL;
echo '  - 3 passages actifs (a trier / tres urgent avec lit / en cours) + 1 sorti aujourd\'hui.' . PHP_EOL;
