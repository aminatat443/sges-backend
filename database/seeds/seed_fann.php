<?php

declare(strict_types=1);

/**
 * Seed de demonstration CHU Novacare - service de Gynecologie-Obstetrique (16/07/2026).
 *
 * ADDITIF et NON DESTRUCTIF (CLAUDE.md §12) :
 *  - cree l'etablissement "CHU Novacare" (base naturellement propre par isolation d'etablissement) ;
 *  - ARCHIVE de facon REVERSIBLE les anciennes donnees de demo (patients) via deleted_at ;
 *    restauration : UPDATE patients SET deleted_at = NULL WHERE deleted_at IS NOT NULL; (voir fin de fichier) ;
 *  - cree le service Gyneco-Obstetrique, ses chambres/lits, 13 membres du personnel (rattaches au
 *    service via le pivot utilisateur_services), 20 patientes realistes avec identifiant national,
 *    statut DPU, lits attribues, consultations (statut_validation varie) et tickets d'admission.
 *
 * Execution  : php database/seeds/seed_fann.php
 * Idempotent : refuse de tourner deux fois (garde sur le code stable de l'etablissement).
 */

require_once __DIR__ . '/../../config/bootstrap.php';

use App\Services\Database;

$pdo = Database::getConnection();

// ---------- Garde d'idempotence ----------
$stmt = $pdo->prepare('SELECT id FROM etablissements WHERE code_etablissement = :code');
$stmt->execute(['code' => 'CHNU-F']);
if (($fannExistant = $stmt->fetchColumn()) !== false) {
    echo "Seed Fann deja applique (etablissement #{$fannExistant}). Rien a faire." . PHP_EOL;
    exit(0);
}

$motDePasse = password_hash('Sges@2026!', PASSWORD_ARGON2ID);
$roles = [];
foreach ($pdo->query('SELECT id, nom FROM roles') as $r) {
    $roles[$r['nom']] = (int) $r['id'];
}
$typeEtab = (int) $pdo->query('SELECT type_etablissement_id FROM etablissements ORDER BY id LIMIT 1')->fetchColumn();

echo "== Creation de l'etablissement CHU Novacare ==" . PHP_EOL;
$pdo->prepare(
    'INSERT INTO etablissements (code_etablissement, nom, type_etablissement_id, region, departement, commune, adresse, telephone, email, responsable, statut)
     VALUES (:code, :nom, :type, :region, :dep, :commune, :adresse, :tel, :email, :resp, :statut)'
)->execute([
    'code' => 'CHNU-F', 'nom' => 'CHU Novacare', 'type' => $typeEtab,
    'region' => 'Dakar', 'dep' => 'Dakar', 'commune' => 'Fann-Point E-Amitie',
    'adresse' => 'Avenue Cheikh Anta Diop, Fann, Dakar', 'tel' => '+221338225555',
    'email' => 'contact@chu-fann.sn', 'resp' => 'Pr Cheikh Tidiane Diop', 'statut' => 'actif',
]);
$fannId = (int) $pdo->lastInsertId();
echo "  CHU Novacare cree (#{$fannId})." . PHP_EOL;

// ---------- Archivage REVERSIBLE des anciennes donnees de demo ----------
$archive = $pdo->prepare('UPDATE patients SET deleted_at = NOW() WHERE etablissement_id <> :fann AND deleted_at IS NULL');
$archive->execute(['fann' => $fannId]);
echo "== Archivage reversible : {$archive->rowCount()} ancien(s) patient(s) de demo masque(s) (deleted_at). ==" . PHP_EOL;

// ---------- Service + chambres + lits ----------
echo "== Service Gyneco-Obstetrique + lits ==" . PHP_EOL;
$pdo->prepare('INSERT INTO services (etablissement_id, nom, description, statut) VALUES (:e, :n, :d, :s)')
    ->execute(['e' => $fannId, 'n' => 'Gynecologie-Obstetrique', 'd' => 'Suivi de grossesse, gynecologie, maternite et bloc obstetrical', 's' => 'actif']);
$serviceId = (int) $pdo->lastInsertId();

$lits = []; // pile de lits disponibles pour les hospitalisations
foreach ([
    ['Salle Maternite A', 'salle_commune', '1', 6],
    ['Chambre 12', 'chambre', '1', 2],
    ['Chambre 14', 'chambre', '1', 2],
    ['Salle Post-partum', 'salle_commune', '2', 4],
] as [$nomChambre, $type, $etage, $nbLits]) {
    $pdo->prepare('INSERT INTO chambres (etablissement_id, service_id, nom, type_chambre, etage) VALUES (:e, :s, :n, :t, :et)')
        ->execute(['e' => $fannId, 's' => $serviceId, 'n' => $nomChambre, 't' => $type, 'et' => $etage]);
    $chambreId = (int) $pdo->lastInsertId();
    for ($i = 1; $i <= $nbLits; $i++) {
        $pdo->prepare('INSERT INTO lits (chambre_id, numero, statut) VALUES (:c, :num, :s)')
            ->execute(['c' => $chambreId, 'num' => 'Lit ' . $i, 's' => 'disponible']);
        $lits[] = (int) $pdo->lastInsertId();
    }
}
echo "  " . count($lits) . " lits crees." . PHP_EOL;

