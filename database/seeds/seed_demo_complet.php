<?php
// Seed de completion des donnees de demonstration HGIP (etab 1) : tickets d'admission + bloc
// operatoire, pour que chaque module ait des donnees visibles. Idempotent.
require __DIR__ . '/../../config/bootstrap.php';
use App\Services\Database;
use App\Models\TicketAdmission;
use App\Models\PlanningOperatoire;
$d = Database::getConnection();
$etab = 1;

$patients = $d->query("SELECT id,prenom,nom FROM patients WHERE etablissement_id=$etab AND statut='actif' AND deleted_at IS NULL ORDER BY id LIMIT 12")->fetchAll(PDO::FETCH_ASSOC);
$caissier = (int)$d->query("SELECT id FROM utilisateurs WHERE email='caissiersy@sges.sn'")->fetchColumn();
$chirurgien = (int)$d->query("SELECT u.id FROM utilisateurs u JOIN roles r ON r.id=u.role_id WHERE r.nom='chirurgien' AND u.etablissement_id=$etab AND u.deleted_at IS NULL ORDER BY u.id LIMIT 1")->fetchColumn();
$organisateur = (int)$d->query("SELECT id FROM utilisateurs WHERE email='adminkane@sges.sn'")->fetchColumn() ?: $chirurgien;

// 1. TICKETS D'ADMISSION (si aucun pour HGIP)
$nbTickets = (int)$d->query("SELECT COUNT(*) FROM tickets_admission WHERE etablissement_id=$etab")->fetchColumn();
$nt = 0;
if ($nbTickets === 0) {
    $modes = ['espece','wave','orange_money'];
    foreach (array_slice($patients, 0, 6) as $i => $p) {
        $mode = $modes[$i % 3];
        TicketAdmission::create([
            'etablissement_id'=>$etab,'patient_id'=>(int)$p['id'],
            'numero_ticket'=>TicketAdmission::genererNumero($etab),
            'montant'=>[5000,10000,7500,15000,3000,20000][$i % 6],
            'mode_paiement'=>$mode,
            'numero_transaction'=>$mode==='espece'?null:strtoupper(substr($mode,0,2)).mt_rand(100000,999999),
            'encaisse_par'=>$caissier,
        ]);
        $nt++;
    }
}

// 2. BLOC OPERATOIRE HGIP (si aucun)
$nbBloc = (int)$d->query("SELECT COUNT(*) FROM planning_operatoire WHERE etablissement_id=$etab AND deleted_at IS NULL")->fetchColumn();
$nb = 0;
if ($nbBloc === 0 && $chirurgien > 0) {
    $ops = [
        ['Appendicectomie','Bloc A','+1 day 08:00',60,'planifie'],
        ['Cholecystectomie laparoscopique','Bloc A','+1 day 10:30',90,'confirme'],
        ['Cure de hernie inguinale','Bloc B','+2 day 09:00',75,'planifie'],
        ['Osteosynthese du femur','Bloc B','+3 day 08:30',120,'planifie'],
        ['Thyroidectomie','Bloc A','+4 day 11:00',100,'planifie'],
    ];
    foreach ($ops as $i => [$interv,$salle,$quand,$duree,$statut]) {
        if (!isset($patients[$i])) break;
        PlanningOperatoire::create([
            'etablissement_id'=>$etab,'service_id'=>null,'patient_id'=>(int)$patients[$i]['id'],
            'chirurgien_id'=>$chirurgien,'organisateur_id'=>$organisateur,
            'intervention'=>$interv,'salle'=>$salle,
            'date_prevue'=>(new DateTimeImmutable($quand))->format('Y-m-d H:i:s'),
            'duree_minutes'=>$duree,'statut'=>$statut,
        ]);
        $nb++;
    }
}

echo "tickets HGIP crees: $nt | interventions bloc HGIP creees: $nb\n";
echo "chirurgien=$chirurgien caissier=$caissier patients_dispo=".count($patients)."\n";
