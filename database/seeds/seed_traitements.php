<?php

declare(strict_types=1);

/**
 * Seed de demonstration du module Traitements (14/07/2026, chapitre 3.9-D) :
 * traitements en cours pour les patients hospitalises (avec administrations du jour,
 * dont un probleme signale), un traitement a renouveler et un termine.
 *
 * Execution : php database/seeds/seed_traitements.php (apres les seeds precedents).
 * Idempotent : garde sur l'existence d'un traitement.
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Models\ActeTraitement;
use App\Models\AdministrationTraitement;
use App\Models\Traitement;
use App\Services\Database;

$pdo = Database::getConnection();

if ((int) $pdo->query('SELECT COUNT(*) FROM traitements')->fetchColumn() > 0) {
    echo 'Seed deja applique (des traitements existent). Rien a faire.' . PHP_EOL;
    exit(0);
}

$idUtilisateur = static function (string $email) use ($pdo): int {
    $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $id = $stmt->fetchColumn();

    if ($id === false) {
        fwrite(STDERR, "Utilisateur {$email} introuvable." . PHP_EOL);
        exit(1);
    }

    return (int) $id;
};

$idPatient = static function (string $nom) use ($pdo): int {
    $stmt = $pdo->prepare("SELECT id FROM patients WHERE nom = :nom AND etablissement_id = 1 LIMIT 1");
    $stmt->execute(['nom' => $nom]);

    return (int) $stmt->fetchColumn();
};

$drDiop = $idUtilisateur('medecindiop@sges.sn');
$drNdiaye = $idUtilisateur('medecinndiaye@sges.sn');
$infSarr = $idUtilisateur('infirmieresarr@sges.sn');
$infNdour = $idUtilisateur('infirmiereurgencesndour@sges.sn');

$pdo->beginTransaction();

try {
    // ---------- 1. Protocole diabete (Ibrahima Sow, hospitalise, Dr Ndiaye) ----------
    $t1 = Traitement::create([
        'patient_id' => $idPatient('Sow'), 'etablissement_id' => 1,
        'medecin_id' => $drNdiaye, 'infirmier_referent_id' => $infSarr,
        'libelle' => 'Protocole insuline et surveillance glycemique',
        'observations' => 'Adapter les doses selon la glycemie capillaire. Prevenir en cas de glycemie < 0,70 g/L.',
        'date_debut' => date('Y-m-d', strtotime('-2 days')),
        'date_fin_prevue' => date('Y-m-d', strtotime('+4 days')),
        'statut' => 'en_cours',
    ]);
    $a1 = ActeTraitement::create(['traitement_id' => $t1, 'type' => 'surveillance', 'libelle' => 'Glycemie capillaire', 'details' => 'Avant chaque repas et au coucher', 'frequence_par_jour' => 4, 'duree_jours' => 6]);
    $a2 = ActeTraitement::create(['traitement_id' => $t1, 'type' => 'injection', 'libelle' => 'Insuline rapide 8 UI', 'details' => 'Sous-cutanee, adapter selon protocole', 'frequence_par_jour' => 3, 'duree_jours' => 6]);
    $a3 = ActeTraitement::create(['traitement_id' => $t1, 'type' => 'perfusion', 'libelle' => 'NaCl 0,9 % 500 ml', 'details' => 'Sur 8 heures', 'frequence_par_jour' => 1, 'duree_jours' => 3]);

    // Administrations du jour et d'hier (journal vivant)
    $insAdm = $pdo->prepare(
        'INSERT INTO administrations_traitement (traitement_id, acte_id, administre_par, statut, observations, created_at)
         VALUES (:t, :a, :u, :s, :o, :c)'
    );
    $insAdm->execute(['t' => $t1, 'a' => $a1, 'u' => $infSarr, 's' => 'administre', 'o' => '1,26 g/L', 'c' => date('Y-m-d 07:45:00', strtotime('-1 day'))]);
    $insAdm->execute(['t' => $t1, 'a' => $a2, 'u' => $infSarr, 's' => 'administre', 'o' => null, 'c' => date('Y-m-d 08:05:00', strtotime('-1 day'))]);
    $insAdm->execute(['t' => $t1, 'a' => $a1, 'u' => $infSarr, 's' => 'administre', 'o' => '1,14 g/L', 'c' => date('Y-m-d') . ' 07:30:00']);
    $insAdm->execute(['t' => $t1, 'a' => $a2, 'u' => $infSarr, 's' => 'administre', 'o' => null, 'c' => date('Y-m-d') . ' 07:50:00']);
    $insAdm->execute(['t' => $t1, 'a' => $a3, 'u' => $infNdour, 's' => 'probleme', 'o' => 'Voie veineuse infiltree, perfusion reposee sur l\'autre bras', 'c' => date('Y-m-d') . ' 09:10:00']);

    // ---------- 2. Antibiotherapie (El Hadji Kebe, hospitalise, Dr Diop) ----------
    $t2 = Traitement::create([
        'patient_id' => $idPatient('Kebe'), 'etablissement_id' => 1,
        'medecin_id' => $drDiop, 'infirmier_referent_id' => $infSarr,
        'libelle' => 'Antibiotherapie IV - pneumopathie',
        'observations' => 'Reevaluation clinique a 72 h. Oxygene si SpO2 < 92 %.',
        'date_debut' => date('Y-m-d', strtotime('-1 day')),
        'date_fin_prevue' => date('Y-m-d', strtotime('+6 days')),
        'statut' => 'en_cours',
    ]);
    $a4 = ActeTraitement::create(['traitement_id' => $t2, 'type' => 'perfusion', 'libelle' => 'Amoxicilline-clavulanique 1 g IV', 'details' => 'Dans 100 ml NaCl sur 30 min', 'frequence_par_jour' => 3, 'duree_jours' => 7]);
    $a5 = ActeTraitement::create(['traitement_id' => $t2, 'type' => 'surveillance', 'libelle' => 'SpO2 et frequence respiratoire', 'details' => null, 'frequence_par_jour' => 3, 'duree_jours' => 7]);
    ActeTraitement::create(['traitement_id' => $t2, 'type' => 'recommandation', 'libelle' => 'Position demi-assise, kinesitherapie respiratoire', 'details' => null, 'frequence_par_jour' => null, 'duree_jours' => null]);

    $insAdm->execute(['t' => $t2, 'a' => $a4, 'u' => $infSarr, 's' => 'administre', 'o' => null, 'c' => date('Y-m-d') . ' 06:55:00']);
    $insAdm->execute(['t' => $t2, 'a' => $a5, 'u' => $infSarr, 's' => 'administre', 'o' => 'SpO2 95 %, FR 20/min', 'c' => date('Y-m-d') . ' 07:00:00']);

    // ---------- 3. Traitement ambulatoire a renouveler (Rokhaya Cisse, Dr Diop) ----------
    $t3 = Traitement::create([
        'patient_id' => $idPatient('Cisse'), 'etablissement_id' => 1,
        'medecin_id' => $drDiop, 'infirmier_referent_id' => null,
        'libelle' => 'Traitement antihypertenseur',
        'observations' => 'Automesure tensionnelle a domicile 2 fois par semaine.',
        'date_debut' => date('Y-m-d', strtotime('-32 days')),
        'date_fin_prevue' => date('Y-m-d', strtotime('-2 days')),
        'statut' => 'en_cours', // passera automatiquement "a_renouveler" a la premiere lecture
    ]);
    ActeTraitement::create(['traitement_id' => $t3, 'type' => 'medicament', 'libelle' => 'Amlodipine 5 mg', 'details' => '1 comprime le matin', 'frequence_par_jour' => 1, 'duree_jours' => 30]);

    // ---------- 4. Traitement termine (Astou Ndoye, Dr Diop) ----------
    $t4 = Traitement::create([
        'patient_id' => $idPatient('Ndoye'), 'etablissement_id' => 1,
        'medecin_id' => $drDiop, 'infirmier_referent_id' => null,
        'libelle' => 'Rehydratation orale - gastro-enterite',
        'observations' => null,
        'date_debut' => date('Y-m-d', strtotime('-6 days')),
        'date_fin_prevue' => date('Y-m-d', strtotime('-1 day')),
        'statut' => 'en_cours',
    ]);
    ActeTraitement::create(['traitement_id' => $t4, 'type' => 'recommandation', 'libelle' => 'SRO apres chaque selle liquide, alimentation legere', 'details' => null, 'frequence_par_jour' => null, 'duree_jours' => 5]);
    Traitement::updateStatut($t4, 'termine');

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'ECHEC DU SEED : ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

echo 'Seed traitements applique : 4 traitements (2 en cours avec administrations du jour' . PHP_EOL;
echo 'dont 1 probleme signale, 1 a renouveler, 1 termine).' . PHP_EOL;