// ---------- Personnel (13 membres) rattaches au service ----------
echo "== Personnel CHU Fann - Gyneco-Obstetrique ==" . PHP_EOL;
$personnel = [
    // [prenom, nom, role, email, telephone, hors_perimetre]
    ['Astou', 'Diop', 'secretaire', 'astou.diop@fann.sn', '+221770000101', false],
    ['Ibrahima', 'Sow', 'caissier', 'ibrahima.sow@fann.sn', '+221770000102', false],
    ['Amadou', 'Diallo', 'medecin', 'amadou.diallo@fann.sn', '+221770000103', false],
    ['Malick', 'Ndiaye', 'interne', 'malick.ndiaye@fann.sn', '+221770000104', false],
    ['Ousmane', 'Sene', 'urgentiste', 'ousmane.sene@fann.sn', '+221770000105', true],
    ['Aida', 'Ba', 'infirmier_urgentiste', 'aida.ba@fann.sn', '+221770000106', true],
    ['Khady', 'Ndiaye', 'sage_femme', 'khady.ndiaye@fann.sn', '+221770000107', false],
    ['Babacar', 'Ndiaye', 'infirmier_chef', 'babacar.ndiaye@fann.sn', '+221770000108', false],
    ['Coumba', 'Gaye', 'infirmier', 'coumba.gaye@fann.sn', '+221770000109', false],
    ['Khady', 'Sy', 'medecin_specialiste', 'khady.sy@fann.sn', '+221770000110', false],
    ['Moussa', 'Diagne', 'infirmier_major_bloc', 'moussa.diagne@fann.sn', '+221770000111', false],
    ['Fatou', 'Cisse', 'infirmier_bloc', 'fatou.cisse@fann.sn', '+221770000112', false],
    ['Cheikh Tidiane', 'Diop', 'chirurgien', 'cheikh.diop@fann.sn', '+221770000113', false],
];
$staff = []; // role => id (dernier de ce role)
foreach ($personnel as [$prenom, $nom, $role, $email, $tel, $horsPerimetre]) {
    $motif = $horsPerimetre ? 'Role cree en base mais hors-perimetre de la demo' : null;
    $pdo->prepare(
        'INSERT INTO utilisateurs (etablissement_id, role_id, nom, prenom, email, telephone, mot_de_passe, statut, motif_statut)
         VALUES (:e, :r, :n, :p, :m, :t, :mp, :s, :mo)'
    )->execute([
        'e' => $fannId, 'r' => $roles[$role], 'n' => $nom, 'p' => $prenom, 'm' => $email,
        't' => $tel, 'mp' => $motDePasse, 's' => 'actif', 'mo' => $motif,
    ]);
    $uid = (int) $pdo->lastInsertId();
    $staff[$role] = $uid;
    // Rattachement au service Gyneco-Obstetrique (pivot multi-services).
    $pdo->prepare('INSERT INTO utilisateur_services (utilisateur_id, service_id) VALUES (:u, :s)')
        ->execute(['u' => $uid, 's' => $serviceId]);
}
echo "  " . count($personnel) . " membres crees (mot de passe commun : Sges@2026!)." . PHP_EOL;

