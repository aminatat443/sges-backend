<?php
// Seed du module Examens/Imagerie (Lot B) : services Radiologie/IRM/Laboratoire (etab 1),
// rattachements du personnel, compte radiologue, et quelques examens de demonstration.
require __DIR__ . '/../../config/bootstrap.php';
use App\Services\Database;
use App\Models\Utilisateur;
use App\Models\Examen;
$d = Database::getConnection();

$etab = (int) $d->query("SELECT etablissement_id FROM utilisateurs WHERE email='medecindiop@sges.sn'")->fetchColumn() ?: 1;

// 1. Services
function serviceId(PDO $d, int $etab, string $nom, string $desc): int {
    $st = $d->prepare("SELECT id FROM services WHERE etablissement_id=:e AND nom=:n AND deleted_at IS NULL");
    $st->execute(['e'=>$etab,'n'=>$nom]);
    $id = $st->fetchColumn();
    if ($id === false) {
        $d->prepare("INSERT INTO services (etablissement_id,nom,description,statut) VALUES (:e,:n,:desc,'actif')")
          ->execute(['e'=>$etab,'n'=>$nom,'desc'=>$desc]);
        $id = $d->lastInsertId();
        echo "Service cree: $nom\n";
    }
    return (int) $id;
}
$radio = serviceId($d, $etab, 'Radiologie', 'Imagerie : radiographie, scanner, echographie');
$irm   = serviceId($d, $etab, 'IRM', 'Imagerie par resonance magnetique');
$labo  = serviceId($d, $etab, 'Laboratoire', 'Analyses biologiques');

// 2. Radiologue demo + rattachement Radiologie + IRM
$roleRadio = (int) $d->query("SELECT id FROM roles WHERE nom='radiologue'")->fetchColumn();
$ex = $d->prepare("SELECT id FROM utilisateurs WHERE email='radiologue@sges.sn'"); $ex->execute();
$radiologueId = $ex->fetchColumn();
if ($radiologueId === false) {
    $d->prepare("INSERT INTO utilisateurs (etablissement_id,role_id,nom,prenom,email,mot_de_passe,statut,created_at,updated_at)
                 VALUES (:e,:r,'Fall','Seynabou','radiologue@sges.sn',:h,'actif',NOW(),NOW())")
      ->execute(['e'=>$etab,'r'=>$roleRadio,'h'=>password_hash('Sges@2026!',PASSWORD_DEFAULT)]);
    $radiologueId = (int) $d->lastInsertId();
    echo "Compte radiologue@sges.sn cree.\n";
}
Utilisateur::syncServices((int)$radiologueId, [$radio, $irm]);

// 3. Laborantin -> Laboratoire
$laboId = (int) $d->query("SELECT id FROM utilisateurs WHERE email='laborantinegueye@sges.sn'")->fetchColumn();
if ($laboId > 0) { Utilisateur::syncServices($laboId, [$labo]); echo "Laborantine rattachee au Laboratoire.\n"; }

// 4. Examens de demonstration (prescrits par Dr Diop) sur des patients actifs de l'etab
$medecin = (int) $d->query("SELECT id FROM utilisateurs WHERE email='medecindiop@sges.sn'")->fetchColumn();
$patients = $d->query("SELECT id FROM patients WHERE etablissement_id=$etab AND statut='actif' AND deleted_at IS NULL ORDER BY id LIMIT 3")->fetchAll(PDO::FETCH_COLUMN);
$demo = [
    ['radiographie','Suspicion de fracture du poignet droit','normale'],
    ['irm','Cephalees persistantes, bilan neurologique','urgente'],
    ['analyse_biologique','NFS + CRP, syndrome infectieux','normale'],
];
$n = 0;
foreach ($patients as $i => $pid) {
    if (!isset($demo[$i])) break;
    [$type,$indic,$prio] = $demo[$i];
    // eviter les doublons de seed
    $dup = $d->prepare("SELECT COUNT(*) FROM examens WHERE patient_id=:p AND type_examen=:t AND indication=:i");
    $dup->execute(['p'=>$pid,'t'=>$type,'i'=>$indic]);
    if ((int)$dup->fetchColumn() > 0) continue;
    Examen::create([
        'etablissement_id'=>$etab,'patient_id'=>(int)$pid,'consultation_id'=>null,'prescripteur_id'=>$medecin,
        'service_id'=>Examen::serviceCiblePourType($etab,$type),'type_examen'=>$type,
        'indication'=>$indic,'precisions'=>null,'priorite'=>$prio,'statut'=>'prescrit',
    ]);
    $n++;
}
echo "Examens demo crees: $n | services: radio=$radio irm=$irm labo=$labo | etab=$etab\n";
