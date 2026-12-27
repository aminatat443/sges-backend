<?php

declare(strict_types=1);

/**
 * Seed de demonstration du module Services + Hospitalisations (14/07/2026) pour
 * l'Hopital General Idrissa Pouye (etablissement 1) : services senegalais realistes,
 * chambres et lits generes, deux hospitalisations en cours et des lits dans chaque etat.
 *
 * Execution : php database/seeds/seed_hospitalisations.php
 * Idempotent : refuse de tourner deux fois (garde sur l'existence d'un service).
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Models\Hospitalisation;
use App\Models\Lit;
use App\Services\Database;
use App\Services\HospitalisationService;
use App\Services\ServiceHospitalierService;

$pdo = Database::getConnection();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM services WHERE etablissement_id = 1 AND deleted_at IS NULL');
$stmt->execute();

if ((int) $stmt->fetchColumn() > 0) {
    echo 'Seed deja applique (des services existent). Rien a faire.' . PHP_EOL;
    exit(0);
}

$idUtilisateur = static function (string $email) use ($pdo): int {
    $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = :email');
    $stmt->execute(['email' => $email]);
    $id = $stmt->fetchColumn();

    if ($id === false) {
        fwrite(STDERR, "Utilisateur {$email} introuvable : executer d'abord seed_donnees_senegal.php" . PHP_EOL);
        exit(1);
    }

    return (int) $id;
};

$idPatient = static function (string $nom) use ($pdo): int {
    $stmt = $pdo->prepare("SELECT id FROM patients WHERE nom = :nom AND etablissement_id = 1 AND statut = 'actif' LIMIT 1");
    $stmt->execute(['nom' => $nom]);
    $id = $stmt->fetchColumn();

    if ($id === false) {
        fwrite(STDERR, "Patient {$nom} introuvable : executer d'abord seed_donnees_senegal.php" . PHP_EOL);
        exit(1);
    }

    return (int) $id;
};

$drDiop = $idUtilisateur('medecindiop@sges.sn');
$drNdiaye = $idUtilisateur('medecinndiaye@sges.sn');

// ---------- Services, chambres et lits ----------
$insService = $pdo->prepare(
    "INSERT INTO services (etablissement_id, nom, description, statut) VALUES (1, :nom, :description, 'actif')"
);
$creerService = static function (string $nom, string $description) use ($insService, $pdo): int {
    $insService->execute(['nom' => $nom, 'description' => $description]);
    return (int) $pdo->lastInsertId();
};

$medecineInterne = $creerService('Medecine interne', 'Hospitalisation adulte polyvalente');
$pediatrie = $creerService('Pediatrie', 'Hospitalisation des enfants de 0 a 15 ans');
$maternite = $creerService('Maternite', 'Suites de couches et grossesses a risque');
$urgences = $creerService('Urgences', "Salles d'observation des urgences");

$chambresSeed = [
    // [service, nom, type, etage, nb lits]
    [$medecineInterne, 'Chambre 101', 'chambre', '1er etage', 2],
    [$medecineInterne, 'Chambre 102', 'chambre', '1er etage', 2],
    [$medecineInterne, 'Salle Mermoz', 'salle_commune', '1er etage', 6],
    [$pediatrie, 'Chambre P-01', 'chambre', '2e etage', 2],
    [$pediatrie, 'Salle Kermel', 'salle_commune', '2e etage', 4],
    [$maternite, 'Chambre M-01', 'chambre', 'RDC', 1],
    [$maternite, 'Salle Yaay Boury', 'salle_commune', 'RDC', 4],
    [$urgences, 'Salle d\'observation 1', 'salle_urgence', 'RDC', 4],
    [$urgences, 'Salle d\'observation 2', 'salle_urgence', 'RDC', 4],
];

foreach ($chambresSeed as [$serviceId, $nom, $type, $etage, $nbLits]) {
    ServiceHospitalierService::creerChambre(1, $serviceId, [
        'nom' => $nom, 'type_chambre' => $type, 'etage' => $etage, 'nb_lits' => $nbLits,
    ]);
}

// ---------- Hospitalisations en cours (via le service reel : lits -> occupe) ----------
$litLibre = static function (int $serviceId): array {
    $lits = Lit::listerDisponiblesPourService($serviceId);
    return $lits[0];
};

$litSow = $litLibre($medecineInterne);
Hospitalisation::create([
    'patient_id' => $idPatient('Sow'), 'etablissement_id' => 1,
    'service_id' => $medecineInterne, 'lit_id' => (int) $litSow['id'], 'medecin_id' => $drNdiaye,
    'motif' => 'Decompensation diabetique : hyperglycemie majeure, mise sous protocole insuline.',
    'date_admission' => date('Y-m-d H:i:s', strtotime('-2 days 10:40')),
    'date_sortie_prevue' => date('Y-m-d', strtotime('+3 days')),
]);
Lit::updateStatut((int) $litSow['id'], 'occupe');

$litKebe = $litLibre($medecineInterne);
Hospitalisation::create([
    'patient_id' => $idPatient('Kebe'), 'etablissement_id' => 1,
    'service_id' => $medecineInterne, 'lit_id' => (int) $litKebe['id'], 'medecin_id' => $drDiop,
    'motif' => 'Pneumopathie aigue du sujet age, oxygenotherapie et surveillance rapprochee.',
    'date_admission' => date('Y-m-d H:i:s', strtotime('-1 day 16:15')),
    'date_sortie_prevue' => date('Y-m-d', strtotime('+5 days')),
]);
Lit::updateStatut((int) $litKebe['id'], 'occupe');

// ---------- Varier les etats des lits restants ----------
$prendreLitDisponible = static function (int $serviceId): int {
    $lits = Lit::listerDisponiblesPourService($serviceId);
    return (int) $lits[0]['id'];
};

HospitalisationService::changerStatutLit($prendreLitDisponible($medecineInterne), 'nettoyage');
HospitalisationService::changerStatutLit($prendreLitDisponible($pediatrie), 'reserve');
HospitalisationService::changerStatutLit($prendreLitDisponible($urgences), 'hors_service');

echo 'Seed hospitalisations applique : 4 services, 9 chambres, ' . PHP_EOL;
echo '2 hospitalisations en cours (Ibrahima Sow, El Hadji Kebe), lits en nettoyage/reserve/hors service.' . PHP_EOL;