// ---------- 20 patientes gyneco-obstetrique ----------
echo "== 20 patientes ==" . PHP_EOL;
// [prenom, nom, annee_naissance, quartier, tel, contexte clinique]
$patientes = [
    ['Aissatou', 'Fall', 1992, 'Fann Residence', '+221771000201', 'Grossesse a risque : pre-eclampsie a 32 SA'],
    ['Fatou', 'Sarr', 1988, 'Point E', '+221771000202', 'Diabete gestationnel, suivi CPN'],
    ['Awa', 'Gaye', 1995, 'Mermoz', '+221771000203', 'Grossesse gemellaire, MAP a 30 SA'],
    ['Mariama', 'Ba', 1990, 'Ouakam', '+221771000204', 'Placenta praevia recouvrant, cesarienne programmee'],
    ['Ndeye', 'Diallo', 1985, 'Yoff', '+221771000205', 'Fibrome uterin symptomatique, myomectomie programmee'],
    ['Khady', 'Cisse', 1998, 'Medina', '+221771000206', 'Kyste ovarien organique, kystectomie prevue'],
    ['Coumba', 'Toure', 1983, 'Grand Dakar', '+221771000207', 'HTA gravidique a 28 SA'],
    ['Astou', 'Sy', 1993, 'Parcelles Assainies', '+221771000208', 'Grossesse extra-uterine, prise en charge chirurgicale'],
    ['Bineta', 'Faye', 1991, 'Sicap Liberte', '+221771000209', 'Suivi CPN normal, 3e trimestre'],
    ['Rokhaya', 'Mbaye', 1987, 'HLM Grand Yoff', '+221771000210', 'Menace d accouchement premature a 29 SA'],
    ['Sokhna', 'Kane', 1996, 'Fass', '+221771000211', 'Salpingite aigue, hospitalisation'],
    ['Adja', 'Sene', 1982, 'Gueule Tapee', '+221771000212', 'Prolapsus genital, chirurgie programmee'],
    ['Dieynaba', 'Diagne', 1994, 'Colobane', '+221771000213', 'Anemie sur grossesse, transfusion'],
    ['Maimouna', 'Camara', 1989, 'Rebeuss', '+221771000214', 'Mole hydatiforme, aspiration'],
    ['Seynabou', 'Gueye', 1997, 'Plateau', '+221771000215', 'Cesarienne programmee sur uterus cicatriciel'],
    ['Rama', 'Thiam', 1986, 'Almadies', '+221771000216', 'Endometriose, bilan de fertilite'],
    ['Fatoumata', 'Niang', 1992, 'Sacre-Coeur', '+221771000217', 'Grossesse arretee, curetage'],
    ['Nafissatou', 'Diop', 1984, 'Ngor', '+221771000218', 'Suivi post-partum, allaitement'],
    ['Yacine', 'Ndour', 1999, 'Pikine', '+221771000219', 'Premiere CPN, grossesse debutante'],
    ['Oumou', 'Fall', 1990, 'Guediawaye', '+221771000220', 'Cancer du col : bilan pre-therapeutique'],
];

$patientIds = [];
$index = 1;
foreach ($patientes as [$prenom, $nom, $annee, $quartier, $tel, $contexte]) {
    $numero = 'PAT-F' . str_pad((string) $index, 3, '0', STR_PAD_LEFT);
    $idNational = 'SN' . str_pad((string) (184020000000 + $index * 137), 12, '0', STR_PAD_LEFT);
    // Statut DPU varie : quelques dossiers deja synchronises, un en erreur, le reste en attente.
    $dpu = match (true) {
        $index % 7 === 0 => 'error',
        $index % 3 === 0 => 'synchronized',
        default => 'pending',
    };
    $naissance = sprintf('%04d-%02d-%02d', $annee, ($index % 12) + 1, ($index % 27) + 1);
    $pdo->prepare(
        'INSERT INTO patients (etablissement_id, numero_patient, id_national_sante, dpu_status, nom, prenom, date_naissance, sexe, adresse, telephone, statut)
         VALUES (:e, :num, :idn, :dpu, :n, :p, :dn, :s, :adr, :tel, :st)'
    )->execute([
        'e' => $fannId, 'num' => $numero, 'idn' => $idNational, 'dpu' => $dpu,
        'n' => $nom, 'p' => $prenom, 'dn' => $naissance, 's' => 'F',
        'adr' => $quartier . ', Dakar', 'tel' => $tel, 'st' => 'actif',
    ]);
    $patientIds[] = ['id' => (int) $pdo->lastInsertId(), 'contexte' => $contexte, 'dpu' => $dpu];
    $index++;
}
echo "  20 patientes creees (numeros PAT-F001..F020, identifiants nationaux SN...)." . PHP_EOL;

// ---------- Hospitalisations (6 lits attribues par l'infirmier en chef) ----------
echo "== Hospitalisations + consultations + tickets ==" . PHP_EOL;
$medecinGeneraliste = $staff['medecin'];
$specialiste = $staff['medecin_specialiste'];
$sageFemme = $staff['sage_femme'];
$chirurgien = $staff['chirurgien'];
$organisateurBloc = $staff['infirmier_major_bloc'];

$hospitalises = array_slice($patientIds, 0, 6);
foreach ($hospitalises as $k => $pat) {
    $litId = $lits[$k];
    $pdo->prepare('UPDATE lits SET statut = :s WHERE id = :id')->execute(['s' => 'occupe', 'id' => $litId]);
    $pdo->prepare(
        'INSERT INTO hospitalisations (patient_id, etablissement_id, service_id, lit_id, medecin_id, motif, date_admission, statut)
         VALUES (:p, :e, :s, :l, :m, :mo, :d, :st)'
    )->execute([
        'p' => $pat['id'], 'e' => $fannId, 's' => $serviceId, 'l' => $litId,
        'm' => $specialiste, 'mo' => $pat['contexte'],
        'd' => date('Y-m-d H:i:s', strtotime('-' . ($k + 1) . ' days')), 'st' => 'en_cours',
    ]);
}
echo "  6 hospitalisations en cours (lits attribues)." . PHP_EOL;

