<?php

declare(strict_types=1);

/**
 * Seed de demonstration COMPLET du CHU Novacare (etab 5), refonte du 17/07/2026.
 *
 * Supprime le service Gynecologie-Obstetrique et organise l'hopital en services realistes, chaque
 * membre du personnel etant un MODELE de son service (meme interface pour tout compte du meme role
 * dans le meme service) :
 *   - Medecine generale : Dr Amadou Diallo (medecin) + Dr Malick Ndiaye (interne)
 *   - ORL (chirurgie)    : Pr Cheikh Diop (chirurgien) + Moussa Diagne (major bloc) + Fatou Cisse (infirmier bloc)
 *   - Ophtalmologie      : Dr Khady Sy (medecin specialiste)
 *   - Maternite          : Khady Ndiaye (sage-femme)
 *   - Hospitalisation    : Babacar Ndiaye (infirmier chef) + Coumba Gaye (infirmier de salle)
 *   - Soins intensifs    : Babacar Ndiaye + Coumba Gaye (post-operatoire)
 *   - Urgences           : Dr Ousmane Sene (urgentiste) + Aida Ba (infirmier urgentiste)
 * Cree des donnees dans tous les modules + un 2e etablissement et un transfert de patient.
 *
 * Idempotent : ne fait rien si le service ORL existe deja. Lancer : php database/seeds/seed_fann_complet.php
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;

$pdo = Database::getConnection();
$fann = 5;

if ((int) $pdo->query("SELECT COUNT(*) FROM services WHERE etablissement_id={$fann} AND nom='ORL' AND deleted_at IS NULL")->fetchColumn() > 0) {
    echo "Refonte Fann deja effectuee (service ORL present) - rien a faire.\n";
    exit(0);
}

// -- Personnel Fann (ids reels) --
[$AMADOU,$MALICK,$CHEIKH,$MOUSSA,$FATOU,$KHADY_SY,$KHADY_NDIAYE,$BABACAR,$COUMBA,$OUSMANE,$AIDA,$ASTOU,$SOW]
    = [96,97,106,104,105,103,100,101,102,98,99,94,95];

$patients = array_map('intval', $pdo->query("SELECT id FROM patients WHERE etablissement_id={$fann} AND deleted_at IS NULL ORDER BY id")->fetchAll(\PDO::FETCH_COLUMN));

$pdo->beginTransaction();

// ===================== PHASE 1 : services =====================
$pdo->exec("UPDATE services SET deleted_at=NOW(), updated_at=NOW() WHERE etablissement_id={$fann} AND nom='Gynecologie-Obstetrique' AND deleted_at IS NULL");

$svc = static function (\PDO $pdo, int $etab, string $nom): int {
    $s = $pdo->prepare("SELECT id FROM services WHERE etablissement_id=:e AND nom=:n AND deleted_at IS NULL");
    $s->execute(['e' => $etab, 'n' => $nom]);
    $id = $s->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    $pdo->prepare("INSERT INTO services (etablissement_id, nom, created_at, updated_at) VALUES (:e,:n,NOW(),NOW())")->execute(['e' => $etab, 'n' => $nom]);
    return (int) $pdo->lastInsertId();
};

$sMedGen  = $svc($pdo, $fann, 'Medecine generale');
$sORL     = $svc($pdo, $fann, 'ORL');
$sOphtalmo= $svc($pdo, $fann, 'Ophtalmologie');
$sMater   = $svc($pdo, $fann, 'Maternite');
$sHospit  = $svc($pdo, $fann, 'Hospitalisation');
$sSoins   = $svc($pdo, $fann, 'Soins intensifs');
$sUrg     = $svc($pdo, $fann, 'Urgences');

// ===================== PHASE 2 : affectations personnel -> service =====================
$affectations = [
    $AMADOU => [$sMedGen], $MALICK => [$sMedGen],
    $CHEIKH => [$sORL], $MOUSSA => [$sORL], $FATOU => [$sORL],
    $KHADY_SY => [$sOphtalmo],
    $KHADY_NDIAYE => [$sMater],
    $BABACAR => [$sHospit, $sSoins], $COUMBA => [$sHospit, $sSoins],
    $OUSMANE => [$sUrg], $AIDA => [$sUrg],
];
$pdo->prepare("DELETE FROM utilisateur_services WHERE utilisateur_id IN (" . implode(',', array_keys($affectations)) . ")")->execute();
$insAff = $pdo->prepare("INSERT INTO utilisateur_services (utilisateur_id, service_id, created_at) VALUES (:u,:s,NOW())");
foreach ($affectations as $u => $services) {
    foreach ($services as $s) {
        $insAff->execute(['u' => $u, 's' => $s]);
    }
}

// ===================== PHASE 3 : ressources planifiables + disponibilites =====================
$creerRessource = static function (\PDO $pdo, int $etab, int $userId, string $nom): int {
    $pdo->prepare("INSERT INTO ressources_planifiables (etablissement_id, type, reference_id, nom, duree_creneau_minutes, reservable_en_ligne, statut, created_at, updated_at)
                   VALUES (:e,'professionnel',:r,:n,30,0,'actif',NOW(),NOW())")->execute(['e' => $etab, 'r' => $userId, 'n' => $nom]);
    $rid = (int) $pdo->lastInsertId();
    $d = $pdo->prepare("INSERT INTO disponibilites_ressources (ressource_id, type, jour_semaine, heure_debut, heure_fin, created_at, updated_at)
                        VALUES (:r,'recurrente',:j,:hd,:hf,NOW(),NOW())");
    for ($jour = 1; $jour <= 5; $jour++) {
        $d->execute(['r' => $rid, 'j' => $jour, 'hd' => '08:00:00', 'hf' => '13:00:00']);
        $d->execute(['r' => $rid, 'j' => $jour, 'hd' => '15:00:00', 'hf' => '18:00:00']);
    }
    return $rid;
};
$rAmadou = $creerRessource($pdo, $fann, $AMADOU, 'Dr Amadou Diallo - Medecine generale');
$rCheikh = $creerRessource($pdo, $fann, $CHEIKH, 'Pr Cheikh Diop - ORL');
$rKhadySy= $creerRessource($pdo, $fann, $KHADY_SY, 'Dr Khady Sy - Ophtalmologie');
$rSage   = $creerRessource($pdo, $fann, $KHADY_NDIAYE, 'Khady Ndiaye - Maternite');
$creerRessource($pdo, $fann, $OUSMANE, 'Dr Ousmane Sene - Urgences');

// ===================== PHASE 4 : chambres + lits par service =====================
$chambreLits = static function (\PDO $pdo, int $etab, int $serviceId, string $nomChambre, string $type, array $boxes): array {
    $pdo->prepare("INSERT INTO chambres (etablissement_id, service_id, nom, type_chambre, etage, created_at, updated_at) VALUES (:e,:s,:n,:t,'RDC',NOW(),NOW())")
        ->execute(['e' => $etab, 's' => $serviceId, 'n' => $nomChambre, 't' => $type]);
    $cid = (int) $pdo->lastInsertId();
    $ins = $pdo->prepare("INSERT INTO lits (chambre_id, numero, statut, created_at, updated_at) VALUES (:c,:num,'disponible',NOW(),NOW())");
    $ids = [];
    foreach ($boxes as $num) {
        $ins->execute(['c' => $cid, 'num' => $num]);
        $ids[] = (int) $pdo->lastInsertId();
    }
    return $ids;
};
$litsHospit = $chambreLits($pdo, $fann, $sHospit, 'Chambre Hospitalisation 1', 'chambre', ['Lit H1', 'Lit H2', 'Lit H3', 'Lit H4']);
$litsSoins  = $chambreLits($pdo, $fann, $sSoins, 'Salle de soins intensifs', 'salle_commune', ['SI-1', 'SI-2', 'SI-3']);
$litsUrg    = $chambreLits($pdo, $fann, $sUrg, 'Salle d urgence A', 'salle_urgence', ['Box U1', 'Box U2', 'Box U3']);
$litsMater  = $chambreLits($pdo, $fann, $sMater, 'Salle d accouchement', 'salle_commune', ['Mat-1', 'Mat-2']);
$litsORL    = $chambreLits($pdo, $fann, $sORL, 'Chambre ORL', 'chambre', ['ORL-1', 'ORL-2']);

// ===================== PHASE 5 : consultations =====================
$insConsult = $pdo->prepare(
    "INSERT INTO consultations (patient_id, professionnel_id, etablissement_id, type_consultation, date_consultation, heure_debut, heure_fin, statut, motif, diagnostic_principal, created_at, updated_at)
     VALUES (:p,:pr,{$fann},:type,CURDATE(),CONCAT(CURDATE(),' ',:hd),:hf,:statut,:motif,:diag,NOW(),NOW())"
);
$consults = [
    // [pro, patient, type, statut, motif, diag, hdebut, hfin]
    [$AMADOU, $patients[0], 'generale',   'cloturee', 'Consultation Medecine generale', 'Paludisme simple',      '08:15:00', '08:45:00'],
    [$AMADOU, $patients[1], 'generale',   'en_cours', 'Consultation Medecine generale', null,                   '09:00:00', null],
    [$AMADOU, $patients[2], 'suivi',      'cloturee', 'Suivi hypertension',             'HTA equilibree',        '10:00:00', '10:20:00'],
    [$KHADY_SY, $patients[3], 'specialisee','cloturee','Consultation Ophtalmologie',    'Cataracte debutante',   '09:30:00', '10:00:00'],
    [$KHADY_SY, $patients[4], 'specialisee','en_cours','Consultation Ophtalmologie',    null,                   '11:00:00', null],
    [$KHADY_NDIAYE, $patients[5], 'suivi','cloturee', 'Consultation prenatale (CPN)',   'Grossesse evolutive',   '08:30:00', '09:00:00'],
];
$consultIds = [];
foreach ($consults as [$pr,$p,$type,$statut,$motif,$diag,$hd,$hf]) {
    $insConsult->execute(['p'=>$p,'pr'=>$pr,'type'=>$type,'hd'=>$hd,'hf'=>$hf!==null?date('Y-m-d').' '.$hf:null,'statut'=>$statut,'motif'=>$motif,'diag'=>$diag]);
    $consultIds[] = (int) $pdo->lastInsertId();
    if ($statut === 'cloturee') {
        $pdo->prepare("UPDATE patients SET dossier_medical_complet=1 WHERE id=:id")->execute(['id'=>$p]);
    }
}

// ===================== PHASE 6 : rendez-vous du jour (salle d'attente comprise) =====================
$insRdv = $pdo->prepare(
    "INSERT INTO rendez_vous (patient_id, professionnel_ressource_id, etablissement_id, type_rendez_vous, date_rdv, heure_rdv, duree_minutes, motif, statut, priorite_salle_attente, heure_arrivee, created_at, updated_at)
     VALUES (:p,:pr,{$fann},:type,CURDATE(),:h,30,:motif,:statut,:prio,:arr,NOW(),NOW())"
);
$rdvs = [
    [$rAmadou, '09:00', $patients[6], 'consultation_generale', 'arrive', 'Fievre', 'normale'],
    [$rAmadou, '09:30', $patients[7], 'consultation_generale', 'en_attente', 'Toux', null],
    [$rKhadySy, '10:00', $patients[8], 'consultation_specialisee', 'arrive', 'Baisse de vision', 'urgente'],
    [$rSage, '11:00', $patients[9], 'consultation_generale', 'confirme', 'CPN', null],
    [$rCheikh, '15:00', $patients[10], 'consultation_specialisee', 'confirme', 'Avis ORL', null],
];
foreach ($rdvs as [$pr,$h,$p,$type,$statut,$motif,$prio]) {
    $insRdv->execute(['p'=>$p,'pr'=>$pr,'type'=>$type,'h'=>$h,'motif'=>$motif,'statut'=>$statut,'prio'=>$statut==='arrive'?$prio:null,'arr'=>$statut==='arrive'?date('Y-m-d H:i:s'):null]);
}

// ===================== PHASE 7 : examens (ophtalmo + labo) =====================
$insExam = $pdo->prepare(
    "INSERT INTO examens (etablissement_id, patient_id, consultation_id, prescripteur_id, service_id, type_examen, indication, priorite, statut, date_prescription, created_at, updated_at)
     VALUES ({$fann},:p,:c,:presc,:svc,:type,:ind,:prio,:statut,CURDATE(),NOW(),NOW())"
);
$insExam->execute(['p'=>$patients[3],'c'=>$consultIds[3],'presc'=>$KHADY_SY,'svc'=>$sOphtalmo,'type'=>'autre','ind'=>'Fond d oeil - suspicion de cataracte','prio'=>'normale','statut'=>'resultat_disponible']);
$insExam->execute(['p'=>$patients[0],'c'=>$consultIds[0],'presc'=>$AMADOU,'svc'=>$sMedGen,'type'=>'analyse_biologique','ind'=>'Goutte epaisse (paludisme)','prio'=>'urgente','statut'=>'planifie']);
$insExam->execute(['p'=>$patients[10],'c'=>null,'presc'=>$CHEIKH,'svc'=>$sORL,'type'=>'scanner','ind'=>'Scanner des sinus','prio'=>'normale','statut'=>'prescrit']);

// ===================== PHASE 8 : bloc operatoire (ORL) =====================
$insOp = $pdo->prepare(
    "INSERT INTO planning_operatoire (etablissement_id, service_id, patient_id, chirurgien_id, organisateur_id, intervention, salle, date_prevue, duree_minutes, statut, statut_validation, compte_rendu, created_at, updated_at)
     VALUES ({$fann},{$sORL},:p,{$CHEIKH},{$MOUSSA},:interv,:salle,:date,:duree,:statut,:val,:cr,NOW(),NOW())"
);
$ops = [
    [$patients[10], 'Amygdalectomie', 'Bloc ORL 1', date('Y-m-d 09:00:00'), 60, 'en_cours', 'soins_executes', null],
    [$patients[11], 'Septoplastie', 'Bloc ORL 1', date('Y-m-d 11:00:00'), 90, 'planifie', 'brouillon_interne', null],
    [$patients[12], 'Pose d aerateurs transtympaniques', 'Bloc ORL 2', date('Y-m-d H:i:s', strtotime('-1 day 10:00')), 45, 'termine', 'valide_par_chirurgien', "Intervention sans complication. Patient stable, transfere en soins intensifs pour surveillance."],
];
foreach ($ops as [$p,$interv,$salle,$dt,$duree,$statut,$val,$cr]) {
    $insOp->execute(['p'=>$p,'interv'=>$interv,'salle'=>$salle,'date'=>$dt,'duree'=>$duree,'statut'=>$statut,'val'=>$val,'cr'=>$cr]);
}

// ===================== PHASE 9 : hospitalisations (dont maternite + soins intensifs post-op) =====================
$insHosp = $pdo->prepare(
    "INSERT INTO hospitalisations (patient_id, etablissement_id, service_id, lit_id, medecin_id, motif, date_admission, statut, created_at, updated_at)
     VALUES (:p,{$fann},:svc,:lit,:med,:motif,:adm,'en_cours',NOW(),NOW())"
);
$occuper = $pdo->prepare("UPDATE lits SET statut='occupe', updated_at=NOW() WHERE id=:id");
$hosps = [
    [$patients[13], $sHospit, $litsHospit[0], $AMADOU,       'Surveillance post-paludisme grave', date('Y-m-d H:i:s', strtotime('-2 day 14:00'))],
    [$patients[12], $sSoins,  $litsSoins[0],  $CHEIKH,       'Surveillance post-operatoire ORL',  date('Y-m-d H:i:s', strtotime('-1 day 12:00'))],
    [$patients[5],  $sMater,  $litsMater[0],  $KHADY_NDIAYE, 'Accouchement - travail en cours',   date('Y-m-d H:i:s', strtotime('-6 hour'))],
];
$hospIds = [];
foreach ($hosps as [$p,$svc2,$lit,$med,$motif,$adm]) {
    $insHosp->execute(['p'=>$p,'svc'=>$svc2,'lit'=>$lit,'med'=>$med,'motif'=>$motif,'adm'=>$adm]);
    $hospIds[] = (int) $pdo->lastInsertId();
    $occuper->execute(['id'=>$lit]);
}

// ===================== PHASE 10 : traitements / soins (patients hospitalises) =====================
$insTr = $pdo->prepare(
    "INSERT INTO traitements (patient_id, etablissement_id, medecin_id, infirmier_referent_id, libelle, observations, date_debut, statut, created_at, updated_at)
     VALUES (:p,{$fann},:med,:inf,:lib,:obs,CURDATE(),'en_cours',NOW(),NOW())"
);
$insTr->execute(['p'=>$patients[13],'med'=>$AMADOU,'inf'=>$COUMBA,'lib'=>'Perfusion + antipaludeen IV','obs'=>'3 fois par jour']);
$insTr->execute(['p'=>$patients[12],'med'=>$CHEIKH,'inf'=>$COUMBA,'lib'=>'Antalgiques + surveillance post-op','obs'=>'Surveillance des constantes /4h']);
$insTr->execute(['p'=>$patients[5],'med'=>$KHADY_NDIAYE,'inf'=>$BABACAR,'lib'=>'Surveillance du travail','obs'=>'Monitoring foetal continu']);

// ===================== PHASE 11 : urgences =====================
$insUrg = $pdo->prepare(
    "INSERT INTO passages_urgences (patient_id, etablissement_id, motif, niveau_triage, statut, medecin_id, lit_id, heure_arrivee, heure_triage, heure_prise_en_charge, soins_urgence, created_at, updated_at)
     VALUES (:p,{$fann},:motif,:niveau,:statut,:med,:lit,:arr,:tri,:pec,:soins,NOW(),NOW())"
);
// Workflow : l'infirmier trie puis AFFECTE la patiente a un medecin (statut en_attente + medecin_id) ;
// le medecin recoit l'alerte et prend en charge (en_cours). La 1re est deja affectee a Ousmane (alerte
// active), la 2e est triee a affecter, la 3e reste a trier.
$urgences = [
    [$patients[14], 'Traumatisme cranien', 'tres_urgent', 'en_attente',        $OUSMANE, null, 20, null],
    [$patients[15], 'Traumatisme du poignet', 'urgent',    'en_attente',        null,     null, 35, null],
    [$patients[16], 'Cephalees intenses',     null,        'en_attente_triage', null,     null, 8,  null],
];
foreach ($urgences as [$p,$motif,$niveau,$statut,$med,$lit,$min,$soins]) {
    $arr = date('Y-m-d H:i:s', time() - $min*60);
    $tri = $niveau !== null ? date('Y-m-d H:i:s', time() - ($min-3)*60) : null;
    $pec = $statut === 'en_cours' ? date('Y-m-d H:i:s', time() - ($min-6)*60) : null;
    $insUrg->execute(['p'=>$p,'motif'=>$motif,'niveau'=>$niveau,'statut'=>$statut,'med'=>$med,'lit'=>$lit,'arr'=>$arr,'tri'=>$tri,'pec'=>$pec,'soins'=>$soins]);
    if ($lit !== null) { $occuper->execute(['id'=>$lit]); }
}

// ===================== PHASE 12 : tickets (caisse) =====================
$insTicket = $pdo->prepare(
    "INSERT INTO tickets_admission (etablissement_id, patient_id, consultation_id, numero_ticket, montant, mode_paiement, numero_transaction, statut, encaisse_par, created_at, updated_at)
     VALUES ({$fann},:p,:c,:num,:montant,:mode,:tx,'paye',{$SOW},NOW(),NOW())"
);
$insTicket->execute(['p'=>$patients[0],'c'=>$consultIds[0],'num'=>'TK-FANN-'.date('ymd').'-01','montant'=>5000,'mode'=>'espece','tx'=>null]);
$insTicket->execute(['p'=>$patients[3],'c'=>$consultIds[3],'num'=>'TK-FANN-'.date('ymd').'-02','montant'=>10000,'mode'=>'wave','tx'=>'WV'.random_int(1000000,9999999)]);

// ===================== PHASE 13 : 2e etablissement + transfert =====================
$hash = (string) $pdo->query("SELECT mot_de_passe FROM utilisateurs WHERE id={$AMADOU}")->fetchColumn();
$typeEtab = (int) $pdo->query("SELECT type_etablissement_id FROM etablissements WHERE id={$fann}")->fetchColumn();

$pikineId = (int) ($pdo->query("SELECT id FROM etablissements WHERE nom='Hopital Regional de Pikine' AND deleted_at IS NULL")->fetchColumn() ?: 0);
if ($pikineId === 0) {
    $pdo->prepare("INSERT INTO etablissements (code_etablissement, nom, type_etablissement_id, region, departement, commune, adresse, telephone, email, statut, created_at, updated_at)
                   VALUES ('HR-PIKINE','Hopital Regional de Pikine',:t,'Dakar','Pikine','Pikine','Route de Pikine','338000000','contact@pikine.sn','actif',NOW(),NOW())")
        ->execute(['t'=>$typeEtab]);
    $pikineId = (int) $pdo->lastInsertId();

    // Un medecin + un secretaire (memes identifiants demo) pour recevoir les transferts.
    $insUser = $pdo->prepare("INSERT INTO utilisateurs (etablissement_id, role_id, nom, prenom, email, mot_de_passe, statut, deux_fa_active, created_at, updated_at)
                              VALUES (:e,:r,:n,:p,:mail,:h,'actif',0,NOW(),NOW())");
    $insUser->execute(['e'=>$pikineId,'r'=>4,'n'=>'Fall','p'=>'Mor','mail'=>'medecinpikine@sges.sn','h'=>$hash]);
    $medPikine = (int) $pdo->lastInsertId();
    $insUser->execute(['e'=>$pikineId,'r'=>7,'n'=>'Diagne','p'=>'Awa','mail'=>'secretairepikine@sges.sn','h'=>$hash]);

    // Un patient a Pikine.
    $pdo->prepare("INSERT INTO patients (etablissement_id, numero_patient, nom, prenom, date_naissance, sexe, groupe_sanguin, statut, dossier_medical_complet, created_at, updated_at)
                   VALUES (:e,'PAT-PIK-001','Ndour','Modou','1988-03-12','M','O+','actif',1,NOW(),NOW())")->execute(['e'=>$pikineId]);

    // Transfert Fann -> Pikine (en attente) + un transfert entrant deja accepte pour la demo.
    $pdo->prepare("INSERT INTO transferts_dossiers (patient_id, etablissement_source_id, etablissement_destinataire_id, demande_par, medecin_destinataire_id, motif, priorite, observations, consentement_donne, consentement_date, statut, date_demande, created_at, updated_at)
                   VALUES (:p,{$fann},:dest,{$CHEIKH},:med,:motif,'rapide','Patient necessitant un plateau technique ORL specialise.',1,CURDATE(),'en_attente',CURDATE(),NOW(),NOW())")
        ->execute(['p'=>$patients[17],'dest'=>$pikineId,'med'=>$medPikine,'motif'=>'Prise en charge ORL specialisee']);
}

$pdo->commit();

echo "Seed complet Fann OK.\n";
echo "  Services : Medecine generale, ORL, Ophtalmologie, Maternite, Hospitalisation, Soins intensifs, Urgences.\n";
echo "  Donnees : " . count($consultIds) . " consultations, RDV du jour, examens, 3 operations ORL, 3 hospitalisations, soins, 3 urgences, 2 tickets.\n";
echo "  2e etablissement : Hopital Regional de Pikine (+ medecinpikine@sges.sn) + 1 transfert Fann->Pikine.\n";