// ---------- Consultations avec statut_validation varie (chaine de commandement) ----------
$statutsValidation = ['brouillon_interne', 'soins_executes', 'valide_par_specialiste'];
foreach (array_slice($patientIds, 0, 12) as $j => $pat) {
    $statutVal = $statutsValidation[$j % 3];
    $praticien = [$medecinGeneraliste, $sageFemme, $specialiste][$j % 3];
    $pdo->prepare(
        'INSERT INTO consultations (patient_id, professionnel_id, etablissement_id, type_consultation, date_consultation, heure_debut, statut, statut_validation, motif, diagnostic_principal, certitude_diagnostic)
         VALUES (:p, :pr, :e, :tc, :dc, :hd, :st, :sv, :mo, :diag, :cert)'
    )->execute([
        'p' => $pat['id'], 'pr' => $praticien, 'e' => $fannId,
        'tc' => 'specialisee', 'dc' => date('Y-m-d', strtotime('-' . $j . ' days')),
        'hd' => date('Y-m-d H:i:s', strtotime('-' . $j . ' days 09:30')),
        'st' => 'cloturee', 'sv' => $statutVal, 'mo' => 'Consultation gynecologique',
        'diag' => $pat['contexte'], 'cert' => 'confirme',
    ]);
}
echo "  12 consultations (statut_validation : brouillon/soins_executes/valide)." . PHP_EOL;

// ---------- Planning operatoire (4 interventions programmees) ----------
foreach ([3, 4, 5, 11] as $rang) {
    $pat = $patientIds[$rang];
    $pdo->prepare(
        'INSERT INTO planning_operatoire (etablissement_id, service_id, patient_id, chirurgien_id, organisateur_id, intervention, salle, date_prevue, duree_minutes, statut, statut_validation)
         VALUES (:e, :s, :p, :c, :o, :i, :sa, :d, :du, :st, :sv)'
    )->execute([
        'e' => $fannId, 's' => $serviceId, 'p' => $pat['id'], 'c' => $chirurgien, 'o' => $organisateurBloc,
        'i' => $pat['contexte'], 'sa' => 'Bloc obstetrical 1',
        'd' => date('Y-m-d H:i:s', strtotime('+' . ($rang) . ' days 08:00')),
        'du' => 90, 'st' => 'planifie', 'sv' => 'soins_executes',
    ]);
}
echo "  4 interventions planifiees (bloc obstetrical)." . PHP_EOL;

// ---------- Tickets d'admission (Espece / Wave / Orange Money) ----------
$modes = ['espece', 'wave', 'orange_money'];
$caissier = $staff['caissier'];
$compteurTicket = 1;
foreach (array_slice($patientIds, 0, 12) as $t => $pat) {
    $mode = $modes[$t % 3];
    $numeroTx = $mode === 'espece' ? null : strtoupper($mode === 'wave' ? 'WV' : 'OM') . mt_rand(10000000, 99999999);
    $pdo->prepare(
        'INSERT INTO tickets_admission (etablissement_id, patient_id, numero_ticket, montant, mode_paiement, numero_transaction, statut, encaisse_par)
         VALUES (:e, :p, :nt, :mt, :mp, :tx, :st, :enc)'
    )->execute([
        'e' => $fannId, 'p' => $pat['id'],
        'nt' => 'TKT-F' . str_pad((string) $compteurTicket, 4, '0', STR_PAD_LEFT),
        'mt' => [1000, 5000, 10000, 15000][$t % 4], 'mp' => $mode, 'tx' => $numeroTx,
        'st' => 'paye', 'enc' => $caissier,
    ]);
    $compteurTicket++;
}
echo "  12 tickets d'admission (Espece/Wave/Orange Money)." . PHP_EOL;

echo PHP_EOL . "Seed CHU Novacare applique avec succes." . PHP_EOL;
echo "Etablissement #{$fannId} - service Gyneco-Obstetrique #{$serviceId}." . PHP_EOL;
echo "Connexion demo : n'importe quel email @fann.sn / mot de passe Sges@2026!" . PHP_EOL;
echo "Pour RESTAURER les anciens patients de demo :" . PHP_EOL;
echo "  UPDATE patients SET deleted_at = NULL WHERE etablissement_id <> {$fannId} AND deleted_at IS NOT NULL;" . PHP_EOL;
